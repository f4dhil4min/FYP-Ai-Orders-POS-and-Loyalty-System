<?php
namespace App\Models;

use CodeIgniter\Model;

class SugarLevelModel extends Model
{
    protected $table      = 'sugar_levels';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = ['label','status','sort_order'];

    protected array $casts = [
        'status'     => 'integer',
        'sort_order' => 'integer',
    ];

    public function active(): array
    {
        return $this->where('status', 1)
                    ->orderBy('sort_order', 'ASC')
                    ->findAll();
    }
}
