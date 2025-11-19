<?php
declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\OrderModel;
use App\Models\WalletModel;
use App\Models\VoucherClaimModel;
use App\Models\UserPointModel;
use App\Models\PointTransactionModel;
use App\Models\VoucherModel;
use Config\Database;

class OrderCancelController extends BaseController
{
    protected OrderModel $orders;
    protected WalletModel $wallets;

    // Optional models (guarded via tableExists)
    protected ?VoucherClaimModel $voucherClaims = null;
    protected ?UserPointModel $userPoints = null;
    protected ?PointTransactionModel $ptx = null;

    public function __construct()
    {
        $this->orders  = new OrderModel();
        $this->wallets = new WalletModel();

        $db = $this->db();
        try {
            if ($db->tableExists('voucher_claims'))     $this->voucherClaims = new VoucherClaimModel();
            if ($db->tableExists('user_points'))        $this->userPoints    = new UserPointModel();
            if ($db->tableExists('point_transactions')) $this->ptx           = new PointTransactionModel();
        } catch (\Throwable $e) { /* ignore */ }
    }

    /* ---------------- core helpers ---------------- */

    private function db()
    {
        return Database::connect();
    }

    private function hasTable(string $t): bool
    {
        try { return $this->db()->tableExists($t); } catch (\Throwable) { return false; }
    }

    private function hasField(string $t, string $f): bool
    {
        try {
            $cols = array_map('strtolower', $this->db()->getFieldNames($t) ?: []);
            return in_array(strtolower($f), $cols, true);
        } catch (\Throwable) { return false; }
    }

    private function ptxCols(): array
    {
        try { return array_map('strtolower', $this->db()->getFieldNames('point_transactions') ?: []); }
        catch (\Throwable) { return []; }
    }

    private function insertPtxSafe(array $baseRow, array $tryTypes = ['adjust']): void
    {
        if (!$this->ptx || !$this->hasTable('point_transactions')) return;

        $db     = $this->db();
        $ptCols = $this->ptxCols();

        // keep only existing cols
        $row = [];
        foreach ($baseRow as $k => $v) {
            if (in_array(strtolower($k), $ptCols, true)) $row[$k] = $v;
        }

        // Try types in order; as a last resort, fall back to 'earn'
        $types = array_values(array_unique(array_map('strtolower', $tryTypes)));
        if (!in_array('earn', $types, true)) $types[] = 'earn';

        foreach ($types as $t) {
            $row['type'] = $t;
            $ok = $db->table('point_transactions')->insert($row);
            $err = $db->error();
            if ($ok && (($err['code'] ?? 0) === 0)) return;
        }
        $err = $db->error();
        throw new \RuntimeException('Failed to write point transaction ('.$err['code'].'): '.$err['message']);
    }

    private function insertStatusLog(int $orderId, string $status, string $note = ''): void
    {
        if (!$this->hasTable('order_status_logs')) return;

        $row = ['order_id' => $orderId, 'status' => $status];
        if ($this->hasField('order_status_logs','note'))       $row['note']       = $note;
        if ($this->hasField('order_status_logs','staff_id'))   $row['staff_id']   = null; // customer action
        if ($this->hasField('order_status_logs','created_at')) $row['created_at'] = date('Y-m-d H:i:s');
        if ($this->hasField('order_status_logs','updated_at')) $row['updated_at'] = date('Y-m-d H:i:s');

        $this->db()->table('order_status_logs')->insert($row);
    }

    /** Did we already write a REDEEM tx for this order? (meta contains "order_id":<id>) */
    private function hasRedeemTx(int $userId, int $orderId): bool
    {
        if (!$this->ptx || !$this->hasTable('point_transactions')) return false;
        $like = '%"order_id":'.(int)$orderId.'%';
        $row = $this->db()->table('point_transactions')
            ->select('COUNT(*) AS c')
            ->where('user_id', $userId)
            ->where('type', 'redeem')
            ->groupStart()
                ->like('meta', $like, 'both', null, true)
                ->orGroupStart()->where('meta', null)->groupEnd()
            ->groupEnd()
            ->get()->getRowArray();
        return ((int)($row['c'] ?? 0)) > 0;
    }

