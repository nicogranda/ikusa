<?php

namespace App\Domains\SocialInbox;

require_once __DIR__ . '/../../../services/ChatConversation.php';

class WhatsAppController
{
    private const INSTRUCTIONS = <<<'PROMPT'
En WhatsApp ya tienes el número remitente. Pide otro teléfono solo si el cliente ofrece uno distinto.
Cuando tengas el alcance y los datos de contacto, presenta el resumen completo para revisión del equipo
y termina con una línea que contenga únicamente [SOLICITUD_LISTA].
Usa esa línea solo al presentar un resumen listo para confirmar. El canal mostrará cómo confirmarlo.
Limita el resumen a 2.000 caracteres. La confirmación registra una solicitud para revisión comercial. El equipo confirma precio y fecha definitivos.
PROMPT;

    public function __construct(private \mysqli $db)
    {
    }

    public function handle(): void
    {
        ini_set('display_errors', '0');
        $method = $_SERVER['REQUEST_METHOD'] ?? '';
        if ($method === 'GET') {
            $token = $_ENV['WEBHOOK_VERIFY_TOKEN'] ?? '';
            $valid = $token !== ''
                && ($_GET['hub_mode'] ?? '') === 'subscribe'
                && hash_equals($token, (string) ($_GET['hub_verify_token'] ?? ''));
            http_response_code($valid ? 200 : 403);
            if ($valid) {
                echo $_GET['hub_challenge'] ?? '';
            }
            return;
        }

        if ($method !== 'POST') {
            http_response_code(405);
            return;
        }

        $body = file_get_contents('php://input');
        $secret = $_ENV['WHATSAPP_APP_SECRET'] ?? '';
        if ($secret === '' || !hash_equals(
            'sha256=' . hash_hmac('sha256', $body, $secret),
            $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? ''
        )) {
            http_response_code(403);
            return;
        }

        $payload = json_decode($body, true);
        $numberId = $_ENV['WHATSAPP_PHONE_NUMBER_ID'] ?? '';
        if (!is_array($payload) || !ctype_digit($numberId)) {
            http_response_code(503);
            return;
        }

        try {
            foreach ($payload['entry'] ?? [] as $entry) {
                foreach ($entry['changes'] ?? [] as $change) {
                    $value = $change['value'] ?? [];
                    if (($value['metadata']['phone_number_id'] ?? '') !== $numberId) {
                        continue;
                    }
                    foreach ($value['messages'] ?? [] as $message) {
                        $sender = $message['from'] ?? '';
                        $id = $message['id'] ?? '';
                        $text = trim($message['text']['body'] ?? '');
                        if (ctype_digit($sender) && strlen($sender) <= 20 && $id !== '' && $text !== '') {
                            $this->process($numberId, $sender, $id, $text);
                        }
                    }
                }
            }
            http_response_code(200);
        } catch (\Throwable $error) {
            error_log('WhatsApp processing failed (' . get_class($error) . ')');
            http_response_code(503);
        }
    }

    private function process(string $numberId, string $sender, string $id, string $text): void
    {
        $conversation = "wa:$numberId:$sender";
        $lock = hash('sha256', $conversation);
        $this->query('SELECT GET_LOCK(?, 5) AS acquired', $lock, $result);
        if ((int) ($result->fetch_assoc()['acquired'] ?? 0) !== 1) {
            throw new \RuntimeException('WhatsApp conversation busy');
        }

        try {
            $this->query('SELECT reply, sent_at FROM whatsapp_messages WHERE message_id = ?', $id, $result);
            $stored = $result->fetch_assoc();
            if ($stored === null) {
                $stored = ['reply' => $this->record($conversation, $id, $text), 'sent_at' => null];
            }

            if ($stored['sent_at'] === null) {
                $this->send($numberId, $sender, $stored['reply']);
                $this->query('UPDATE whatsapp_messages SET sent_at = CURRENT_TIMESTAMP WHERE message_id = ?', $id);
            }
        } finally {
            $this->query('SELECT RELEASE_LOCK(?)', $lock);
        }
    }

