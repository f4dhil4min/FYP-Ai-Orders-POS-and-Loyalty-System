<?php
// app/Controllers/Customer/WalletTopupController.php
declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Libraries\Toyyibpay;
use App\Models\WalletModel;
use App\Models\WalletTopupModel;
use Config\Database;

class WalletTopupController extends BaseController
{
    private const CAPACITY_RM = 2000.00; // RM 2,000 cap

    /** GET /app/topup */
    public function new()
    {
        helper(['url','form']);

        $uid = (int) (session('user_id') ?? 0);
        if ($uid <= 0) {
            return redirect()->to(site_url('app/login'));
        }

        $wallet      = (new WalletModel())->getOrCreateByUser($uid);
        $balanceRm   = (float) ($wallet['balance'] ?? 0);
        $remainingRm = max(0, self::CAPACITY_RM - $balanceRm);

        return view('customer/topup_form', [
            'balance'      => $balanceRm,
            'min'          => (float) env('Wallet.minTopup', 5),   // consistent with POST
            'max'          => (float) env('Wallet.maxTopup', 500),
            'quick'        => [10,20,30,50,100,150],
            'remaining_rm' => $remainingRm,
        ]);
    }

    /** POST /app/topup/create */
    public function create()
    {
        helper(['url']);

        $uid = (int) (session('user_id') ?? 0);
        if ($uid <= 0) {
            return redirect()->to(site_url('app/login'));
        }

        // amount (RM)
        $amountStr = (string) ($this->request->getPost('amount') ?? '');
        $amountStr = preg_replace('~[^0-9.]~', '', $amountStr);
        $amount    = (float) $amountStr;

        $min = (float) env('Wallet.minTopup', 5);
        $max = (float) env('Wallet.maxTopup', 500);

        if ($amount < $min || $amount > $max) {
            return redirect()->back()->with('error', 'Please enter between RM ' . number_format($min, 2) . ' and RM ' . number_format($max, 2) . '.');
        }

        // capacity guard
        $wallet      = (new WalletModel())->getOrCreateByUser($uid);
        $balanceRm   = (float) ($wallet['balance'] ?? 0);
        $remainingRm = max(0, self::CAPACITY_RM - $balanceRm);
        if ($amount > $remainingRm) {
            return redirect()->back()->with('error', 'Amount exceeds remaining wallet capacity.');
        }

        // create pending topup
        $ref  = sprintf('TPU%u%u', $uid, time());
        $ua   = $this->request->getHeaderLine('User-Agent');
        $ip   = (string) $this->request->getIPAddress();
        $now  = date('Y-m-d H:i:s');

        $topups = new WalletTopupModel();
        $tid    = $topups->insert([
            'user_id'         => $uid,
            'amount'          => number_format($amount, 2, '.', ''),
            'status'          => 'pending',
            'gateway'         => 'toyyibpay',
            'gateway_ref'     => $ref,
            'idempotency_key' => $ref,
            'meta'            => json_encode(['ua' => $ua, 'ip' => $ip, 'created' => $now], JSON_UNESCAPED_SLASHES),
            'created_at'      => $now,
            'updated_at'      => $now,
        ], true);

        if (! $tid) {
            $mdlErr = (array) $topups->errors();
            $dbErr  = (array) Database::connect()->error();
            log_message('error', 'WalletTopup insert failed: model={m} db={d}', [
                'm' => json_encode($mdlErr),
                'd' => json_encode($dbErr),
            ]);
            return redirect()->back()->with('error', 'Unable to start top-up. Please try again.');
        }

        // Config check (throws if not configured)
        try {
            $tp = new Toyyibpay();
        } catch (\Throwable $e) {
            $topups->update((int) $tid, [
                'status'     => 'failed',
                'meta'       => json_encode(['error' => 'createBill_failed', 'msg' => 'ToyyibPay not configured'], JSON_UNESCAPED_SLASHES),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            return redirect()->back()->with('error', 'Payment is not configured. Please contact support.');
        }

        // Build URLs (site_url already uses https://v1.aiorders.my/)
        $returnUrl   = site_url('app/topup/return');
        $callbackUrl = site_url('payment/toyyibpay/callback');

        // Create bill (amount in cents)
        try {
            $bill = $tp->createBill([
                'name'         => 'Wallet Top-up',
                'desc'         => 'Wallet top-up for UID ' . $uid,
                'amount_cents' => (int) round($amount * 100),
                'return_url'   => $returnUrl,
                'callback_url' => $callbackUrl,
                'ref'          => $ref,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'ToyyibPay createBill failed: {err}', ['err' => $e->getMessage()]);
            $topups->update((int) $tid, [
                'status'     => 'failed',
                'meta'       => json_encode(['error' => 'createBill_failed', 'msg' => $e->getMessage()], JSON_UNESCAPED_SLASHES),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            return redirect()->back()->with('error', 'Payment initialization failed. Please try again.');
        }

        // Save bill code and redirect to gateway using returned URL
        $billCode   = (string) ($bill['billCode'] ?? '');
        $paymentUrl = (string) ($bill['url'] ?? '');

        $topups->update((int) $tid, [
            'bill_code'  => $billCode,
            // 'payment_url' => $paymentUrl, // uncomment if column exists
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to($paymentUrl);
    }

    /** GET /app/topup/return */
    public function return()
    {
        helper('url');

        // Display-only (never credit here)
        $statusQ = (string) $this->request->getGet('status_id'); // '1' success
        $bill    = (string) $this->request->getGet('billcode');
        $ref     = (string) $this->request->getGet('order_id');

        $m   = new WalletTopupModel();
        $row = $bill ? $m->where('bill_code', $bill)->first() : null;
        if (! $row && $ref !== '') {
            $row = $m->where('gateway_ref', $ref)->first();
        }

        $topup = $row ?: [
            'id'          => 0,
            'amount'      => 0,
            'status'      => ($statusQ === '1' ? 'success' : ($statusQ === '' ? 'pending' : 'failed')),
            'gateway'     => 'ToyyibPay',
            'bill_code'   => $bill ?: null,
            'gateway_ref' => $ref ?: null,
        ];

        return view('customer/topup_result', ['topup' => $topup]);
    }

    /** GET /app/topup/status?id=123 (AJAX) */
    public function status()
    {
        $uid = (int) (session('user_id') ?? 0);
        if ($uid <= 0) {
            return $this->response->setJSON(['ok' => false, 'error' => 'auth'])->setStatusCode(401);
        }

        $id = (int) ($this->request->getGet('id') ?? 0);
        if ($id <= 0) {
            return $this->response->setJSON(['ok' => false, 'error' => 'bad_request'])->setStatusCode(400);
        }

        $m   = new WalletTopupModel();
        $row = $m->where('id', $id)->where('user_id', $uid)->first();
        if (! $row) {
            return $this->response->setJSON(['ok' => false, 'error' => 'not_found'])->setStatusCode(404);
        }

        return $this->response->setJSON([
            'ok'      => true,
            'status'  => strtolower((string) $row['status']),
            'updated' => (string) ($row['updated_at'] ?? ''),
            'amount'  => (float) $row['amount'],
            'bill'    => (string) ($row['bill_code'] ?? ''),
        ]);
    }
}
