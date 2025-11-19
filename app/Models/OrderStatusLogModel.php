<?php
declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;
use Config\Database;

class OrderStatusLogModel extends Model
{
    protected $table         = 'order_status_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'order_id','status','note','staff_id','created_at',
    ];

    /** Append a status entry (and optionally update the order’s status). */
    public function log(int $orderId, string $status, ?string $note = null, ?int $staffId = null, bool $updateOrder = true): int
    {
        $now = date('Y-m-d H:i:s');

        $id = $this->insert([
            'order_id'   => $orderId,
            'status'     => $status,
            'note'       => $note,
            'staff_id'   => $staffId,
            'created_at' => $now,
        ], true);

        if ($updateOrder) {
            $db = Database::connect();
            $db->table('orders')->where('id', $orderId)->update([
                'status'     => $status,
                'updated_at' => $now,
            ]);
        }

        return (int)$id;
    }

    /** Latest status row for an order. */
    public function lastStatus(int $orderId): ?array
    {
        return $this->where('order_id', $orderId)
                    ->orderBy('id', 'DESC')
                    ->first();
    }

    /** Full timeline (oldest → newest). */
    public function timeline(int $orderId): array
    {
        return $this->where('order_id', $orderId)
                    ->orderBy('id', 'ASC')
                    ->findAll();
    }
}
