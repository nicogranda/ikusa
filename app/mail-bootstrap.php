<?php
require __DIR__ . "/config/env.php";
require __DIR__ . "/config/connection.php";
require_once __DIR__ . "/src/Domains/Admin/Mailbox/Mailbox.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$mysqli->set_charset("utf8mb4");
$box = new \Ikusa\Mailbox($mysqli);
