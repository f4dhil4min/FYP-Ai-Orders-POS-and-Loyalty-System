<?php
namespace App\Models;

use CodeIgniter\Model;

class UserPointModel extends Model
{
    protected $table      = 'user_points';
    protected $primaryKey = 'id';
    protected $allowedFields = ['user_id','balance','updated_at'];
}