    /** Insert a negative "refund" payment row for audit */
    private function insertRefundPayment(array $order): void
    {
        if (!$this->hasTable('payments')) return;

        $row = [];
        if ($this->hasField('payments','user_id'))         $row['user_id']        = (int)($order['user_id'] ?? 0) ?: null;
        if ($this->hasField('payments','channel'))         $row['channel']        = 'wallet';
        if ($this->hasField('payments','amount'))          $row['amount']         = 0 - (float)($order['total_rm'] ?? 0);
        if ($this->hasField('payments','status'))          $row['status']         = 'refunded';
        if ($this->hasField('payments','reference_type'))  $row['reference_type'] = 'order';
        if ($this->hasField('payments','reference_id'))    $row['reference_id']   = (int)($order['id'] ?? 0);
        if ($this->hasField('payments','description'))     $row['description']    = 'Refund for cancelled order ' . (string)($order['order_no'] ?? '');
        if ($this->hasField('payments','created_at'))      $row['created_at']     = date('Y-m-d H:i:s');

        if (!empty($row)) $this->db()->table('payments')->insert($row);
    }

    /** Refund wallet and write wallet_transactions if the tables exist */
    private function walletRefund(array $order): void
    {
        if (!$this->hasTable('wallets')) return;

        $db     = $this->db();
        $uid    = (int)($order['user_id'] ?? 0);
        $amount = (float)($order['total_rm'] ?? 0);
        if ($uid <= 0 || $amount <= 0) return;

        // Upsert add balance
        if ($this->hasField('wallets','user_id') && $this->hasField('wallets','balance')) {
            $db->query(
                "INSERT INTO wallets (user_id, balance, created_at, updated_at)
                 VALUES (?, ?, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance), updated_at = NOW()",
                [$uid, $amount]
            );
        }

        // Optional wallet_transactions
        if ($this->hasTable('wallet_transactions')) {
            $row = [
                'user_id'        => $uid,
                'amount_rm'      => $amount,
            ];
            if ($this->hasField('wallet_transactions','type'))           $row['type']           = 'refund';
            if ($this->hasField('wallet_transactions','status'))         $row['status']         = 'success';
            if ($this->hasField('wallet_transactions','reference_type')) $row['reference_type'] = 'order';
            if ($this->hasField('wallet_transactions','reference_id'))   $row['reference_id']   = (int)($order['id'] ?? 0);
            if ($this->hasField('wallet_transactions','description'))    $row['description']    = 'Refund: '.(string)($order['order_no'] ?? '');
            if ($this->hasField('wallet_transactions','created_at'))     $row['created_at']     = date('Y-m-d H:i:s');

            $db->table('wallet_transactions')->insert($row);
        }
    }

    /** Reverse any awarded points back to 0 for this order */
    private function reverseAwardedPointsIfAny(array $order): void
    {
        if (!$this->hasTable('user_points')) return;

        $uid     = (int)($order['user_id'] ?? 0);
        $awarded = (int)($order['points_awarded'] ?? 0);
        if ($uid <= 0 || $awarded <= 0) return;

        $db = $this->db();
        // Deduct awarded
        $db->query(
            "INSERT INTO user_points (user_id, balance, updated_at)
             VALUES (?, ?, NOW())
             ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance), updated_at = NOW()",
            [$uid, 0 - $awarded]
        );

        // PTX adjust (fallback-safe)
        $this->insertPtxSafe([
            'user_id'        => $uid,
            'policy_id'      => null,
            'type'           => 'adjust',
            'points'         => 0 - $awarded,
            'amount'         => (float)($order['total_rm'] ?? 0),
            'reference_type' => 'order',
            'reference_id'   => (int)($order['id'] ?? 0),
            'expires_at'     => null,
            'meta'           => json_encode(['reason'=>'cancel_refund_awarded']),
            'created_at'     => date('Y-m-d H:i:s'),
        ], ['adjust','earn']);

