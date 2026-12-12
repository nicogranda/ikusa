<?php
namespace Ikusa;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;
use Src\Shared\Model;
require_once dirname(__DIR__, 3) . "/Shared/Model.php";
final class Mailbox extends Model
{
    const FROM = "contact@ikusa.net";
    function sql($q, ...$a)
    {
        $s = $this->db->prepare($q);
        $s->execute($a);
        return $s->get_result();
    }
    function rows($q, ...$a)
    {
        return $this->sql($q, ...$a)->fetch_all(MYSQLI_ASSOC);
    }
    function cfg($key)
    {
        return $_ENV["MAILBOX_" . $key] ?? throw new RuntimeException("Config");
    }
    function folder($f)
    {
        return match ($f) {
            0, 1, 2 => "INBOX",
            3 => $this->cfg("SENT"),
            5 => $this->cfg("SPAM"),
            6 => $this->cfg("TRASH"),
            default => throw new RuntimeException(),
        };
    }
    function path($f)
    {
        return "{" . $this->cfg("IMAP") . ":993/imap/ssl}" . $this->folder($f);
    }
    function open($f)
    {
        imap_timeout(IMAP_OPENTIMEOUT, 10);
        return imap_open(
            $this->path($f),
            self::FROM,
            $this->cfg("PASSWORD"),
            0,
            1,
        ) ?:
            throw new RuntimeException();
    }
    function plain($c, $uid, $part, $n = "")
    {
        if (strtolower($part->disposition ?? "") === "attachment") {
            return "";
        }
        if (isset($part->parts)) {
            if ($part->type !== 1) {
                return "";
            }
            foreach ($part->parts as $i => $child) {
                $t = $this->plain(
                    $c,
                    $uid,
                    $child,
                    ($n === "" ? "" : $n . ".") . ($i + 1),
                );
                if ($t !== "") {
                    return $t;
                }
            }
            return "";
        }
        if ($part->type !== 0 || $part->bytes > 2000000) {
            return "";
        }
        $t = imap_fetchbody($c, $uid, $n ?: "1", FT_UID | FT_PEEK);
        $t = match ($part->encoding) {
            3 => base64_decode($t),
            4 => quoted_printable_decode($t),
            default => $t,
        };
        foreach ($part->parameters ?? [] as $p) {
            if (strtolower($p->attribute) === "charset") {
                $t = mb_convert_encoding($t, "UTF-8", $p->value);
            }
        }
        return trim(
            $part->subtype === "HTML"
                ? html_entity_decode(
                    strip_tags(
                        preg_replace("~<(br|/p|/div)\b[^>]*>~i", "\n", $t),
                    ),
                )
                : $t,
        );
    }
    function send($email, $subject, $html, $reply = "", $token = "")
    {
        foreach (["Exception", "SMTP", "PHPMailer"] as $file) {
            require_once dirname(__DIR__, 4) .
                "/libraries/PHPMailer/src/" .
                $file .
                ".php";
        }
        $m = new PHPMailer(true);
        $m->isSMTP();
        $m->Host = $this->cfg("SMTP");
        $m->Port = 465;
        $m->SMTPSecure = "ssl";
        $m->SMTPAuth = true;
        $m->Username = self::FROM;
        $m->Password = $this->cfg("PASSWORD");
        $m->CharSet = "UTF-8";
        $m->setFrom(self::FROM, "Nicolás Granda · IKUSA");
        $m->addAddress($email);
        $m->Subject = $subject;
        if (preg_match('/^<[^<>\s]+>$/D', $reply)) {
            $m->addCustomHeader("In-Reply-To", $reply);
            $m->addCustomHeader("References", $reply);
        }
        if ($token) {
            $url = "https://ikusa.net/admin/mail-unsubscribe.php?t=" . $token;
            $m->addCustomHeader("List-Unsubscribe", "<" . $url . ">");
            $m->addCustomHeader(
                "List-Unsubscribe-Post",
                "List-Unsubscribe=One-Click",
            );
            $html .=
                '<p><a href="' .
                $url .
                '">Cancelar suscripción a IKUSA</a></p>';
        }
        $m->isHTML(true);
        $m->Body = $html;
        $m->AltBody =
            html_entity_decode(strip_tags(str_ireplace("<br>", "\n", $html))) .
            ($token ? "\n" . $url : "");
        $c = $token ? null : $this->open(3);
        $m->send();
        if ($c) {
            try {
                return imap_append(
                    $c,
                    $this->path(3),
                    $m->getSentMIMEMessage(),
                    "\\Seen",
                );
            } catch (\Throwable) {
                return false;
            }
        }
        return true;
    }
    function handle($p)
    {
        $a = $p["action"];
        $f = (int) $p["f"];
        $id = (int) ($p["id"] ?? 0);
        $offset = max(0, (int) $p["page"]) * 30;
        if (in_array($a, ["contact", "draft", "send", "queue"], true)) {
            $email = strtolower(trim($p["email"] ?? ""));
            $subject = trim($p["subject"] ?? "");
            $body = $p["body"] ?? "";
            $reply = $p["reply"] ?? "";
            if ($a !== "queue" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException();
            }
            if ($a === "contact") {
                $this->sql(
                    "INSERT IGNORE INTO ik_contacts(email) VALUES(?)",
                    $email,
                );
                return [];
            }
            if (
                in_array($a, ["queue", "send"]) &&
                (!$subject || !trim($body))
            ) {
                throw new RuntimeException();
            }
            if ($a === "queue") {
                $this->sql(
                    "INSERT INTO ik_outbox(email,subject,html,token) SELECT email,?,?,token FROM ik_contacts WHERE consent IS NOT NULL AND revoked IS NULL AND token IS NOT NULL",
                    $subject,
                    $body,
                );
                return [];
            }
            if ($a === "draft") {
                $this->sql(
                    "INSERT INTO ik_drafts(email,subject,body,reply) VALUES(?,?,?,?)",
                    $email,
                    $subject,
                    $body,
                    $reply,
                );
            } else {
                $html = str_replace(
                    "{{message}}",
                    nl2br(
                        htmlspecialchars(
                            $body,
                            ENT_QUOTES | ENT_SUBSTITUTE,
                            "UTF-8",
                        ),
                    ),
                    file_get_contents(__DIR__ . "/views/brand.html"),
                );
                $ok = $this->send($email, $subject, $html, $reply);
            }
            if (!empty($p["draft"])) {
                $this->sql(
                    "DELETE FROM ik_drafts WHERE id=?",
                    (int) $p["draft"],
                );
            }
            return [
                "warning" =>
                    $ok ?? true
                        ? ""
                        : "Enviado, pero no se pudo guardar la copia en Enviados.",
            ];
        }
        if ($a === "list") {
            $contacts = array_column(
                $this->rows("SELECT email FROM ik_contacts ORDER BY email"),
                "email",
            );
            $subs = array_column(
                $this->rows(
                    "SELECT email FROM ik_contacts WHERE consent IS NOT NULL AND revoked IS NULL AND token IS NOT NULL",
                ),
                "email",
            );
            $rows = [];
            $more = false;
            if ($f === 4) {
                $rows = $this->rows(
                    "SELECT * FROM ik_drafts ORDER BY id DESC LIMIT 31 OFFSET $offset",
                );
                $more = count($rows) > 30;
                $rows = array_slice($rows, 0, 30);
            } elseif ($f < 7) {
                $c = $this->open($f);
                $ids = array_reverse(
                    imap_search(
                        $c,
                        $f === 2 ? "UNDELETED FLAGGED" : "UNDELETED",
                        SE_UID,
                    ) ?:
                    [],
                );
                $more = count($ids) > $offset + 30;
                foreach (array_slice($ids, $offset, 30) as $uid) {
                    $o =
                        imap_fetch_overview($c, (string) $uid, FT_UID)[0] ??
                        null;
                    if (!$o) {
                        continue;
                    }
                    $addr =
                        imap_rfc822_parse_adrlist(
                            $f === 3 ? $o->to ?? "" : $o->from ?? "",
                            "invalid",
                        )[0] ?? null;
                    $email = strtolower(
                        ($addr->mailbox ?? "") . "@" . ($addr->host ?? ""),
                    );
                    if ($f === 1 && !in_array($email, $contacts, true)) {
                        continue;
                    }
                    $rows[] = [
                        "id" => $uid,
                        "name" => imap_utf8($addr->personal ?? ""),
                        "email" => $email,
                        "subject" => imap_utf8($o->subject ?? ""),
                        "time" => date("d/m H:i", $o->udate),
                        "star" => (bool) $o->flagged,
                        "unread" => !$o->seen,
                    ];
                }
            }
            return compact("contacts", "subs", "rows", "more");
        }
        $c = $this->open($f);
        $o =
            imap_fetch_overview($c, (string) $id, FT_UID)[0] ??
            throw new RuntimeException();
        if ($a === "ai") {
            if (!in_array($f,[0,1,2],true)||($o->message_id??"")!==($p["reply"]??"")) return ["error"=>"Vuelve a abrir el mensaje recibido."];
            require_once __DIR__."/ReplyAI.php";
            return ReplyAI::draft(imap_utf8($o->subject??""),$this->plain($c,$id,imap_fetchstructure($c,$id,FT_UID)));
        }
        if ($a === "read") {
            $body = $this->plain($c, $id, imap_fetchstructure($c, $id, FT_UID));
            imap_setflag_full($c, (string) $id, "\\Seen", ST_UID);
            return [
                "body" =>
                    $body ?:
                    "Sin texto disponible. Abre el original en Webmail.",
                "reply" => $o->message_id ?? "",
            ];
        }
        if ($a === "star") {
            $fn = $o->flagged ? "imap_clearflag_full" : "imap_setflag_full";
            if (!$fn($c, (string) $id, "\\Flagged", ST_UID)) {
                throw new RuntimeException();
            }
        } elseif ($a === "move" && in_array($p["target"], [0, 5, 6], true)) {
            if (
                !imap_mail_move(
                    $c,
                    (string) $id,
                    $this->folder($p["target"]),
                    CP_UID,
                )
            ) {
                throw new RuntimeException();
            }
        } else {
            throw new RuntimeException();
        }
        return [];
    }
}
