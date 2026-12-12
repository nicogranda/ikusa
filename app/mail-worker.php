<?php
if (PHP_SAPI !== "cli") {
    exit();
}
require __DIR__ . "/mail-bootstrap.php";
foreach (
    $box->rows(
        "SELECT id FROM ik_outbox WHERE state='queued' ORDER BY id LIMIT 10",
    )
    as $item
) {
    $id = $item["id"];
    $box->sql(
        "UPDATE ik_outbox SET state='processing' WHERE id=? AND state='queued'",
        $id,
    );
    if (!$mysqli->affected_rows) {
        continue;
    }
    $r =
        $box->rows(
            "SELECT q.* FROM ik_outbox q JOIN ik_contacts c ON c.email=q.email AND c.token=q.token WHERE q.id=? AND c.revoked IS NULL AND c.consent IS NOT NULL",
            $id,
        )[0] ?? null;
    $state = "skipped";
    if ($r) {
        try {
            $box->send($r["email"], $r["subject"], $r["html"], "", $r["token"]);
            $state = "sent";
        } catch (Throwable) {
            $state = "review";
        }
    }
    $box->sql("UPDATE ik_outbox SET state=? WHERE id=?", $state, $id);
}