        if ($this->hasField('orders','points_awarded')) {
            $this->db()->table('orders')->where('id', (int)$order['id'])->update(['points_awarded' => 0, 'updated_at'=>date('Y-m-d H:i:s')]);
        }
    }

    /**
     * Ensure voucher redeem accounting is mirrored on cancel:
     * - If claim already USED -> credit back points (+adjust), revert claim -> CLAIMED, zero order.points_spent.
     * - If no redeem recorded yet but voucher has points_cost -> synthetic redeem(-) then adjust(+), zero order.points_spent.
     */
    private function refundRedeemOnCancel(array $order): void
    {
        if (!$this->ptx || !$this->hasTable('user_points')) return;

        $db      = $this->db();
        $uid     = (int)($order['user_id'] ?? 0);
        $orderId = (int)($order['id'] ?? 0);
        $vId     = (int)($order['voucher_id'] ?? 0);
        if ($uid <= 0 || $vId <= 0) return;

        $now = date('Y-m-d H:i:s');

        // Find claim, if any
        $claim = null;
        $claimId = (int)($order['voucher_claim_id'] ?? 0);
        if ($claimId && $this->voucherClaims) {
            $claim = $this->voucherClaims->find($claimId);
        } elseif ($this->voucherClaims) {
            $claim = $db->table('voucher_claims')
                ->where('user_id', $uid)
                ->groupStart()
                    ->where('order_id', $orderId)
                    ->orWhere('voucher_id', $vId)
                ->groupEnd()
                ->orderBy('id','DESC')
                ->get()->getFirstRow('array');
        }

        // Determine points cost
        $cost = (int)($order['points_spent'] ?? 0);
        if ($cost <= 0 && $claim) {
            $cost = (int)($claim['points_spent'] ?? 0);
            if ($cost <= 0) $cost = (int)($claim['points_cost'] ?? 0);
        }
        if ($cost <= 0 && class_exists(VoucherModel::class)) {
            $v = model(VoucherModel::class)->find($vId);
            $cost = (int)($v['points_cost'] ?? 0);
        }
        if ($cost <= 0) return;

        $alreadyRedeemed = $this->hasRedeemTx($uid, $orderId);

        if ($claim && ($claim['status'] ?? '') === 'used') {
            // Credit back only (+adjust)
            $db->query(
                "INSERT INTO user_points (user_id, balance, updated_at)
                 VALUES (?, ?, NOW())
                 ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance), updated_at = NOW()",
                [$uid, $cost]
            );

            $this->insertPtxSafe([
                'user_id'        => $uid,
                'policy_id'      => null,
                'type'           => 'adjust',
                'points'         => $cost,
                'amount'         => (float)($order['total_rm'] ?? 0),
                'reference_type' => 'voucher',
                'reference_id'   => $vId,
                'expires_at'     => null,
                'meta'           => json_encode(['reason'=>'cancel_redeem_refund','order_id'=>$orderId]),
                'created_at'     => $now,
            ], ['adjust','earn']);

            // Revert claim to CLAIMED
            if ($this->voucherClaims) {
                $this->voucherClaims->update((int)$claim['id'], [
                    'status'       => 'claimed',
                    'order_id'     => null,
                    'points_spent' => null,
                    'used_at'      => null,
                    'updated_at'   => $now,
                ]);
            }

            if ($this->hasField('orders','points_spent')) {
                $this->orders->update($orderId, ['points_spent' => 0, 'updated_at' => $now]);
            }
        } else {
            // No redeem recorded yet -> write synthetic redeem(-) AND matching adjust(+)
            if (!$alreadyRedeemed) {
                $db->query(
                    "INSERT INTO user_points (user_id, balance, updated_at)
                     VALUES (?, ?, NOW())
                     ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance), updated_at = NOW()",
                    [$uid, 0 - $cost]
                );
                $this->insertPtxSafe([
                    'user_id'        => $uid,
                    'policy_id'      => null,
                    'type'           => 'redeem',
                    'points'         => 0 - $cost,
                    'amount'         => (float)($order['total_rm'] ?? 0),
                    'reference_type' => 'voucher',
                    'reference_id'   => $vId,
                    'expires_at'     => null,
                    'meta'           => json_encode(['reason'=>'cancel_redeem_pair','order_id'=>$orderId]),
                    'created_at'     => $now,
                ], ['redeem']);
            }

            $db->query(
                "INSERT INTO user_points (user_id, balance, updated_at)
                 VALUES (?, ?, NOW())
                 ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance), updated_at = NOW()",
                [$uid, $cost]
            );
            $this->insertPtxSafe([
                'user_id'        => $uid,
                'policy_id'      => null,
                'type'           => 'adjust',
                'points'         => $cost,
                'amount'         => (float)($order['total_rm'] ?? 0),
                'reference_type' => 'voucher',
                'reference_id'   => $vId,
                'expires_at'     => null,
                'meta'           => json_encode(['reason'=>'cancel_redeem_pair_refund','order_id'=>$orderId]),
                'created_at'     => $now,
            ], ['adjust','earn']);

            // If claim exists and is "claimed", keep as-is (still claimed). If it was linked to order, unlink.
            if ($claim && ($claim['status'] ?? '') === 'claimed' && $this->voucherClaims) {
                $this->voucherClaims->update((int)$claim['id'], [
                    'order_id'   => null,
                    'updated_at' => $now,
                ]);
            }

            if ($this->hasField('orders','points_spent')) {
                $this->orders->update($orderId, ['points_spent' => 0, 'updated_at' => $now]);
            }
        }
    }

    /* ---------------- action ---------------- */

    /** POST /app/order/cancel/{id} */
    public function cancel(int $id)
    {
        $uid = (int)(session('user_id') ?? 0);
        if ($uid <= 0) {
            return redirect()->to(site_url('app/login'))->with('error','Please login to continue.');
        }

        $db = $this->db();
        $db->transException(true);
        $db->transBegin();

        try {
            // Lock the order row for this user
            $order = $db->query(
                "SELECT * FROM orders WHERE id = ? AND user_id = ? FOR UPDATE",
                [$id, $uid]
            )->getRowArray();

            if (!$order) {
                throw new \RuntimeException('Order not found.');
            }

            $cur = strtolower((string)($order['status'] ?? ''));
            if ($cur === 'cancelled') {
                $db->transCommit();
                return redirect()->to('/app/orders?tab=cancelled')
                                 ->with('success','Order already cancelled.');
            }

            // Customer can cancel only early states
            if (!in_array($cur, ['pending','confirmed'], true)) {
                throw new \RuntimeException('This order can no longer be cancelled.');
            }

            // Update order header
            $update = ['status' => 'cancelled'];
            if ($this->hasField('orders','payment_status')) $update['payment_status'] = 'refunded';
            if ($this->hasField('orders','updated_at'))     $update['updated_at']     = date('Y-m-d H:i:s');
            if ($this->hasField('orders','cancelled_at'))   $update['cancelled_at']   = date('Y-m-d H:i:s');

            $db->table('orders')->where('id', $id)->where('user_id', $uid)->update($update);

            // Double-check new state
            $after = (string) $db->table('orders')->select('status')->where('id',$id)->get()->getRow('status');
            if (strtolower(trim($after)) !== 'cancelled') {
                throw new \RuntimeException('Cancel failed (status did not change).');
            }

            // Decide if wallet refund applies
            $shouldRefundWallet = true;
            if ($this->hasField('orders','payment_method')) {
                $pm = strtolower((string)($order['payment_method'] ?? 'wallet'));
                $shouldRefundWallet = ($pm === 'wallet');
            }
            if ($this->hasField('orders','payment_status')) {
                $ps = strtolower((string)($order['payment_status'] ?? 'paid'));
                if (!in_array($ps, ['paid','success'], true)) $shouldRefundWallet = false;
            }

            // Refund wallet (if applicable)
            if ($shouldRefundWallet) {
                $this->walletRefund($order);
            }

            // Payment reversal row (audit)
            $this->insertRefundPayment($order);

            // Voucher redeem refund (adjust, and claim reversion / synthetic pair if needed)
            $this->refundRedeemOnCancel($order);

            // Reverse awarded points if any were pre-written
            $this->reverseAwardedPointsIfAny($order);

            // Status log
            $this->insertStatusLog($id, 'cancelled', 'Cancelled by customer');

            $db->transCommit();
            return redirect()->to('/app/orders?tab=cancelled')
                             ->with('success','Order cancelled, wallet/points/voucher restored.');
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->to('/app/order/'.$id)->with('error', $e->getMessage());
        }
    }
}
