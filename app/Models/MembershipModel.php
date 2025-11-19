<?php
namespace App\Models;

use CodeIgniter\Model;

class MembershipModel extends Model
{
    protected $table      = 'memberships';
    protected $primaryKey = 'id';

    protected $returnType = 'array';
    protected $allowedFields = [
        'user_id','card_no','display_code','qr_token','status','last_used_at','created_at','updated_at'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function withUser(int $id)
    {
        return $this->select('memberships.*, users.name AS user_name, users.email AS user_email')
            ->join('users','users.id=memberships.user_id','left')
            ->where('memberships.id', $id)->first();
    }

    public function byToken(string $token)
    {
        return $this->select('memberships.*, users.name AS user_name, users.email AS user_email')
            ->join('users','users.id=memberships.user_id','left')
            ->where('qr_token',$token)->first();
    }

    public function byCode(string $code)
    {
        return $this->select('memberships.*, users.name AS user_name, users.email AS user_email')
            ->join('users','users.id=memberships.user_id','left')
            ->where('display_code', strtoupper($code))->first();
    }
}
