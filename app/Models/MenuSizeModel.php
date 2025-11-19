<?php
namespace App\Models;

use CodeIgniter\Model;

class MenuSizeModel extends Model
{
    protected $table      = 'menu_sizes';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'menu_id','label','price','status','sort_order','created_at','updated_at'
    ];

    protected array $casts = [
        'menu_id'    => 'integer',
        'price'      => 'float',
        'status'     => 'integer',
        'sort_order' => 'integer',
    ];

    public function activeByMenu(int $menuId): array
    {
        return $this->where('menu_id', $menuId)
                    ->where('status', 1)
                    ->orderBy('sort_order', 'ASC')
                    ->findAll();
    }
}
