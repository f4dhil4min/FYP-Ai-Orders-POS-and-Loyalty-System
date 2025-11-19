<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class ProfileController extends BaseController
{
    protected $db;
    protected $users;

    public function __construct()
    {
        $this->db    = db_connect();
        $this->users = $this->db->table('users');
    }

    protected function currentUserId(): ?int
    {
        $id = session('customer_id') ?? session('user_id');
        return $id ? (int) $id : null;
    }

    protected function requireAuth()
    {
        if (!$this->currentUserId()) {
            return redirect()->to(site_url('app/login'))->with('error', 'Please sign in');
        }
        return null;
    }

    /** GET /app/profile */
    public function index()
    {
        if ($redir = $this->requireAuth()) return $redir;

        $uid  = $this->currentUserId();
        $user = $this->users->where('id', $uid)->get()->getRowArray();
        if (!$user) return redirect()->to(site_url('app/logout'));

        // Points (prefer user_points.balance; else sum of point_transactions)
        $points = 0;
        if ($this->db->tableExists('user_points')) {
            $row = $this->db->table('user_points')->select('balance')->where('user_id', $uid)->get()->getRowArray();
            $points = (int)($row['balance'] ?? 0);
        } elseif ($this->db->tableExists('point_transactions')) {
            $sum = $this->db->table('point_transactions')->selectSum('points', 'p')->where('user_id', $uid)->get()->getRowArray();
            $points = (int)($sum['p'] ?? 0);
        }

        // Wallet balance
        $walletBalance = 0.00;
        if ($this->db->tableExists('wallets')) {
            $w = $this->db->table('wallets')->select('balance')->where('user_id', $uid)->get()->getRowArray();
            $walletBalance = (float)($w['balance'] ?? 0.00);
        }

        // Membership (optional)
        $membership = null;
        if ($this->db->tableExists('memberships')) {
            $membership = $this->db->table('memberships')->where('user_id', $uid)->get()->getRowArray();
        }

        return view('customer/profile', [
            'user'          => $user,
            'points'        => $points,
            'walletBalance' => $walletBalance,
            'membership'    => $membership,
        ]);
    }

    /** POST /app/profile/save — update users.name & users.phone */
    public function save()
    {
        $uid    = $this->currentUserId();
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'fetch';
        if (!$uid) {
            if ($isAjax) return $this->response->setStatusCode(401)->setJSON(['ok'=>false,'msg'=>'Please sign in']);
            return redirect()->to(site_url('app/login'))->with('error','Please sign in');
        }

        // Normalize phone for validation
        $rawPhone  = (string)$this->request->getPost('phone');
        $normPhone = preg_replace('~[\s\-]+~', '', trim($rawPhone ?? ''));
        $this->request->setGlobal('post', array_merge($this->request->getPost(), ['phone' => $normPhone]));

        // Only DB-present fields (name, phone)
        $rules = [
            'name'  => 'required|min_length[2]|max_length[100]',
            'phone' => "permit_empty|min_length[6]|max_length[30]|is_unique[users.phone,id,{$uid}]",
        ];

        if (!$this->validate($rules)) {
            $msg = implode(' ', $this->validator->getErrors());
            if ($isAjax) {
                return $this->response->setStatusCode(422)->setJSON([
                    'ok'=>false,
                    'msg'=>$msg,
                    'csrf' => ['token'=> csrf_token(), 'hash'=> csrf_hash()],
                ]);
            }
            return redirect()->back()->with('error',$msg)->withInput();
        }

        $data = [
            'name'       => trim((string)$this->request->getPost('name')),
            'phone'      => $normPhone !== '' ? $normPhone : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        $this->users->where('id', $uid)->update($data);

        if ($isAjax) {
            return $this->response->setJSON([
                'ok'   => true,
                'msg'  => 'Profile updated',
                'data' => $data,
                'csrf' => ['token'=> csrf_token(), 'hash'=> csrf_hash()],
            ]);
        }
        return redirect()->back()->with('success','Profile updated');
    }

    /** POST /app/profile/avatar — save to public/storage/uploads/profiles & update users.profile_image */
    public function avatar()
    {
        if ($redir = $this->requireAuth()) return $redir;
        $uid = $this->currentUserId();

        $file = $this->request->getFile('avatar');
        if (!$file || !$file->isValid()) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)
                ->setJSON(['ok'=>false,'msg'=>'No file']);
        }

        $rules = [
            'avatar' => [
                'rules'  => 'uploaded[avatar]|is_image[avatar]|max_size[avatar,2048]|ext_in[avatar,png,jpg,jpeg,webp]',
                'errors' => [
                    'max_size' => 'Max 2MB',
                    'ext_in'   => 'PNG/JPG/JPEG/WEBP only'
                ]
            ]
        ];
        if (!$this->validate($rules)) {
            return $this->response->setStatusCode(400)
                ->setJSON(['ok'=>false,'msg'=> implode(' ', $this->validator->getErrors())]);
        }

        $destAbs = rtrim(FCPATH, '/').'/storage/uploads/profiles';
        if (!is_dir($destAbs)) @mkdir($destAbs, 0775, true);

        $ext     = $file->getExtension() ?: 'jpg';
        $newName = 'u'.$uid.'_'.time().'.'.$ext;
        $file->move($destAbs, $newName, true);

        $relPath = 'storage/uploads/profiles/'.$newName;

        $this->users->where('id', $uid)->update([
            'profile_image' => $relPath,
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON([
            'ok'   => true,
            'url'  => base_url($relPath),
            // IMPORTANT: send fresh CSRF because CI may rotate it
            'csrf' => ['token'=> csrf_token(), 'hash'=> csrf_hash()],
        ]);


        // app/Controllers/Customer/ProfileController.php (append inside the class)
    }
    /** Determine which column holds the password hash */
    protected function detectPasswordField(array $row): ?string
    {
        // Prefer common names
        foreach (['password_hash','password','pass_hash'] as $f) {
            if (array_key_exists($f, $row)) return $f;
        }
        return null;
    }

    /** POST /app/profile/password — change password with current-password check */
    public function password()
    {
        $uid    = $this->currentUserId();
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'fetch';

        if (!$uid) {
            if ($isAjax) return $this->response->setStatusCode(401)->setJSON(['ok'=>false,'msg'=>'Please sign in']);
            return redirect()->to(site_url('app/login'))->with('error','Please sign in');
        }

        // Basic validation
        $rules = [
            'current_password'      => 'required',
            'new_password'          => 'required|min_length[6]|max_length[72]',
            'new_password_confirm'  => 'required|matches[new_password]',
        ];
        if (!$this->validate($rules)) {
            $msg = implode(' ', $this->validator->getErrors());
            if ($isAjax) {
                return $this->response->setStatusCode(422)->setJSON([
                    'ok'=>false,
                    'msg'=>$msg,
                    'csrf' => ['token'=> csrf_token(), 'hash'=> csrf_hash()],
                ]);
            }
            return redirect()->back()->with('error',$msg)->withInput();
        }

        $row = $this->users->where('id', $uid)->get()->getRowArray();
        if (!$row) {
            $msg = 'Account not found.';
            if ($isAjax) return $this->response->setStatusCode(404)->setJSON(['ok'=>false,'msg'=>$msg]);
            return redirect()->back()->with('error',$msg);
        }

        $hashField = $this->detectPasswordField($row);
        if (!$hashField) {
            $msg = 'Password change is not supported for this account.';
            if ($isAjax) return $this->response->setStatusCode(400)->setJSON(['ok'=>false,'msg'=>$msg]);
            return redirect()->back()->with('error',$msg);
        }

        $cur = (string)$this->request->getPost('current_password');
        $ok  = password_verify($cur, (string)$row[$hashField]);

        // If your older DB stored plain text by mistake, allow direct compare as a fallback
        if (!$ok && hash_equals((string)$row[$hashField], $cur)) {
            $ok = true;
        }

        if (!$ok) {
            $msg = 'Current password is incorrect.';
            if ($isAjax) {
                return $this->response->setStatusCode(403)->setJSON([
                    'ok'=>false,
                    'msg'=>$msg,
                    'csrf' => ['token'=> csrf_token(), 'hash'=> csrf_hash()],
                ]);
            }
            return redirect()->back()->with('error',$msg);
        }

        $new = (string)$this->request->getPost('new_password');
        $newHash = password_hash($new, PASSWORD_DEFAULT);

        $this->users->where('id', $uid)->update([
            $hashField   => $newHash,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        if ($isAjax) {
            return $this->response->setJSON([
                'ok'   => true,
                'msg'  => 'Password updated.',
                'csrf' => ['token'=> csrf_token(), 'hash'=> csrf_hash()],
            ]);
        }
        return redirect()->back()->with('success','Password updated.');
    }
}



