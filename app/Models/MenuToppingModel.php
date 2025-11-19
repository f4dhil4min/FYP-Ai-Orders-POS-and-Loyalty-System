<?php
namespace App\Models;

use CodeIgniter\Model;

class MenuToppingModel extends Model
{
    protected $table      = 'menu_toppings';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = ['menu_id','topping_id','status'];

    protected array $casts = [
        'menu_id'    => 'integer',
        'topping_id' => 'integer',
        'status'     => 'integer',
    ];

    /** Allowed toppings (with price) for a menu */
    public function allowedWithPrice(int $menuId): array
    {
        return $this->select('toppings.id, toppings.name, toppings.price')
            ->join('toppings', 'toppings.id = menu_toppings.topping_id')
            ->where('menu_toppings.menu_id', $menuId)
            ->where('menu_toppings.status', 1)
            ->where('toppings.status', 1)
            ->orderBy('toppings.name', 'ASC')
            ->findAll();
    }
}
