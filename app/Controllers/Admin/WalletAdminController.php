<?php
namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\WalletModel;
use App\Models\WalletTransactionModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

class WalletAdminController extends BaseController
{
    public function balances()
    {
        $rows = model(WalletModel::class)
            ->select('wallets.*, users.name, users.email')
            ->join('users','users.id=wallets.user_id','left')
            ->orderBy('wallets.balance','DESC')->findAll();

        return view('admin/wallet/balances', [
            'title' => 'Wallet Balances',
            'rows'  => $rows
        ]);
    }

    public function transactions()
    {
        $rows = model(WalletTransactionModel::class)
            ->select('wallet_transactions.*, users.name, users.email')
            ->join('users','users.id=wallet_transactions.user_id','left')
            ->orderBy('wallet_transactions.id','DESC')->findAll();

        return view('admin/wallet/transactions', [
            'title' => 'Wallet Transactions',
            'rows'  => $rows
        ]);
    }

    /** Adjust form with optional prefill from ?user_id= */
    public function adjustForm()
    {
        $db     = \Config\Database::connect();
        $userId = (int) $this->request->getGet('user_id');
        $prefill = null;

        if ($userId > 0) {
            $prefill = $db->table('users u')
                ->select('u.id, u.name, u.email')
                ->where('u.id', $userId)
                ->get()->getFirstRow('array');
        }

        return view('admin/wallet/adjust', [
            'user_prefill' => $prefill
        ]);
    }

    /** AJAX: lightweight user search by name/email (with wallet balance) */
        public function userLookup()
    {
        $q = trim((string) $this->request->getGet('q'));
        if ($q === '' || mb_strlen($q) < 2) {
            return $this->response->setJSON([]);
        }

        $db = \Config\Database::connect();
        $builder = $db->table('users u')
            ->select('u.id, u.name, u.email, u.phone, u.role, w.balance')
            ->join('wallets w', 'w.user_id = u.id', 'left');

        // If it looks like an email, prioritize exact email first.
        $isEmailish = strpos($q, '@') !== false;

        if ($isEmailish) {
            // exact email match first, then fallback to like searches
            $builder
                ->groupStart()
                    ->where('u.email', $q)
                    ->orGroupStart()
                        ->like('u.email', $q)
                        ->orLike('u.name', $q)
                    ->groupEnd()
                ->groupEnd()
                ->orderBy("CASE WHEN u.email = " . $db->escape($q) . " THEN 0 ELSE 1 END", '', false)
                ->orderBy('u.id', 'DESC')
                ->limit(20);
        } else {
            // name/email LIKE
            $builder
                ->groupStart()
                    ->like('u.name', $q)
                    ->orLike('u.email', $q)
                ->groupEnd()
                ->orderBy('u.id', 'DESC')
                ->limit(20);
        }

        $rows = $builder->get()->getResultArray();

        $out = array_map(static function(array $r){
            $name  = trim((string)($r['name'] ?? ''));
            $email = (string)($r['email'] ?? '');
            $label = ($name !== '' ? $name : 'User #'.$r['id']) . ($email ? ' <'.$email.'>' : '');
            return [
                'id'      => (int)($r['id'] ?? 0),
                'label'   => $label,               // e.g. John Tan <john@x.com>
                'email'   => $email,
                'name'    => $name,
                'phone'   => (string)($r['phone'] ?? ''),
                'role'    => (string)($r['role'] ?? ''),
                'balance' => (float)($r['balance'] ?? 0),
            ];
        }, $rows);

        return $this->response->setJSON($out);
    }


    /** Simple manual adjust (credit/debit) */
    public function adjustStore()
    {
        $rules = [
            // user_id is still required; UI will set it when you choose a suggestion.
            'user_id' => 'required|is_natural_no_zero',
            'amount'  => 'required|decimal',
            'action'  => 'required|in_list[credit,debit]',
            'note'    => 'permit_empty|max_length[255]',
            // We also accept user_search (email) as a fallback (see below).
            'user_search' => 'permit_empty|max_length[190]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error',$this->validator->listErrors());
        }

        $db     = \Config\Database::connect();
        $userId = (int)$this->request->getPost('user_id');
        $amount = (float)$this->request->getPost('amount');
        $action = $this->request->getPost('action'); // credit|debit
        $note   = $this->request->getPost('note') ?: null;

        // Fallback: if user_id not set (e.g. JS blocked), try exact email from user_search
        if ($userId <= 0) {
            $q = trim((string)$this->request->getPost('user_search'));
            if ($q !== '') {
                $u = $db->table('users')->select('id')
                    ->groupStart()
                        ->where('email', $q)
                        ->orWhere('id', (int)$q) // allow numeric paste
                    ->groupEnd()
                    ->get()->getFirstRow('array');
                if ($u) {
                    $userId = (int)$u['id'];
                }
            }
        }

        if ($userId <= 0) {
            return redirect()->back()->withInput()->with('error','Please select a valid user.');
        }

        $db->transStart();

        // lock wallet row
        $row = $db->query('SELECT * FROM wallets WHERE user_id=? FOR UPDATE', [$userId])->getRowArray();
        if (!$row) {
            $db->table('wallets')->insert([
                'user_id'    => $userId,
                'balance'    => 0.00,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $row = ['balance' => 0.00];
        }

        $signed = ($action === 'credit') ? $amount : -$amount;
        $newBal = (float)$row['balance'] + $signed;
        if ($newBal < -0.00001) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error','Insufficient balance to debit.');
        }

        $db->table('wallets')
            ->where('user_id',$userId)
            ->set('balance', $newBal)
            ->set('updated_at', date('Y-m-d H:i:s'))
            ->update();

        $tx = [
            'user_id'        => $userId,
            'type'           => 'adjust',
            'amount'         => abs($amount),
            'status'         => 'success',
            'reference_type' => 'admin',
            'reference_id'   => null,
            'meta'           => json_encode(['note'=>$note,'action'=>$action]),
            'created_at'     => date('Y-m-d H:i:s')
        ];
        $db->table('wallet_transactions')->insert($tx);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error','Adjustment failed.');
        }
        return redirect()->to(site_url('admin/wallet/balances'))->with('success','Wallet adjusted.');
    }
}
