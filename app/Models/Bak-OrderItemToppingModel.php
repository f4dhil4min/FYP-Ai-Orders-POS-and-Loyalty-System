<?php
namespace App\Models;

use CodeIgniter\Model;

class OrderItemToppingModel extends Model
{
    protected $table         = 'order_item_toppings';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = ['order_item_id','topping_id','price_delta'];
}
