<?php
namespace App\Models;

use CodeIgniter\Model;

class PointTransactionModel extends Model
{
    protected $table      = 'point_transactions';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'user_id','policy_id','type','points','amount',
        'reference_type','reference_id','expires_at','meta','created_at'
    ];
    protected $useTimestamps = false;
}
