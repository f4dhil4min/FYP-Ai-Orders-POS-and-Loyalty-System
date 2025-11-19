<?php
// app/Controllers/Customer/WalletController.php
declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\CURLRequest;
use CodeIgniter\Database\Exceptions\DatabaseException;

class WalletController extends BaseController
{
    protected $db;
    protected $req;

    public function __construct()
    {
        $this->db  = db_connect();
        $this->req = service('curlrequest', [
            'timeout' => 15,
            'http_errors' => false,
        ]);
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

    /** GET /app/wallet — overview + recent transactions */
    public function index()
    {
        if ($redir = $this->requireAuth()) return $redir;
        $uid = $this->currentUserId();

        // Ensure wallet row exists
        $w = $this->db->table('wallets')->where('user_id', $uid)->get()->getRowArray();
        if (!$w) {
            $this->db->table('wallets')->insert([
                'user_id' => $uid,
                'balance' => 0.00,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $w = ['balance' => 0.00];
        }
        $balance = (float) ($w['balance'] ?? 0.00);

        $tx = $this->db->table('wallet_transactions')
            ->where('user_id', $uid)
            ->orderBy('id','DESC')
            ->limit(20)
            ->get()->getResultArray();

        $topups = $this->db->table('wallet_topups')
            ->where('user_id', $uid)
            ->orderBy('id','DESC')
            ->limit(10)
            ->get()->getResultArray();

        return view('customer/wallet', [
            'balance' => $balance,
            'tx'      => $tx,
            'topups'  => $topups,
        ]);
    }

    /** GET /app/topup — form */
    public function topup()
    {
        if ($redir = $this->requireAuth()) return $redir;

        $uid = $this->currentUserId();
        $w = $this->db->table('wallets')->where('user_id', $uid)->get()->getRowArray();
        $balance = (float)($w['balance'] ?? 0.00);

        return view('customer/topup', [
            'balance' => $balance,
            'min' => (float)(env('Wallet.minTopup', 5)),
            'max' => (float)(env('Wallet.maxTopup', 500)),
            'gateway' => 'toyyibpay',
        ]);
    }

    /** POST /app/topup/create — create bill or simulate (dev) */
    public function create()
    {
        if ($redir = $this->requireAuth()) return $redir;

        $uid  = $this->currentUserId();
        $isAjax = $this->request->isAJAX();
        $amount = (float) $this->request->getPost('amount');
        $gateway = (string) ($this->request->getPost('gateway') ?? 'toyyibpay');

        $min = (float)(env('Wallet.minTopup', 5));
        $max = (float)(env('Wallet.maxTopup', 500));
        if ($amount < $min || $amount > $max) {
            $msg = "Amount must be between RM {$min} and RM {$max}.";
            return redirect()->back()->with('error', $msg)->withInput();
        }

        // Create topup row (pending) with idempotency key
        $idemp = 'TPU'.date('y').mt_rand(100000000,999999999);
        $meta  = [
            'ua' => (string)($this->request->getUserAgent() ?? ''),
            'ip' => (string)($this->request->getIPAddress() ?? ''),
            'created' => date('Y-m-d H:i:s'),
        ];

        $this->db->table('wallet_topups')->insert([
            'user_id'        => $uid,
            'amount'         => number_format($amount, 2, '.', ''),
            'status'         => 'pending',
            'gateway'        => $gateway,
            'idempotency_key'=> $idemp,
            'meta'           => json_encode($meta),
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        $topupId = (int) $this->db->insertID();

        // If gateway disabled or dev simulate => credit immediately
        $simulate = (bool) env('ToyyibPay.dev', false) && (bool) env('ToyyibPay.simulateSuccess', true);
        if ($gateway !== 'toyyibpay' || $simulate) {
            $this->creditWallet($uid, $amount, $topupId, 'simulate');
            $this->db->table('wallet_topups')->where('id',$topupId)->update([
                'status' => 'success',
                'paid_at'=> date('Y-m-d H:i:s'),
                'updated_at'=> date('Y-m-d H:i:s'),
            ]);
            return redirect()->to(site_url('app/topup/result?id='.$topupId));
        }

        // ToyyibPay create bill
        [$ok, $billCode, $billId, $err, $raw] = $this->toyyibCreateBill($uid, $amount, $idemp);
        if (!$ok || !$billCode) {
            // Save error into meta
            $this->db->table('wallet_topups')->where('id', $topupId)->update([
                'status'     => 'failed',
                'gateway_ref'=> $raw ? substr($raw,0,2000) : null,
                'meta'       => json_encode(array_merge($meta, ['error'=>'createBill_failed','msg'=>$err])),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            return redirect()->to(site_url('app/topup/result?id='.$topupId))->with('error','Could not create payment. Please try again.');
        }

        // Persist gateway refs
        $this->db->table('wallet_topups')->where('id', $topupId)->update([
            'gateway_ref' => $billCode,
            'bill_code'   => $billCode,
            'bill_id'     => $billId,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        // Redirect to ToyyibPay payment page
        $base = $this->toyyibBaseUrl(false); // public site
        $payUrl = rtrim($base,'/').'/'.$billCode;
        return redirect()->to($payUrl);
    }

    /** GET /app/topup/result?id=... or ?ref=BillCode — human page */
    public function result()
    {
        if ($redir = $this->requireAuth()) return $redir;
        $uid = $this->currentUserId();

        $id   = (int) ($this->request->getGet('id') ?? 0);
        $ref  = (string) ($this->request->getGet('ref') ?? '');

        $row = null;
        if ($id > 0) {
            $row = $this->db->table('wallet_topups')->where('id',$id)->get()->getRowArray();
        } elseif ($ref !== '') {
            $row = $this->db->table('wallet_topups')->where('bill_code',$ref)->get()->getRowArray();
        }

        if (!$row || (int)$row['user_id'] !== $uid) {
            return redirect()->to(site_url('app/wallet'))->with('error','Top-up not found.');
        }

        // If still pending and we have bill_code, try verify quickly
        if ($row['status'] === 'pending' && !empty($row['bill_code'])) {
            $verified = $this->toyyibVerify($row);
            if ($verified['changed']) {
                $row = $this->db->table('wallet_topups')->where('id',$row['id'])->get()->getRowArray();
            }
        }

        return view('customer/topup_result', ['topup' => $row]);
    }

    /** POST /app/topup/callback — ToyyibPay server callback */
    public function callback()
    {
        // ToyyibPay typically posts status & billcode and other fields
        $payload = $this->request->getPost() ?: [];
        $billCode = (string)($payload['billcode'] ?? $payload['BillCode'] ?? '');
        $statusId = (string)($payload['status_id'] ?? $payload['status'] ?? '');

        if ($billCode === '') {
            return $this->response->setStatusCode(400)->setBody('no-billcode');
        }

        $row = $this->db->table('wallet_topups')->where('bill_code', $billCode)->get()->getRowArray();
        if (!$row) return $this->response->setStatusCode(404)->setBody('not-found');

        // Merge payload into meta (last update)
        $meta = json_decode((string)$row['meta'] ?: '{}', true) ?: [];
        $meta['callback_at'] = date('Y-m-d H:i:s');
        $meta['callback'] = array_slice($payload, 0, 50);

        // Interpret status: treat "1" as success
        if (in_array((string)$statusId, ['1','paid','success'], true)) {
            $this->creditWallet((int)$row['user_id'], (float)$row['amount'], (int)$row['id'], 'callback');
            $this->db->table('wallet_topups')->where('id', $row['id'])->update([
                'status'     => 'success',
                'paid_at'    => date('Y-m-d H:i:s'),
                'meta'       => json_encode($meta),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            return $this->response->setStatusCode(200)->setBody('ok');
        }

        // Mark failed/void
        $this->db->table('wallet_topups')->where('id', $row['id'])->update([
            'status'     => 'failed',
            'meta'       => json_encode(array_merge($meta, ['status_id'=>$statusId ?: 'unknown'])),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->response->setStatusCode(200)->setBody('fail');
    }

    /* ---------- Helpers ---------- */

    /** Credit wallet idempotently for a topup */
    protected function creditWallet(int $userId, float $amount, int $topupId, string $via = 'gateway'): void
    {
        $txExists = $this->db->table('wallet_transactions')
            ->where('reference_type', 'wallet_topup')
            ->where('reference_id', $topupId)
            ->countAllResults();

        if ($txExists > 0) return; // already credited

        $this->db->transBegin();
        try {
            // Upsert wallet
            $w = $this->db->table('wallets')->where('user_id', $userId)->get()->getRowArray();
            if ($w) {
                $this->db->table('wallets')->where('user_id', $userId)
                    ->set('balance', "balance + ".number_format($amount,2,'.',''), false)
                    ->set('updated_at', date('Y-m-d H:i:s'))
                    ->update();
            } else {
                $this->db->table('wallets')->insert([
                    'user_id' => $userId,
                    'balance' => number_format($amount,2,'.',''),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }

            // Transaction row
            $this->db->table('wallet_transactions')->insert([
                'user_id'       => $userId,
                'type'          => 'topup',
                'amount'        => number_format($amount,2,'.',''),
                'status'        => 'success',
                'reference_type'=> 'wallet_topup',
                'reference_id'  => $topupId,
                'gateway'       => 'toyyibpay',
                'meta'          => json_encode(['via'=>$via]),
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            // Let the caller handle; callback/result verification can retry
        }
    }

    protected function toyyibBaseUrl(bool $api = true): string
    {
        $dev = (bool) env('ToyyibPay.dev', false);
        if ($api) {
            return $dev
                ? 'https://dev.toyyibpay.com/index.php/api'
                : 'https://toyyibpay.com/index.php/api';
        }
        return $dev ? 'https://dev.toyyibpay.com' : 'https://toyyibpay.com';
    }

    /** Create ToyyibPay bill; returns [ok, billCode, billId, err, raw] */
    protected function toyyibCreateBill(int $uid, float $amount, string $idemp): array
    {
        $secret  = (string) env('ToyyibPay.secret', '');
        $catCode = (string) env('ToyyibPay.categoryCode', '');
        if ($secret === '' || $catCode === '') {
            return [false, null, null, 'ToyyibPay not configured', null];
        }

        $user = $this->db->table('users')->select('name,email,phone')->where('id',$uid)->get()->getRowArray() ?: [];
        $email = (string)($user['email'] ?? '');
        $phone = (string)($user['phone'] ?? '');

        $payload = [
            'userSecretKey'            => $secret,
            'categoryCode'             => $catCode,
            'billName'                 => 'AiOrders Wallet Top-Up',
            'billDescription'          => 'Wallet RM '.number_format($amount,2),
            'billAmount'               => (int) round($amount * 100), // sen
            'billReturnUrl'            => site_url('app/topup/result'),
            'billCallbackUrl'          => site_url('app/topup/callback'),
            'billExternalReferenceNo'  => $idemp,
            'billTo'                   => (string)($user['name'] ?? 'Customer'),
            'billEmail'                => $email,
            'billPhone'                => $phone,
            'billPayorInfo'            => 1,
        ];

        $url = rtrim($this->toyyibBaseUrl(true), '/').'/createBill';
        try {
            /** @var CURLRequest $req */
            $res = $this->req->post($url, ['form_params' => $payload]);
            $status = $res->getStatusCode();
            $body   = (string) $res->getBody();

            if ($status !== 200 || $body === '') {
                return [false, null, null, "HTTP $status", $body];
            }

            $json = json_decode($body, true);
            // ToyyibPay returns array of {BillCode, BillpaymentLink, BillpaymentStatus, BillCode, billID}
            $first = is_array($json) && isset($json[0]) ? $json[0] : (is_array($json) ? $json : []);
            $code  = $first['BillCode'] ?? $first['billcode'] ?? null;
            $billId= $first['BillID'] ?? $first['billID'] ?? null;

            if (!$code) {
                return [false, null, null, 'Invalid response', $body];
            }
            return [true, (string)$code, (string)$billId, null, $body];

        } catch (\Throwable $e) {
            return [false, null, null, $e->getMessage(), null];
        }
    }

    /**
     * Light verification when user lands on result while still "pending".
     * Tries to hit ToyyibPay getBillTransactions; if paid, credits wallet.
     */
    protected function toyyibVerify(array $topup): array
    {
        $changed = false;
        $secret = (string) env('ToyyibPay.secret', '');
        if ($secret === '' || empty($topup['bill_code'])) return ['changed'=>false];

        $url = rtrim($this->toyyibBaseUrl(true), '/').'/getBillTransactions';
        try {
            $res = $this->req->post($url, ['form_params' => [
                'userSecretKey' => $secret,
                'billCode'      => $topup['bill_code'],
            ]]);
            if ($res->getStatusCode() !== 200) return ['changed'=>false];

            $json = json_decode((string)$res->getBody(), true);
            // Expect list; if any success/paid record exists -> success
            $paid = false;
            if (is_array($json)) {
                foreach ($json as $row) {
                    $st = (string)($row['status'] ?? $row['status_id'] ?? '');
                    if (in_array($st, ['1','paid','success'], true)) { $paid = true; break; }
                }
            }
            if ($paid) {
                $this->creditWallet((int)$topup['user_id'], (float)$topup['amount'], (int)$topup['id'], 'verify');
                $this->db->table('wallet_topups')->where('id',$topup['id'])->update([
                    'status'     => 'success',
                    'paid_at'    => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
                $changed = true;
            }
        } catch (\Throwable $e) {
            // ignore, user can refresh / callback may arrive later
        }
        return ['changed'=>$changed];
    }
}
