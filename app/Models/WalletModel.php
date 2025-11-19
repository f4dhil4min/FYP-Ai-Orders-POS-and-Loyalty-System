<?php
// app/Models/WalletModel.php
declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;
use Config\Database;

class WalletModel extends Model
{
    protected $table      = 'wallets';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['user_id','balance','created_at','updated_at'];

    public function getOrCreateByUser(int $userId): array
    {
        $db = Database::connect();
        $row = $db->table('wallets')->where('user_id', $userId)->get()->getRowArray();
        if ($row) return $row;

        $now = date('Y-m-d H:i:s');
        $db->table('wallets')->insert([
            'user_id'    => $userId,
            'balance'    => 0.00,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $row = $db->table('wallets')->where('user_id', $userId)->get()->getRowArray();
        return $row ?: ['user_id'=>$userId,'balance'=>0.00];
    }
}
