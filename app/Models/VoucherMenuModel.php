<?php
namespace App\Models;

use CodeIgniter\Model;

// app/Models/VoucherMenuModel.php
class VoucherMenuModel extends Model {
  protected $table = 'voucher_menus';
  protected $primaryKey = 'id';
  protected $allowedFields = ['voucher_id','menu_id'];
  protected $returnType = 'array';
}


