<?php
namespace App\Models;

use CodeIgniter\Model;

class MenuBranchModel extends Model
{
    protected $table      = 'menu_branches';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = ['menu_id','branch_id','is_available','branch_price'];

    protected array $casts = [
        'menu_id'      => 'integer',
        'branch_id'    => 'integer',
        'is_available' => 'integer',
    ];
}
