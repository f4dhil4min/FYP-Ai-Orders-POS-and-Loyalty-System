<?php
declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table      = 'users';
    protected $primaryKey = 'id';

    protected $returnType = 'array';
    protected $protectFields = true;

    protected $allowedFields = [
        'name', 'email', 'phone', 'password',
        'role', 'branch_id', 'status',
        'created_at', 'updated_at', 'reset_token', 'token_expiry',
        'profile_image',
        'deleted_at', // for soft deletes
    ];

    // timestamps
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // SOFT DELETES
    protected $useSoftDeletes = true;
    protected $deletedField   = 'deleted_at';

    // Ensure customer membership gets created automatically
    protected $afterInsert = ['_ensureMembershipAfterInsert'];
    protected $afterUpdate = ['_ensureMembershipAfterUpdate'];

    /**
     * After a user is inserted, auto-create membership if role=customer.
     */
    protected function _ensureMembershipAfterInsert(array $data): array
    {
        try {
            $id = (int)($data['id'] ?? 0);
            if ($id > 0) {
                $user = $this->find($id);
                if (($user['role'] ?? null) === 'customer') {
                    (new \App\Libraries\MembershipFactory())->ensureForCustomer($id);
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Auto membership (afterInsert) failed: {msg}', ['msg' => $e->getMessage()]);
        }
        return $data;
    }

    /**
     * After a user is updated, if role becomes/was customer, ensure membership exists.
     */
    protected function _ensureMembershipAfterUpdate(array $data): array
    {
        try {
            $ids = $data['id'] ?? [];
            $id  = is_array($ids) ? (int)($ids[0] ?? 0) : (int)$ids;
            if ($id > 0) {
                $user = $this->find($id);
                if (($user['role'] ?? null) === 'customer') {
                    (new \App\Libraries\MembershipFactory())->ensureForCustomer($id);
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Auto membership (afterUpdate) failed: {msg}', ['msg' => $e->getMessage()]);
        }
        return $data;
    }
}
