<?php
declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;
use Config\Database;

class OrderItemModel extends Model
{
    protected $table         = 'order_items';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'order_id','menu_id','size_id','sugar_id',
        'item_name','size_label','sugar_label',
        'qty','unit_price_rm','toppings_total_rm',
        'line_subtotal_rm','line_discount_rm','line_total_rm',
        'created_at',
    ];

    /** Small helper for 2dp monetary rounding */
    public static function r2(float $n): float { return round($n, 2); }

    /**
     * Create one line item (and its toppings) and compute all line totals.
     *
     * @param array<int,array{name:int,name?:string,price:float,qty?:int}> $toppings
     *        Example: [ ['id'=>1,'name'=>'Boba','price'=>1.00,'qty'=>1], ... ]
     */
    public function addItem(
        int $orderId,
        int $menuId,
        string $itemName,
        int $qty,
        float $unitPriceRm,
        ?int $sizeId = null,
        ?string $sizeLabel = null,
        ?int $sugarId = null,
        ?string $sugarLabel = null,
        array $toppings = []
    ): array {
        $qty          = max(1, $qty);
        $unitPriceRm  = self::r2($unitPriceRm);

        // Sum toppings (per unit) then scale by qty
        $perUnitTop = 0.0;
        foreach ($toppings as $t) {
            $tQty   = (int)($t['qty'] ?? 1);
            $tPrice = (float)($t['price'] ?? 0);
            $perUnitTop += $tPrice * max(1, $tQty);
        }
        $toppingsTotal = self::r2($perUnitTop * $qty);

        $lineSubtotal  = self::r2(($unitPriceRm * $qty) + $toppingsTotal);
        $lineDiscount  = 0.0;                               // keep zero; order-level voucher handles rest
        $lineTotal     = self::r2($lineSubtotal - $lineDiscount);

        $now = date('Y-m-d H:i:s');

        $db = Database::connect();
        $db->transStart();

        // Insert item row
        $itemId = $this->insert([
            'order_id'          => $orderId,
            'menu_id'           => $menuId,
            'size_id'           => $sizeId,
            'sugar_id'          => $sugarId,
            'item_name'         => $itemName,
            'size_label'        => $sizeLabel,
            'sugar_label'       => $sugarLabel,
            'qty'               => $qty,
            'unit_price_rm'     => $unitPriceRm,
            'toppings_total_rm' => $toppingsTotal,
            'line_subtotal_rm'  => $lineSubtotal,
            'line_discount_rm'  => $lineDiscount,
            'line_total_rm'     => $lineTotal,
            'created_at'        => $now,
        ], true);

        // Insert toppings (store total qty across the line)
        if (!empty($toppings)) {
            $ot = new OrderItemToppingModel();
            foreach ($toppings as $t) {
                $ot->insert([
                    'order_item_id' => (int)$itemId,
                    'topping_id'    => (int)($t['id'] ?? 0),
                    'topping_name'  => (string)($t['name'] ?? ''),
                    'topping_price' => self::r2((float)($t['price'] ?? 0)),
                    'qty'           => (int)max(1, ($t['qty'] ?? 1)) * $qty, // total count in the line
                ]);
            }
        }

        $db->transComplete();

        return $this->find((int)$itemId);
    }

    /**
     * Re-price an existing item (e.g., qty or size changed) and update line totals.
     * Call OrderModel::recalcTotals($orderId) afterwards to refresh order totals.
     */
    public function repriceItem(int $itemId, int $qty, float $unitPriceRm): array
    {
        $row = $this->find($itemId);
        if (!$row) {
            throw new \RuntimeException("Order item not found: {$itemId}");
        }
        $qty         = max(1, $qty);
        $unitPriceRm = self::r2($unitPriceRm);

        // Get toppings sum (stored as total per line already)
        $toppingsTotal = self::r2((float)($row['toppings_total_rm'] ?? 0));
        // If toppings were originally captured for a different qty, leave as-is (explicit).
        $lineSubtotal  = self::r2(($unitPriceRm * $qty) + $toppingsTotal);
        $lineDiscount  = self::r2((float)($row['line_discount_rm'] ?? 0));
        $lineTotal     = self::r2($lineSubtotal - $lineDiscount);

        $this->update($itemId, [
            'qty'               => $qty,
            'unit_price_rm'     => $unitPriceRm,
            'line_subtotal_rm'  => $lineSubtotal,
            'line_total_rm'     => $lineTotal,
        ]);

        return $this->find($itemId);
    }

    /** Convenience: fetch items and attach toppings list per item. */
    public function itemsWithToppings(int $orderId): array
    {
        $items = $this->where('order_id', $orderId)
                      ->orderBy('id', 'ASC')
                      ->findAll();

        if (!$items) return [];

        $ids = array_column($items, 'id');
        $topsByItem = (new OrderItemToppingModel())->groupedByItemIds($ids);

        foreach ($items as &$it) {
            $it['toppings'] = $topsByItem[$it['id']] ?? [];
        }
        unset($it);

        return $items;
    }

    /** Simple list for an order. */
    public function forOrder(int $orderId): array
    {
        return $this->where('order_id', $orderId)
                    ->orderBy('id', 'ASC')
                    ->findAll();
    }
}
