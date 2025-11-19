<?php
// app/Models/WalletTransactionModel.php
declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class WalletTransactionModel extends Model
{
    protected $table      = 'wallet_transactions';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'user_id','type','amount','status',
        'reference_type','reference_id',
        'idempotency_key','gateway','gateway_ref','meta',
        'created_at','updated_at',
    ];
}
