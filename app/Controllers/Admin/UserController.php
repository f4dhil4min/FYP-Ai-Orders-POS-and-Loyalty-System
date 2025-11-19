<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Models\BranchModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

class UserController extends BaseController
{
    protected UserModel $userModel;
    protected BranchModel $branchModel;

    public function __construct()
    {
        $this->userModel   = new UserModel();
        $this->branchModel = new BranchModel();
    }

    public function index()
    {
        // Soft-deleted rows are excluded by default.
        $users = $this->userModel
            ->select('users.*, branches.name AS branch_name')
            ->join('branches', 'branches.id = users.branch_id', 'left')
            ->orderBy('users.id', 'DESC')
            ->findAll();

        $branches = $this->branchModel->select('id, name')->findAll();

        return view('admin/users/list', [
            'title'    => 'User Management',
            'users'    => $users,
            'branches' => $branches
        ]);
    }

    public function create()
    {
        $branches = $this->branchModel->select('id, name')->findAll();
        return view('admin/users/create', [
            'title'    => 'Add New User',
            'branches' => $branches
        ]);
    }

    public function store()
    {
        $rules = [
            'name'     => 'required|min_length[3]',
            'email'    => 'required|valid_email|is_unique[users.email]',
            'phone'    => 'permit_empty|is_unique[users.phone]',
            'role'     => 'required',
            'password' => 'required|min_length[6]',
            'status'   => 'permit_empty|in_list[0,1]',
        ];

        $file = $this->request->getFile('profile_image');
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['profile_image'] =
                'uploaded[profile_image]|is_image[profile_image]'
                . '|mime_in[profile_image,image/jpg,image/jpeg,image/png,image/webp]'
                . '|max_size[profile_image,2048]';
        }

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', $this->validator->listErrors());
        }

        $status = $this->request->getPost('status');
        $status = ($status === null || $status === '') ? 1 : (int)$status;

        $profilePath = null;
        if ($file && $file->isValid() && $file->getError() === UPLOAD_ERR_OK) {
            $uploadDir = FCPATH . 'storage/uploads/profiles';
            if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0775, true); }
            $ext     = $file->getClientExtension() ?: $file->getExtension();
            $newName = time() . '_' . bin2hex(random_bytes(4)) . '.' . strtolower($ext);
            $file->move($uploadDir, $newName);
            $profilePath = 'storage/uploads/profiles/' . $newName;
        } elseif ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            return redirect()->back()->withInput()
                ->with('error', 'Upload failed: ' . $file->getErrorString() . ' (' . $file->getError() . ')');
        }

        try {
            $this->userModel->insert([
                'name'          => (string)$this->request->getPost('name'),
                'email'         => (string)$this->request->getPost('email'),
                'phone'         => (string)$this->request->getPost('phone'),
                'password'      => password_hash((string)$this->request->getPost('password'), PASSWORD_DEFAULT),
                'role'          => (string)$this->request->getPost('role'),
                'branch_id'     => $this->request->getPost('branch_id') ?: null,
                'status'        => $status,
                'profile_image' => $profilePath,
            ]);
        } catch (DatabaseException $e) {
            return redirect()->back()->withInput()->with('error', 'Create failed: '.$e->getMessage());
        }

        return redirect()->to('admin/users')->with('success', 'User added successfully.');
    }

    public function edit($id)
    {
        $user = $this->userModel->find($id);
        if (!$user) {
            return redirect()->to('admin/users')->with('error', 'User not found.');
        }

        $branches = $this->branchModel->select('id, name')->findAll();

        return view('admin/users/edit', [
            'title'    => 'Edit User',
            'user'     => $user,
            'branches' => $branches
        ]);
    }

    public function update($id)
    {
        $user = $this->userModel->find($id);
        if (!$user) {
            return redirect()->to('admin/users')->with('error', 'User not found.');
        }

        $rules = [
            'name'  => 'required|min_length[3]',
            'email' => "required|valid_email|is_unique[users.email,id,{$id}]",
            'phone' => "permit_empty|is_unique[users.phone,id,{$id}]",
            'role'  => 'required',
            'status'=> 'permit_empty|in_list[0,1]',
        ];

        $file = $this->request->getFile('profile_image');
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['profile_image'] =
                'uploaded[profile_image]|is_image[profile_image]'
                . '|mime_in[profile_image,image/jpg,image/jpeg,image/png,image/webp]'
                . '|max_size[profile_image,2048]';
        }

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', $this->validator->listErrors());
        }

        $updateData = [
            'name'      => (string)$this->request->getPost('name'),
            'email'     => (string)$this->request->getPost('email'),
            'phone'     => (string)$this->request->getPost('phone'),
            'role'      => (string)$this->request->getPost('role'),
            'branch_id' => $this->request->getPost('branch_id') ?: null,
        ];

        if (null !== $this->request->getPost('status')) {
            $st = $this->request->getPost('status');
            $updateData['status'] = is_numeric($st) ? (int)$st : (strtolower((string)$st) === 'active' ? 1 : 0);
        }

        if ($this->request->getPost('password')) {
            $updateData['password'] = password_hash((string)$this->request->getPost('password'), PASSWORD_DEFAULT);
        }

        if ($file && $file->isValid() && $file->getError() === UPLOAD_ERR_OK) {
            $uploadDir = FCPATH . 'storage/uploads/profiles';
            if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0775, true); }
            $ext     = $file->getClientExtension() ?: $file->getExtension();
            $newName = time() . '_' . bin2hex(random_bytes(4)) . '.' . strtolower($ext);
            $file->move($uploadDir, $newName);
            $newRelPath = 'storage/uploads/profiles/' . $newName;

            if (!empty($user['profile_image'])) {
                $oldAbs = FCPATH . ltrim($user['profile_image'], '/');
                if (is_file($oldAbs)) { @unlink($oldAbs); }
            }

            $updateData['profile_image'] = $newRelPath;
        } elseif ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            return redirect()->back()->withInput()
                ->with('error', 'Upload failed: ' . $file->getErrorString() . ' (' . $file->getError() . ')');
        }

        try {
            $this->userModel->update($id, $updateData);
        } catch (DatabaseException $e) {
            return redirect()->back()->withInput()->with('error', 'Update failed: '.$e->getMessage());
        }

        return redirect()->to('admin/users')->with('success', 'User updated successfully.');
    }

    public function delete($id)
    {
        // ✅ allow both POST and DELETE (method spoofing)
        $method = strtolower($this->request->getMethod());
        if (!in_array($method, ['post','delete'], true)) {
            return redirect()->to('admin/users')->with('error', 'Invalid request method.');
        }

        $current = session('user') ?? [];
        $target  = $this->userModel->find($id);

        if (!$target) {
            return redirect()->to('admin/users')->with('error', 'User not found.');
        }

        if (!empty($current['id']) && (int)$current['id'] === (int)$id) {
            return redirect()->to('admin/users')->with('error', 'You cannot delete your own account.');
        }

        if (($target['role'] ?? '') === 'administrator') {
            $adminCount = $this->userModel->where('role', 'administrator')->countAllResults();
            if ($adminCount <= 1) {
                return redirect()->to('admin/users')->with('error', 'Cannot delete the last administrator.');
            }
        }

        try {
            // Soft delete (UserModel should have useSoftDeletes=true)
            $this->userModel->delete($id);
        } catch (DatabaseException $e) {
            return redirect()->to('admin/users')->with('error', 'Delete failed: '.$e->getMessage());
        }

        return redirect()->to('admin/users')->with('success', 'User deleted successfully.');
    }

    public function bulkDelete()
    {
        $ids = (array)$this->request->getPost('ids');
        $ids = array_values(array_filter(array_map('intval', $ids), static fn($v)=>$v>0));
        if (empty($ids)) {
            return redirect()->back()->with('error', 'No users selected.');
        }

        $current = session('user') ?? [];
        $ids = array_values(array_filter($ids, function($id) use ($current) {
            return empty($current['id']) || (int)$current['id'] !== (int)$id;
        }));

        if (empty($ids)) {
            return redirect()->back()->with('error', 'No valid users to delete (you cannot delete your own account).');
        }

        $adminsToDelete = $this->userModel->select('id')
            ->whereIn('id', $ids)->where('role', 'administrator')->countAllResults();

        if ($adminsToDelete > 0) {
            $totalAdmins = $this->userModel->where('role', 'administrator')->countAllResults();
            if ($totalAdmins - $adminsToDelete < 1) {
                return redirect()->back()->with('error', 'Bulk delete would remove the last administrator.');
            }
        }

        try {
            // Soft delete in bulk
            $this->userModel->whereIn('id', $ids)->delete();
        } catch (DatabaseException $e) {
            return redirect()->back()->with('error', 'Bulk delete failed: '.$e->getMessage());
        }

        return redirect()->to(site_url('admin/users'))
                         ->with('success', count($ids).' user(s) deleted.');
    }

    /** ========== IMPERSONATION ========== */

    public function loginAs($id)
    {
        $admin = session('user') ?? null;
        if (!$admin || ($admin['role'] ?? '') !== 'administrator') {
            return redirect()->to('admin/users')->with('error', 'Action not allowed.');
        }

        if (session()->has('impersonator_id')) {
            return redirect()->back()->with('error', 'Already impersonating. Click "Return to Admin" first.');
        }

        $targetUser = $this->userModel->find($id);
        if (!$targetUser) {
            return redirect()->to('admin/users')->with('error', 'User not found.');
        }

        if (($targetUser['role'] ?? '') === 'administrator' && (int)$admin['id'] !== (int)$id) {
            return redirect()->to('admin/users')->with('error', 'Cannot impersonate another administrator.');
        }

        // Save snapshot + id
        session()->set('impersonator_id', $admin['id']);
        session()->set('impersonator', [
            'id'        => $admin['id'],
            'name'      => $admin['name'] ?? '',
            'email'     => $admin['email'] ?? '',
            'role'      => $admin['role'] ?? 'administrator',
            'branch_id' => $admin['branch_id'] ?? null,
        ]);

        // Switch identity
        session()->set('user', [
            'id'        => $targetUser['id'],
            'name'      => $targetUser['name'],
            'email'     => $targetUser['email'],
            'role'      => $targetUser['role'],
            'branch_id' => $targetUser['branch_id'],
        ]);
        session()->regenerate();

        return $this->redirectByRole($targetUser['role']);
    }

    public function returnToAdmin()
    {
        $snapshot = session('impersonator');
        $impId    = session('impersonator_id');

        if (!$impId && !$snapshot) {
            return redirect()->to('/login');
        }

        if (!$snapshot) {
            $admin = $this->userModel->withDeleted()->find($impId);
            if (!$admin) {
                session()->remove('impersonator_id');
                session()->destroy();
                return redirect()->to('/login');
            }
            $snapshot = [
                'id'        => $admin['id'],
                'name'      => $admin['name'],
                'email'     => $admin['email'],
                'role'      => $admin['role'],
                'branch_id' => $admin['branch_id'],
            ];
        }

        session()->set('user', $snapshot);
        session()->remove('impersonator');
        session()->remove('impersonator_id');
        session()->regenerate();

        return redirect()->to('/admin/dashboard')->with('success', 'Returned to admin session.');
    }

    private function redirectByRole($role)
    {
        switch ($role) {
            case 'administrator': return redirect()->to('/admin/dashboard');
            case 'branch':        return redirect()->to('/branch/dashboard');
            case 'counter':       return redirect()->to('/counter/dashboard');
            case 'kitchen':       return redirect()->to('/kitchen/dashboard');
            case 'customer':      return redirect()->to('/app/home');
            default:              return redirect()->to('/login');
        }
    }

    /**
     * Optional: force (hard) delete only when there are no dependencies.
     * Accept POST/DELETE same as soft delete.
     */
    public function forceDelete($id)
    {
        $method = strtolower($this->request->getMethod());
        if (!in_array($method, ['post','delete'], true)) {
            return redirect()->to('admin/users')->with('error', 'Invalid request method.');
        }

        $current = session('user') ?? [];
        if (!empty($current['id']) && (int)$current['id'] === (int)$id) {
            return redirect()->to('admin/users')->with('error', 'You cannot delete your own account.');
        }

        $target = $this->userModel->withDeleted()->find($id);
        if (!$target) {
            return redirect()->to('admin/users')->with('error', 'User not found.');
        }

        if (($target['role'] ?? '') === 'administrator') {
            $adminCount = $this->userModel->where('role','administrator')->countAllResults();
            if ($adminCount <= 1) {
                return redirect()->to('admin/users')->with('error', 'Cannot delete the last administrator.');
            }
        }

        $db = \Config\Database::connect();
        $has = [
            'orders'         => (int) $db->table('orders')->groupStart()->where('user_id',$id)->orWhere('staff_id',$id)->groupEnd()->countAllResults(),
            'wallets'        => (int) $db->table('wallets')->where('user_id',$id)->countAllResults(),
            'memberships'    => (int) $db->table('memberships')->where('user_id',$id)->countAllResults(),
            'user_points'    => (int) $db->table('user_points')->where('user_id',$id)->countAllResults(),
            'voucher_claims' => (int) $db->table('voucher_claims')->where('user_id',$id)->countAllResults(),
            'payments'       => (int) ( $db->tableExists('payments') ? $db->table('payments')->where('user_id',$id)->countAllResults() : 0 ),
        ];
        $totalDeps = array_sum($has);

        if ($totalDeps > 0) {
            $list = implode(', ', array_keys(array_filter($has)));
            return redirect()->to('admin/users')->with('error',
                "Cannot hard-delete: linked records exist in {$list}.");
        }

        // remove profile image file if any
        if (!empty($target['profile_image'])) {
            $abs = FCPATH . ltrim($target['profile_image'], '/');
            if (is_file($abs)) { @unlink($abs); }
        }

        // hard delete
        $this->userModel->delete($id, true);

        return redirect()->to('admin/users')->with('success', 'User permanently deleted.');
    }
}
