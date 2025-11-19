<?php
namespace App\Models;

use CodeIgniter\Model;

class MenuModel extends Model
{
    protected $table      = 'menus';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'category_id','name','slug','description','price','image_path','status',
        'created_at','updated_at'
    ];

    // Only keep $casts as a *typed* array. Do NOT add types to CI core props like $table.
    protected array $casts = [
        'category_id' => 'integer',
        'price'       => 'float',
        'status'      => 'integer',
    ];
}
