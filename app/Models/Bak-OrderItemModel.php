<?php
namespace App\Models;

use CodeIgniter\Model;

class OrderItemModel extends Model
{
    protected $table         = 'order_items';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'order_id','menu_id','size_id','sugar_id',
        'name_snap','price_snap','qty','total_rm','note','options_json'
    ];
}
