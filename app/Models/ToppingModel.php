<?php
namespace App\Models;

use CodeIgniter\Model;

class ToppingModel extends Model
{
    protected $table      = 'toppings';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = ['name','price','status'];

    protected array $casts = [
        'price'  => 'float',
        'status' => 'integer',
    ];
}
