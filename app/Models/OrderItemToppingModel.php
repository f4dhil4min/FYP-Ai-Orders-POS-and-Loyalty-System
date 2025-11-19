<?php
declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class OrderItemToppingModel extends Model
{
    protected $table         = 'order_item_toppings';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'order_item_id','topping_id','topping_name','topping_price','qty',
    ];

    /** All toppings for a single item. */
    public function forItem(int $orderItemId): array
    {
        return $this->where('order_item_id', $orderItemId)
                    ->orderBy('id', 'ASC')
                    ->findAll();
    }

    /**
     * Batch fetch toppings grouped by order_item_id.
     * @param int[] $itemIds
     * @return array<int, array<int, array>>
     */
    public function groupedByItemIds(array $itemIds): array
    {
        if (empty($itemIds)) return [];
        $rows = $this->whereIn('order_item_id', $itemIds)
                     ->orderBy('order_item_id', 'ASC')
                     ->orderBy('id', 'ASC')
                     ->findAll();

        $out = [];
        foreach ($rows as $r) {
            $out[(int)$r['order_item_id']][] = $r;
        }
        return $out;
    }
}
