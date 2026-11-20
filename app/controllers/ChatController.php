<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/../services/ChatConversation.php";

require_once __DIR__ . '/../src/Shared/Config/Connection.php';
class ChatController {

    private ChatConversation $conversation;

    public function __construct() {
        $mysqli = \Src\Shared\Config\Connection::get(); // ✅ usa el Singleton
        $this->conversation = new ChatConversation($mysqli);
    }

    public function send() {
         ob_clean(); // ✅ limpia cualquier HTML acumulado en el buffer

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

        $sessionId = session_id();

        // 🔹 Leer JSON correctamente
        $input = json_decode(file_get_contents("php://input"), true);
        $userMessage = $input['message'] ?? '';

        if (!$userMessage) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Mensaje vacío']);
            return;
        }

        $response = $this->conversation->reply($sessionId, $userMessage);

        // 🔹 Respuesta JSON correcta
        header('Content-Type: application/json');
        echo json_encode([
            'response' => $response
        ]);
    }
}