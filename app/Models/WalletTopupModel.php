<?php
declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class WalletTopupModel extends Model
{
    protected $table         = 'wallet_topups';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $protectFields = true;

    protected $allowedFields = [
        'user_id','amount','status','gateway','gateway_ref',
        'bill_code','bill_id','idempotency_key','payment_url',
        'meta','paid_at','created_at','updated_at'
    ];

    // Helpers
    public function markFailedByRef(string $ref, array $extra = []): bool
    {
        $row = $this->where('gateway_ref', $ref)->first();
        if (!$row) return false;
        $meta = (array) json_decode((string)($row['meta'] ?? '[]'), true);
        $meta = array_merge($meta, $extra);
        return (bool) $this->update((int)$row['id'], [
            'status'     => 'failed',
            'meta'       => json_encode($meta, JSON_UNESCAPED_SLASHES),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
