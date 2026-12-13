<?php
// Run from the repository root. Read-only unless explicitly invoked with --apply.
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
chdir(dirname(__DIR__, 4) . '/public_html');
require '../app/config/env.php';
require '../app/config/connection.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$apply = $argv === [$argv[0], '--apply'];
$catalog = require __DIR__ . '/catalog.php';
$bindings = require __DIR__ . '/bindings.php';
$lookup = $mysqli->prepare('SELECT id,name,sku,unit_value,category_id FROM products WHERE sku=? OR name=?');
$create = $mysqli->prepare('INSERT INTO products (sku,name,category_id,unit,unit_value,description) VALUES (?,?,?,?,?,?)');
$mysqli->begin_transaction();
try {
    if ($apply) {
        $mysqli->query("SELECT product_id,related_product_id,relationship_type FROM product_relationships LIMIT 0");
        $engine = $mysqli->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products'")->fetch_row();
        if (($engine[0] ?? '') !== 'InnoDB') throw new RuntimeException('Transactional products required');
    }
    foreach ($catalog as $key => [$group,$cycle,$price,$name,$english,$description]) {
        $binding = $bindings[$key] ?? [];
        $sku = $binding['sku'] ?? $key;
        $lookup->bind_param('ss', $sku, $name);
        $lookup->execute();
        $rows = $lookup->get_result()->fetch_all(MYSQLI_ASSOC);
        if ($rows) {
            echo $key . ' REVIEW ' . json_encode($rows, JSON_UNESCAPED_UNICODE) . PHP_EOL;
            if ($apply && (count($rows) !== 1 || $rows[0]['sku'] !== $sku)) {
                throw new RuntimeException("Resolve name/SKU conflict for $key in bindings.php");
            }
            continue;
        }
        $category = $binding['category_id'] ?? null;
        if (isset($binding['sku']) || !is_int($category) || $category < 1) {
            echo "$key SKIP: map existing SKU or specify a category for a new product\n";
            continue;
        }
        $unit = ['month'=>'mes','once'=>'proyecto','quote'=>'consultar'][$cycle];
        echo "$key NEW $name / $category / " . ($price ?? 'consultar') . PHP_EOL;
        if ($apply) {
            $create->bind_param('ssisis', $sku, $name, $category, $unit, $price, $description);
            $create->execute();
        }
    }
    if ($apply) $mysqli->commit();
    else $mysqli->rollback();
} catch (Throwable $e) {
    $mysqli->rollback();
    throw $e;
}
