<?php

namespace App\Controllers\Branch;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Models\BranchModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

class StaffController extends BaseController
{
    protected UserModel $userModel;
    protected BranchModel $branchModel;

    private array $allowedRoles = ['counter', 'kitchen'];

    public function __construct()
    {
        $this->userModel   = new UserModel();
        $this->branchModel = new BranchModel();
    }

    private function currentBranchId(): int
    {
        $bid = (int) (session('user.branch_id') ?? 0);
        if ($bid <= 0) $bid = (int) (session('branch_id') ?? 0);
        if ($bid <= 0) $bid = (int) (session('branch.id') ?? 0);
        return $bid;
    }

    private function ensureCanTouch(array $user = null)
    {
        if (!$user) {
            return redirect()->to('branch/staff')->with('error', 'User not found.');
        }
        if ((int)$user['branch_id'] !== $this->currentBranchId()) {
            return redirect()->to('branch/staff')->with('error', 'Not allowed for another branch.');
        }
        if (!in_array($user['role'], $this->allowedRoles, true)) {
            return redirect()->to('branch/staff')->with('error', 'Only counter/kitchen users are manageable here.');
        }
        return null;
    }

    public function index()
    {
        $bid = $this->currentBranchId();
        $users = $this->userModel
            ->where('branch_id', $bid)
            ->whereIn('role', $this->allowedRoles)
            ->orderBy('id', 'DESC')
            ->findAll();

        $branch = $this->branchModel->find($bid);

        return view('branch/staff/list', [
            'title'  => 'Branch Staff',
            'users'  => $users,
            'branch' => $branch,
        ]);
    }

    public function create()
    {
        $bid = $this->currentBranchId();
        $branch = $this->branchModel->find($bid);

        return view('branch/staff/create', [
            'title'  => 'Add Staff (Counter/Kitchen)',
            'branch' => $branch,
        ]);
    }

    public function store()
    {
        $bid = $this->currentBranchId();
        if ($bid < 1) {
            return redirect()->back()->with('error', 'Your account has no branch assigned.');
        }

        $rules = [
            'name'     => 'required|min_length[3]',
            'email'    => 'required|valid_email|is_unique[users.email]',
            'phone'    => 'required|is_unique[users.phone]',
            'role'     => 'required|in_list[counter,kitchen]',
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

        // Handle upload (optional)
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
                'name'         => $this->request->getPost('name'),
                'email'        => $this->request->getPost('email'),
                'phone'        => $this->request->getPost('phone'),
                'password'     => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
                'role'         => $this->request->getPost('role'),
                'branch_id'    => $bid,
                'status'       => $status,
                'profile_image'=> $profilePath,
                'created_at'   => date('Y-m-d H:i:s'),
            ]);
        } catch (DatabaseException $e) {
            return redirect()->back()->withInput()->with('error', 'Create failed: '.$e->getMessage());
        }

        return redirect()->to('branch/staff')->with('success', 'Staff user added.');
    }

    public function edit($id)
    {
        $user = $this->userModel->find($id);
        if ($resp = $this->ensureCanTouch($user)) { return $resp; }

        $branch = $this->branchModel->find($this->currentBranchId());

        return view('branch/staff/edit', [
            'title'  => 'Edit Staff',
            'user'   => $user,
            'branch' => $branch,
        ]);
    }

    public function update($id)
    {
        $user = $this->userModel->find($id);
        if ($resp = $this->ensureCanTouch($user)) { return $resp; }

        $rules = [
            'name'  => 'required|min_length[3]',
            'email' => "required|valid_email|is_unique[users.email,id,{$id}]",
            'phone' => "required|is_unique[users.phone,id,{$id}]",
            'role'  => 'required|in_list[counter,kitchen]',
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
            'name'      => $this->request->getPost('name'),
            'email'     => $this->request->getPost('email'),
            'phone'     => $this->request->getPost('phone'),
            'role'      => $this->request->getPost('role'),
            'branch_id' => $this->currentBranchId(),
        ];

        if (null !== $this->request->getPost('status')) {
            $st = $this->request->getPost('status');
            $updateData['status'] = is_numeric($st) ? (int)$st : (strtolower($st) === 'active' ? 1 : 0);
        }

        if ($this->request->getPost('password')) {
            $updateData['password'] = password_hash($this->request->getPost('password'), PASSWORD_DEFAULT);
        }

        // Replace image (optional)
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

        return redirect()->to('branch/staff')->with('success', 'Staff user updated.');
    }

    public function delete($id)
    {
        $current = session('user') ?? [];
        $target  = $this->userModel->find($id);
        if ($resp = $this->ensureCanTouch($target)) { return $resp; }

        if (!empty($current['id']) && (int)$current['id'] === (int)$id) {
            return redirect()->to('branch/staff')->with('error', 'You cannot delete your own account.');
        }

        try {
            $this->userModel->delete($id);
        } catch (DatabaseException $e) {
            return redirect()->to('branch/staff')->with('error', 'Delete failed: '.$e->getMessage());
        }

        return redirect()->to('branch/staff')->with('success', 'Staff user deleted.');
    }

    public function bulkDelete()
    {
        $ids = (array) $this->request->getPost('ids');
        $ids = array_values(array_filter(array_map('intval', $ids), static fn($v)=> $v>0));
        if (empty($ids)) {
            return redirect()->back()->with('error', 'No users selected.');
        }

        $bid = $this->currentBranchId();

        // Limit to current branch + allowed roles
        $validIds = $this->userModel->select('id')
            ->where('branch_id', $bid)
            ->whereIn('role', $this->allowedRoles)
            ->whereIn('id', $ids)
            ->findColumn('id');

        if (empty($validIds)) {
            return redirect()->back()->with('error', 'No valid users to delete.');
        }

        // Prevent deleting yourself
        $currentId = (int)(session('user')['id'] ?? 0);
        $validIds  = array_values(array_filter($validIds, fn($id) => (int)$id !== $currentId));

        if (empty($validIds)) {
            return redirect()->back()->with('error', 'No valid users to delete.');
        }

        try {
            $this->userModel->whereIn('id', $validIds)->delete();
        } catch (DatabaseException $e) {
            return redirect()->back()->with('error', 'Bulk delete failed: '.$e->getMessage());
        }

        return redirect()->to('branch/staff')->with('success', count($validIds).' user(s) deleted.');
    }
}
