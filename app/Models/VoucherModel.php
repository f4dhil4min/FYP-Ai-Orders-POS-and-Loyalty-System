<?php
namespace App\Models;

use CodeIgniter\Model;

class VoucherModel extends Model
{
    protected $table      = 'vouchers';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'code','name','type',
        'amount_rm','percent_off','menu_free_qty',
        'points_cost',
        'start_at','end_at','status',
        'created_at','updated_at'
    ];
}
