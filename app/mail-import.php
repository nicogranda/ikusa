<?php
if (PHP_SAPI !== "cli") {
    exit();
}
require __DIR__ . "/mail-bootstrap.php";
while (($r = fgetcsv(STDIN, 0, ",", '"', "")) !== false) {
    $email = strtolower(trim($r[0] ?? ""));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        continue;
    }
    $box->sql("INSERT IGNORE INTO ik_contacts(email) VALUES(?)", $email);
    $date = DateTimeImmutable::createFromFormat("!Y-m-d H:i:s", $r[1] ?? "");
    if (
        $date &&
        $date->format("Y-m-d H:i:s") === $r[1] &&
        trim($r[2] ?? "") !== ""
    ) {
        $box->sql(
            "UPDATE ik_contacts SET consent=?,source=?,token=? WHERE email=? AND revoked IS NULL AND consent IS NULL",
            $r[1],
            $r[2],
            bin2hex(random_bytes(32)),
            $email,
        );
    }
}
