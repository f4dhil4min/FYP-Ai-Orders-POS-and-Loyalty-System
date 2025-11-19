<?php
namespace App\Models;

use CodeIgniter\Model;

class PointsPolicyModel extends Model
{
    protected $table      = 'points_policies';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'code','name','earn_rate','redeem_value','expiry_days','status','created_at','updated_at'
    ];
    protected $useTimestamps = false;

    public function activePolicy(): ?array
    {
        // last enabled policy wins
        return $this->where('status', 1)->orderBy('id','DESC')->first();
    }
}
