<?php
// app/Controllers/Payment/ToyyibpayController.php
declare(strict_types=1);

namespace App\Controllers\Payment;

use App\Controllers\BaseController;
use App\Libraries\Toyyibpay;
use App\Models\WalletModel;
use App\Models\WalletTopupModel;
use App\Models\WalletTransactionModel;
use Config\Database;

class ToyyibpayController extends BaseController
{
    /**
     * ToyyibPay POSTs here. We:
     *  1) find the topup by billcode/gateway_ref
     *  2) call getBillTransactions() to verify success + amount
     *  3) atomically credit wallet & mark records as success (idempotent)
     */
    public function callback()
    {
        // Accept both form-encoded & JSON
        $post = $this->request->getPost() ?: (json_decode($this->request->getBody(), true) ?? []);
        $billCode = (string) ($post['billcode'] ?? $post['billCode'] ?? '');
        $ref      = (string) ($post['order_id'] ?? $post['orderId'] ?? '');

        // Locate the topup
        $topups = new WalletTopupModel();
        $row = null;
        if ($billCode !== '') $row = $topups->where('bill_code', $billCode)->first();
        if (!$row && $ref !== '') $row = $topups->where('gateway_ref', $ref)->first();

        if (!$row) {
            log_message('error', 'ToyyibPay callback: topup not found bill={b} ref={r}', ['b'=>$billCode,'r'=>$ref]);
            return $this->response->setStatusCode(200)->setBody('OK'); // avoid retries storm
        }

        // If already processed, exit idempotently
        if (in_array(strtolower((string)$row['status']), ['success','failed','void'], true)) {
            return $this->response->setStatusCode(200)->setBody('OK');
        }

        // Verify with gateway
        try {
            $tp  = new Toyyibpay();
            $txs = $tp->getBillTransactions($row['bill_code'] ?? $billCode);
        } catch (\Throwable $e) {
            log_message('error','ToyyibPay verify failed: {err}', ['err'=>$e->getMessage()]);
            return $this->response->setStatusCode(200)->setBody('OK');
        }

        // Find a success transaction (status 1)
        $successTx = null;
        foreach ($txs as $t) {
            $st = (string)($t['billpaymentStatus'] ?? $t['status_id'] ?? '');
            if ($st === '1') { $successTx = $t; break; }
        }

        if (!$successTx) {
            // Keep pending; optionally mark failed if explicit failure code present
            $topups->update((int)$row['id'], [
                'updated_at' => date('Y-m-d H:i:s'),
                'meta'       => json_encode($this->mergeMeta($row['meta'] ?? null, ['verify'=>'no-success']), JSON_UNESCAPED_SLASHES),
            ]);
            return $this->response->setStatusCode(200)->setBody('OK');
        }

        // Amount check: Toyyib may return cents or RM depending on API;
        // normalize both sides to 2dp RM for safer compare.
        $paidCents = $successTx['billpaymentAmount'] ?? $successTx['amount'] ?? null;
        $paidRm    = null;
        if ($paidCents !== null && is_numeric($paidCents)) {
            // if it's cents (integer >= 100), convert
            $paidRm = ((float)$paidCents >= 100 && (int)$paidCents == $paidCents)
                ? ((float)$paidCents / 100.0)
                : (float)$paidCents;
        }
        $expectedRm = (float)$row['amount'];
        if ($paidRm !== null) {
            // allow tiny rounding drift
            if (abs(round($paidRm,2) - round($expectedRm,2)) > 0.01) {
                // mismatch => do not credit
                $topups->update((int)$row['id'], [
                    'status'     => 'failed',
                    'updated_at' => date('Y-m-d H:i:s'),
                    'meta'       => json_encode($this->mergeMeta($row['meta'] ?? null, ['verify'=>'amount_mismatch','paidRm'=>$paidRm]), JSON_UNESCAPED_SLASHES),
                ]);
                return $this->response->setStatusCode(200)->setBody('OK');
            }
        }

        // Credit wallet atomically (idempotent)
        $db = Database::connect();
        $db->transBegin();

        // idempotency guard in wallet_transactions
        $idem = 'WALLET_TOPUP:' . (int)$row['id'];
        $wt   = new WalletTransactionModel();
        $exists = $wt->where('idempotency_key', $idem)->first();
        if (!$exists) {
            // Credit balance
            $db->table('wallets')->set('balance', 'balance + ' . $db->escape((float)$row['amount']), false)
                ->where('user_id', (int)$row['user_id'])->update();

            // Ledger
            $wt->insert([
                'user_id'        => (int)$row['user_id'],
                'type'           => 'topup',
                'amount'         => number_format((float)$row['amount'], 2, '.', ''),
                'status'         => 'success',
                'reference_type' => 'wallet_topup',
                'reference_id'   => (int)$row['id'],
                'idempotency_key'=> $idem,
                'gateway'        => 'toyyibpay',
                'gateway_ref'    => (string)$row['gateway_ref'],
                'meta'           => json_encode(['billCode'=>$row['bill_code'] ?? $billCode,'tx'=>$successTx], JSON_UNESCAPED_SLASHES),
                'created_at'     => date('Y-m-d H:i:s'),
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);
        }

        // Update topup row
        $topups->update((int)$row['id'], [
            'status'     => 'success',
            'paid_at'    => date('Y-m-d H:i:s'),
            'bill_code'  => (string)($row['bill_code'] ?? $billCode),
            'updated_at' => date('Y-m-d H:i:s'),
            'meta'       => json_encode($this->mergeMeta($row['meta'] ?? null, ['verify'=>'ok','tx'=>$successTx]), JSON_UNESCAPED_SLASHES),
        ]);

        $db->transCommit();

        return $this->response->setStatusCode(200)->setBody('OK');
    }

    // Optional GET check for admins
    public function check(string $billCode = '')
    {
        $tp = new Toyyibpay();
        return $this->response->setJSON($tp->getBillTransactions($billCode));
    }

    private function mergeMeta(?string $json, array $extra): array
    {
        $base = (array) json_decode((string)$json, true);
        return array_merge($base, $extra);
    }
}
