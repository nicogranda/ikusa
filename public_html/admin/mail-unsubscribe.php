<?php
ini_set("display_errors", "0");
header("Referrer-Policy: no-referrer");
header("Content-Type: text/html; charset=UTF-8");
$t = $_GET["t"] ?? "";
if (!preg_match('/^[a-f0-9]{64}$/D', $t)) {
    http_response_code(400);
    exit();
}
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    require dirname(__DIR__, 2) . "/app/mail-bootstrap.php";
    $box->sql("UPDATE ik_contacts SET revoked=NOW() WHERE token=?", $t);
    exit("Solicitud de baja procesada.");
}
?>
<form method="post"><button>Cancelar suscripción a IKUSA</button></form>
