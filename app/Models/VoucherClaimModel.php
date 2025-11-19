<?php
namespace App\Models;

use CodeIgniter\Model;

class VoucherClaimModel extends Model
{
    protected $table      = 'voucher_claims';
    protected $primaryKey = 'id';

    // Adjust to match your columns. These are common fields:
    protected $allowedFields = [
        'voucher_id',     // INT
        'user_id',        // INT
        'status',         // ENUM('claimed','used','expired','cancelled')
        'order_id',       // INT nullable (set when used on an order)
        'points_spent',   // INT nullable (points deducted at claim time)
        'claimed_at',     // DATETIME nullable
        'used_at',        // DATETIME nullable
        'created_at',     // DATETIME
        'updated_at',     // DATETIME
    ];

    protected $useTimestamps = false; // we set timestamps manually

    /**
     * Convenience: create a "claimed" row.
     */
    public function createClaim(int $userId, int $voucherId, ?int $pointsSpent = null): int
    {
        return $this->insert([
            'voucher_id'   => $voucherId,
            'user_id'      => $userId,
            'status'       => 'claimed',
            'order_id'     => null,
            'points_spent' => $pointsSpent,
            'claimed_at'   => date('Y-m-d H:i:s'),
            'used_at'      => null,
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ], true);
    }

    /**
     * Mark an existing claim as used by an order.
     */
    public function markUsed(int $claimId, int $orderId): bool
    {
        return $this->update($claimId, [
            'status'     => 'used',
            'order_id'   => $orderId,
            'used_at'    => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
