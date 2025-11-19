<?php
namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\MembershipModel;
use App\Models\UserModel;
use App\Libraries\QrService;
use CodeIgniter\Database\Exceptions\DatabaseException;

class MembershipsController extends BaseController
{
    protected MembershipModel $membership;
    protected UserModel $users;
    protected QrService $qr;

    public function __construct()
    {
        $this->membership = new MembershipModel();
        $this->users      = new UserModel();
        $this->qr         = new QrService();
    }

    /** List page */
    public function index()
    {
        $rows = $this->membership
            ->select('memberships.*, users.name AS user_name, users.email AS user_email')
            ->join('users','users.id=memberships.user_id','left')
            ->orderBy('users.name','asc')
            ->findAll();

        return view('admin/memberships/list', compact('rows'));
    }

    /** Create form */
    public function create()
    {
        // Only users with role=customer and who DON'T already have a membership
        $users = $this->users
            ->select('users.id, users.name, users.email')
            ->where('users.role', 'customer')
            ->where('NOT EXISTS (SELECT 1 FROM memberships m WHERE m.user_id = users.id)', null, false)
            ->orderBy('users.name','asc')
            ->findAll();

        return view('admin/memberships/create', compact('users'));
    }

    /** Store new membership (auto code + token + QR image) */
    public function store()
    {
        $userId = (int)($this->request->getPost('user_id') ?? 0);
        $status = (int)($this->request->getPost('status') ?? 1);

        // Basic validation
        if ($userId <= 0) {
            return redirect()->back()->withInput()->with('error', 'User is required.');
        }

        $user = $this->users->find($userId);
        if (!$user) {
            return redirect()->back()->withInput()->with('error', 'User not found.');
        }
        if (($user['role'] ?? null) !== 'customer') {
            return redirect()->back()->withInput()->with('error', 'Only customers can have memberships.');
        }

        // Ensure the user has no membership yet
        $exists = $this->membership->where('user_id', $userId)->first();
        if ($exists) {
            return redirect()->back()->withInput()->with('error', 'This customer already has a membership.');
        }

        // Auto-generate a unique display code (no manual input)
        $displayCode = $this->uniqueDisplayCode('');

        // Generate unique secret token
        $token = $this->uniqueToken();

        // Optional: sequential card number like MC00000001
        $cardNo = $this->nextCardNo();

        try {
            $id = $this->membership->insert([
                'user_id'      => $userId,
                'card_no'      => $cardNo,
                'display_code' => $displayCode,
                'qr_token'     => $token,
                'status'       => $status,
            ], true);

            if (!$id) {
                throw new DatabaseException('Insert failed.');
            }

            // Build and save the QR PNG to public/storage/uploads/memberships/<user_id>.png
            $this->qr->generateForToken($token, $userId);

            return redirect()->to(site_url('admin/memberships/edit/'.$id))
                ->with('success', 'Membership created. Display code & QR generated.');
        } catch (\Throwable $e) {
            log_message('error', 'Membership store error: {msg}', ['msg' => $e->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Failed to create membership.');
        }
    }

    /** Edit page */
    public function edit(int $id)
    {
        $row  = $this->membership->withUser($id);
        if (!$row) {
            return redirect()->to(site_url('admin/memberships'))->with('error', 'Membership not found.');
        }

        $logs = []; // hydrate from your activity table if available
        return view('admin/memberships/edit', compact('row','logs'));
    }

    /**
     * Update status only (no manual display_code changes).
     * If you need to change the code, use regenerateCode().
     */
    public function update(int $id)
    {
        $row = $this->membership->find($id);
        if (!$row) {
            return redirect()->to(site_url('admin/memberships'))->with('error', 'Membership not found.');
        }

        $status = (int)($this->request->getPost('status') ?? $row['status']);

        try {
            $this->membership->update($id, ['status' => $status]);
            return redirect()->to(site_url('admin/memberships/edit/'.$id))->with('success', 'Status saved.');
        } catch (\Throwable $e) {
            log_message('error', 'Membership update error: {msg}', ['msg' => $e->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Failed to save.');
        }
    }

    /** Regenerate a NEW token and rebuild the QR image file. */
    public function regenerate(int $id)
    {
        $row = $this->membership->find($id);
        if (!$row) {
            return redirect()->to(site_url('admin/memberships'))->with('error', 'Membership not found.');
        }
        $newToken = $this->uniqueToken();

        try {
            $this->membership->update($id, ['qr_token' => $newToken]);
            $this->qr->generateForToken($newToken, (int)$row['user_id']);
            return redirect()->to(site_url('admin/memberships/edit/'.$id))->with('success', 'QR token regenerated and image updated.');
        } catch (\Throwable $e) {
            log_message('error', 'Membership regenerate error: {msg}', ['msg' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Failed to regenerate token.');
        }
    }

    /** Rebuild QR image WITHOUT changing token (e.g., file missing). */
    public function rebuild(int $id)
    {
        $row = $this->membership->find($id);
        if (!$row) {
            return redirect()->to(site_url('admin/memberships'))->with('error', 'Membership not found.');
        }
        try {
            $this->qr->generateForToken($row['qr_token'], (int)$row['user_id']);
            $this->membership->update($id, ['updated_at' => date('Y-m-d H:i:s')]);
            return redirect()->to(site_url('admin/memberships/edit/'.$id))->with('success', 'QR image rebuilt (token unchanged).');
        } catch (\Throwable $e) {
            log_message('error', 'Membership rebuild error: {msg}', ['msg' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Failed to rebuild image.');
        }
    }

    /** NEW: Regenerate display code automatically (no manual input). */
    public function regenerateCode(int $id)
    {
        $row = $this->membership->find($id);
        if (!$row) {
            return redirect()->to(site_url('admin/memberships'))->with('error', 'Membership not found.');
        }

        try {
            $newCode = $this->uniqueDisplayCode('');
            $this->membership->update($id, ['display_code' => $newCode]);
            return redirect()->to(site_url('admin/memberships/edit/'.$id))->with('success', 'Display code regenerated.');
        } catch (\Throwable $e) {
            log_message('error', 'Membership code regenerate error: {msg}', ['msg' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Failed to regenerate display code.');
        }
    }

    /** Bulk delete via POST ids[] */
    public function bulkDelete()
    {
        $ids = (array)$this->request->getPost('ids');
        if (!$ids) {
            return redirect()->back()->with('error','No memberships selected.');
        }
        try {
            foreach ($ids as $id) {
                $row = $this->membership->find((int)$id);
                if ($row) {
                    $this->membership->delete((int)$id);
                    $this->removeQrFile((int)$row['user_id']); // cleanup image
                }
            }
            return redirect()->back()->with('success', 'Selected memberships deleted.');
        } catch (\Throwable $e) {
            log_message('error', 'Membership bulk delete error: {msg}', ['msg'=>$e->getMessage()]);
            return redirect()->back()->with('error', 'Deletion failed.');
        }
    }

    /** Optional single delete via POST */
    public function delete(int $id)
    {
        $row = $this->membership->find($id);
        if (!$row) return redirect()->back()->with('error','Membership not found.');
        $this->membership->delete($id);
        $this->removeQrFile((int)$row['user_id']);
        return redirect()->to(site_url('admin/memberships'))->with('success', 'Membership deleted.');
    }

    /* ----------------- Helpers ----------------- */

    /** Create the next sequential card number like MC00000001 */
    private function nextCardNo(): string
    {
        $max = $this->membership
            ->selectMax('card_no', 'max_card')
            ->first()['max_card'] ?? null;

        $n = 0;
        if ($max && preg_match('~MC(\d+)~', $max, $m)) {
            $n = (int)$m[1];
        }
        $n++;
        return 'MC' . str_pad((string)$n, 8, '0', STR_PAD_LEFT);
    }

    /** Make a unique display code, 6–16 uppercase A-Z0-9. If input is empty, auto-generate. */
    private function uniqueDisplayCode(string $input, ?int $ignoreId = null): string
    {
        $code = $this->sanitizeCode($input);
        $tries = 0;

        while ($tries < 10) {
            if ($code === '') {
                // auto-generate 8-char base32-ish (no O0 I1 to avoid confusion)
                $code = $this->randomCode(8);
            }

            $builder = $this->membership->where('display_code', $code);
            if ($ignoreId) $builder->where('id !=', $ignoreId);
            $exists = $builder->first();

            if (!$exists) return $code;

            // collision → try again
            $code = '';
            $tries++;
        }
        throw new \RuntimeException('Unable to generate unique display code.');
    }

    private function sanitizeCode(string $code): string
    {
        $code = strtoupper(preg_replace('/[^A-Z0-9]/', '', $code ?? ''));
        $len  = strlen($code);
        if ($len < 6 || $len > 16) return '';
        return $code;
    }

    private function randomCode(int $len = 8): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no O0I1
        $out = '';
        for ($i=0; $i<$len; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet)-1)];
        }
        return $out;
    }

    /** Make a unique 64-hex token */
    private function uniqueToken(): string
    {
        for ($i=0; $i<10; $i++) {
            $token = bin2hex(random_bytes(32)); // 64 hex chars
            $exists = $this->membership->where('qr_token', $token)->first();
            if (!$exists) return $token;
        }
        throw new \RuntimeException('Unable to generate unique token.');
    }

    private function removeQrFile(int $userId): void
    {
        $file = rtrim(FCPATH, DIRECTORY_SEPARATOR).'/storage/uploads/memberships/'.$userId.'.png';
        if (is_file($file)) @unlink($file);
    }
}
