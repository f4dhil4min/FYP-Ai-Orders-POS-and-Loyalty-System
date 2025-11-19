<?php
namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table      = 'payments';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'user_id','channel','amount','status','reference_type','reference_id','description','created_at','updated_at'
    ];
}
