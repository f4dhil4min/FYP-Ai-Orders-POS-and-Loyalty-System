<?php

namespace App\Models;

use CodeIgniter\Model;

class UserProfileModel extends Model
{
    protected $table         = 'user_profiles';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'user_id','display_name','phone','avatar_url','birthdate','gender'
    ];

    public function getForUser(int $userId): array
    {
        $row = $this->where('user_id',$userId)->first();
        if ($row) return $row;

        $id = $this->insert(['user_id'=>$userId], true);
        return $this->find($id);
    }
}
