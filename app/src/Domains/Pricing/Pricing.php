<?php
namespace App\Domains\Pricing;

require_once __DIR__ . '/../../Shared/Model.php';

final class Pricing extends \Src\Shared\Model
{
    protected string $table = 'products';

    public function offers(bool $english): array
    {
        $catalog = require __DIR__ . '/catalog.php';
        $mapping = require __DIR__ . '/bindings.php';
        $ids = [];
        $offers = [];
        $stmt = $this->db->prepare('SELECT id, unit_value FROM products WHERE sku = ?');
        foreach ($catalog as $sku => $entry) {
            $actualSku = $mapping[$sku]['sku'] ?? $sku;
            $stmt->bind_param('s', $actualSku);
            $stmt->execute();
            $rows = $stmt->get_result();
            if ($rows->num_rows !== 1) continue;
            $row = $rows->fetch_assoc();
            $id = (int)$row['id'];
            if (isset($ids[$id])) throw new \LogicException('Duplicate product binding');
            $ids[$id] = $sku;
            $offers[$sku] = [
                'id' => $id,
                'group' => $entry[0],
                'cycle' => $entry[1],
                'name' => $entry[$english ? 4 : 3],
                'scope' => $entry[$english ? 6 : 5],
                'cents' => $entry[1] === 'quote' || (float)$row['unit_value'] <= 0
                    ? null : (int)round(100 * (float)$row['unit_value']),
                'includes' => [],
            ];
        }
        if (!$ids) return [];
        // Only expose bundle components already on the public allowlist.
        $list = implode(',', array_keys($ids));
        $links = $this->db->query("SELECT product_id, related_product_id FROM product_relationships
            WHERE relationship_type = 'includes' AND product_id IN ($list) AND related_product_id IN ($list)");
        if (!$links) throw new \RuntimeException('Check product_relationships schema');
        foreach ($links as $link) {
            $parent = $ids[$link['product_id']];
            $child = $ids[$link['related_product_id']];
            if ($parent !== $child) $offers[$parent]['includes'][] = $child;
        }
        return $offers;
    }
}
