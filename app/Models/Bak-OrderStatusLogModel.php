<?php
namespace App\Models;

use CodeIgniter\Model;

class OrderStatusLogModel extends Model
{
    protected $table         = 'order_status_logs';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['order_id','status','note','staff_id','created_at'];
}
