<?php
namespace App\Services;

use App\Models\WalletModel;
use App\Models\WalletTransactionModel;
use App\Models\PaymentModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

class WalletService
{
    private function db()
    {
        return \Config\Database::connect();
    }

    private function ensureWallet(int $userId): array
    {
        $wm = new WalletModel();
        $row = $wm->where('user_id',$userId)->first();
        if (!$row) {
            $wm->insert(['user_id'=>$userId,'balance_cents'=>0,'created_at'=>date('Y-m-d H:i:s')]);
            $row = $wm->where('user_id',$userId)->first();
        }
        return $row;
    }

    public function topupInit(int $userId, int $amountCents, string $billName, string $returnUrl, string $callbackUrl): array
    {
        $this->ensureWallet($userId);

        $db = $this->db();
        $db->transStart();
        // lock wallet row
        $db->query('SELECT id FROM wallets WHERE user_id = ? FOR UPDATE', [$userId]);

        $txModel = new WalletTransactionModel();
        $txId = $txModel->insert([
            'user_id' => $userId,
            'type'    => 'topup',
            'status'  => 'pending',
            'amount_cents' => $amountCents,
            'balance_after_cents' => 0, // fill on success
            'reference_type' => 'toyyibpay',
            'reference_id'   => null,   // fill after bill create
            'meta' => null,
            'created_at'=>date('Y-m-d H:i:s'),
        ], true);

        // create gateway bill
        $tpy = new ToyyibpayService();
        $cb  = $callbackUrl . (str_contains($callbackUrl,'?')?'&':'?') . 'token=' . urlencode($tpy->getConfig()['callback_token']);
        $bill = $tpy->createBill($amountCents, $billName, $returnUrl.'?txn_id='.$txId, $cb, 'Wallet top-up');

        // store bill code
        $txModel->update($txId, ['reference_id'=>$bill['billCode']]);

        $db->transComplete();
        if ($db->transStatus() === false) throw new DatabaseException('Failed to init topup');

        return ['txn_id'=>$txId, 'bill_code'=>$bill['billCode'], 'payment_url'=>$bill['paymentUrl']];
    }

    public function applyTopupSuccessByBill(string $billCode, int $amountCents, array $rawPayload): ?int
    {
        $db = $this->db();
        $txModel = new WalletTransactionModel();
        $wModel  = new WalletModel();

        $db->transStart();

        $tx = $txModel->where('reference_type','toyyibpay')->where('reference_id',$billCode)->first();
        if (!$tx) { $db->transComplete(); return null; }

        // lock wallet
        $db->query('SELECT id FROM wallets WHERE user_id = ? FOR UPDATE', [$tx['user_id']]);

        if ($tx['status'] === 'success') { // idempotent
            $db->transComplete();
            return (int)$tx['id'];
        }

        // basic amount check
        if ((int)$tx['amount_cents'] !== (int)$amountCents) {
            // mark failed and keep payload for audit
            $txModel->update($tx['id'], ['status'=>'failed','meta'=>json_encode(['mismatch'=>true,'raw'=>$rawPayload])]);
            $db->transComplete();
            return null;
        }

        // credit wallet
        $wallet = $this->ensureWallet((int)$tx['user_id']);
        $newBal = (int)$wallet['balance_cents'] + (int)$tx['amount_cents'];
        $wModel->where('user_id',$tx['user_id'])->set([
            'balance_cents'=>$newBal,
            'updated_at'=>date('Y-m-d H:i:s')
        ])->update();

        $txModel->update($tx['id'], [
            'status'=>'success',
            'balance_after_cents'=>$newBal,
            'meta'=>json_encode(['raw'=>$rawPayload])
        ]);

        $db->transComplete();
        if ($db->transStatus() === false) throw new DatabaseException('Topup apply failed');
        return (int)$tx['id'];
    }

    public function spend(int $userId, int $amountCents, string $refType, string $refId): int
    {
        $this->ensureWallet($userId);
        $db = $this->db();
        $db->transStart();

        $db->query('SELECT id FROM wallets WHERE user_id = ? FOR UPDATE', [$userId]);
        $w = (new WalletModel())->where('user_id',$userId)->first();
        if ((int)$w['balance_cents'] < $amountCents) {
            $db->transComplete();
            throw new \RuntimeException('INSUFFICIENT_FUNDS');
        }

        $newBal = (int)$w['balance_cents'] - $amountCents;
        (new WalletModel())->where('user_id',$userId)->set([
            'balance_cents'=>$newBal,
            'updated_at'=>date('Y-m-d H:i:s')
        ])->update();

        $txId = (new WalletTransactionModel())->insert([
            'user_id'=>$userId,
            'type'=>'spend',
            'status'=>'success',
            'amount_cents'=>$amountCents,
            'balance_after_cents'=>$newBal,
            'reference_type'=>$refType,
            'reference_id'=>$refId,
            'created_at'=>date('Y-m-d H:i:s')
        ], true);

        $db->transComplete();
        if ($db->transStatus() === false) throw new DatabaseException('Spend failed');
        return (int)$txId;
    }

    public function recordCashPayment(int $branchId, ?int $userId, int $amountCents, ?string $orderId=null, array $meta=[]): int
    {
        $pm = new PaymentModel();
        $pm->insert([
            'branch_id'=>$branchId,
            'user_id'=>$userId,
            'method'=>'cash',
            'amount_cents'=>$amountCents,
            'status'=>'paid',
            'order_id'=>$orderId,
            'meta'=>json_encode($meta),
            'created_at'=>date('Y-m-d H:i:s')
        ]);
        return (int)$pm->getInsertID();
    }

    public function recordWalletPayment(int $branchId, int $userId, int $amountCents, ?string $orderId=null, array $meta=[]): array
    {
        $db = $this->db();
        $db->transStart();

        $walletTxnId = $this->spend($userId, $amountCents, 'pos', $orderId ?? 'POS');

        $pm = new PaymentModel();
        $pm->insert([
            'branch_id'=>$branchId,
            'user_id'=>$userId,
            'method'=>'wallet',
            'amount_cents'=>$amountCents,
            'status'=>'paid',
            'order_id'=>$orderId,
            'wallet_txn_id'=>$walletTxnId,
            'meta'=>json_encode($meta),
            'created_at'=>date('Y-m-d H:i:s')
        ]);

        $paymentId = (int)$pm->getInsertID();

        $db->transComplete();
        if ($db->transStatus() === false) throw new DatabaseException('Wallet payment failed');

        return ['payment_id'=>$paymentId,'wallet_txn_id'=>$walletTxnId];
    }
}