    private function record(string $conversation, string $id, string $text): string
    {
        $this->db->begin_transaction();
        try {
            $confirmedId = null;
            $proposal = null;
            if (preg_match('/^CONFIRMAR ([a-f0-9]{12})$/iD', $text, $match)) {
                $this->query(
                    'SELECT message_id, proposal, sent_at FROM whatsapp_messages
                     WHERE conversation_id = ? ORDER BY id DESC LIMIT 1',
                    $conversation,
                    $result
                );
                $previous = $result->fetch_assoc();
                $reply = 'La confirmación no coincide con el último resumen. Pídeme un resumen actualizado.';
                if ($previous && $previous['proposal'] !== null && $previous['sent_at'] !== null
                    && hash_equals($this->confirmationCode($previous['message_id']), strtolower($match[1]))) {
                    $confirmedId = $previous['message_id'];
                    $reply = 'Solicitud registrada. El equipo de Ikusa revisará el encargo y te contactará por este chat.';
                }

                $history = new \Chat($this->db);
                if (!$history->saveMessage($conversation, 'user', $text)
                    || !$history->saveMessage($conversation, 'assistant', $reply)) {
                    throw new \RuntimeException('Could not save WhatsApp confirmation');
                }
            } else {
                $chat = new \ChatConversation($this->db);
                $reply = $chat->reply($conversation, $text, self::INSTRUCTIONS);
                if (preg_match('/\R\[SOLICITUD_LISTA\]\s*$/u', $reply, $marker, PREG_OFFSET_CAPTURE)) {
                    $proposal = trim(substr($reply, 0, $marker[0][1]));
                    $reply = $proposal . "\n\nPara registrar la solicitud, responde CONFIRMAR "
                        . $this->confirmationCode($id);
                }
            }

            if (preg_match('/^.{0,4096}$/usD', $reply) !== 1) {
                $proposal = null;
                $reply = 'El resumen es demasiado largo para WhatsApp. Pídeme un resumen breve del encargo.';
            }

            $statement = $this->db->prepare(
                'INSERT INTO whatsapp_messages (message_id, conversation_id, reply, proposal, confirmed_message_id)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $statement->bind_param('sssss', $id, $conversation, $reply, $proposal, $confirmedId);
            if (!$statement->execute() || !$this->db->commit()) {
                throw new \RuntimeException('Could not register WhatsApp message');
            }
            return $reply;
        } catch (\Throwable $error) {
            $this->db->rollback();
            throw $error;
        }
    }

    private function confirmationCode(string $id): string
    {
        return substr(hash('sha256', $id), 0, 12);
    }

    private function query(string $sql, string $value, ?\mysqli_result &$result = null): void
    {
        $statement = $this->db->prepare($sql);
        $statement->bind_param('s', $value);
        if (!$statement->execute()) {
            throw new \RuntimeException('WhatsApp database query failed');
        }
        if ($statement->field_count > 0) {
            $result = $statement->get_result();
        }
        $statement->close();
    }

    private function send(string $numberId, string $sender, string $reply): void
    {
        $version = $_ENV['WHATSAPP_GRAPH_VERSION'] ?? '';
        $token = $_ENV['WHATSAPP_ACCESS_TOKEN'] ?? '';
        if (!preg_match('/^v\d+\.\d+$/D', $version) || $token === '') {
            throw new \RuntimeException('WhatsApp API configuration missing');
        }

        $connection = curl_init("https://graph.facebook.com/$version/$numberId/messages");
        curl_setopt_array($connection, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $token],
            CURLOPT_POSTFIELDS => json_encode([
                'messaging_product' => 'whatsapp',
                'to' => $sender,
                'type' => 'text',
                'text' => ['body' => $reply],
            ], JSON_THROW_ON_ERROR),
        ]);

        $response = curl_exec($connection);
        $status = curl_getinfo($connection, CURLINFO_RESPONSE_CODE);
        curl_close($connection);
        if ($response === false || $status < 200 || $status >= 300) {
            throw new \RuntimeException('WhatsApp API request failed');
        }
    }
}
