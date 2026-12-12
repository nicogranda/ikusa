<?php
ini_set("display_errors", "0");
session_start();
require __DIR__ . "/auth.php";
header("Cache-Control: no-store");
$_SESSION["mail_csrf"] ??= bin2hex(random_bytes(32));
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    header("Content-Type: application/json");
    if (!hash_equals($_SESSION["mail_csrf"], $_SERVER["HTTP_X_CSRF"] ?? "")) {
        http_response_code(403);
        exit("{}");
    }
    try {
        require dirname(__DIR__, 2) . "/app/mail-bootstrap.php";
        if (empty($_ENV["MAILBOX_IMAP"]) || empty($_ENV["MAILBOX_PASSWORD"]) || !extension_loaded("imap")) {exit(json_encode(["error"=>"Falta configurar IMAP en el servidor. Puedes seguir usando Webmail desde el menú lateral."]));}
        echo json_encode(
            $box->handle(
                json_decode(
                    file_get_contents("php://input"),
                    true,
                    32,
                    JSON_THROW_ON_ERROR,
                ),
            ),
            JSON_INVALID_UTF8_SUBSTITUTE,
        );
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode([
            "error" =>
                "Operación no confirmada. Revisa la conexión y Enviados antes de repetir.",
        ]);
    }
    exit();
}
?>
<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>IKUSA Mail</title><link rel="stylesheet" href="inbox.css"><div id="root"></div><script>window.csrf=<?= json_encode(
    $_SESSION["mail_csrf"],
) ?></script><script src="inbox.js"></script></html>
