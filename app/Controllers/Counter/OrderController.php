<?php
declare(strict_types=1);

namespace App\Controllers\Counter;

use App\Controllers\BaseController;

use App\Models\OrderModel;
use App\Models\OrderItemModel;
use App\Models\PaymentModel;
use App\Models\MenuModel;
use App\Models\CategoryModel;
use App\Models\MembershipModel;
use App\Models\VoucherClaimModel;
use App\Models\UserPointModel;
use App\Models\VoucherModel;
use App\Models\VoucherMenuModel;
use App\Models\PointTransactionModel;
use App\Models\PointsPolicyModel;

class OrderController extends BaseController
{
    protected OrderModel $orders;
    protected OrderItemModel $items;
    protected PaymentModel $payments;
    protected MenuModel $menus;
    protected CategoryModel $categories;
    protected MembershipModel $memberships;
    protected VoucherClaimModel $voucherClaims;
    protected ?PointTransactionModel $ptx = null;
    protected ?PointsPolicyModel $policies = null;

    /** Forward flow; "cancelled" handled explicitly */
    private array $flow = ['pending','confirmed','preparing','ready','completed'];

    public function __construct()
    {
        $this->orders        = new OrderModel();
        $this->items         = new OrderItemModel();
        $this->payments      = new PaymentModel();
        $this->menus         = new MenuModel();
        $this->categories    = new CategoryModel();
        $this->memberships   = new MembershipModel();
        $this->voucherClaims = new VoucherClaimModel();

        $db = $this->db();
        try {
            if ($db->tableExists('point_transactions')) $this->ptx = new PointTransactionModel();
            if ($db->tableExists('points_policies'))    $this->policies = new PointsPolicyModel();
        } catch (\Throwable $e) { /* ignore */ }
    }

    private function db()
    {
        return \Config\Database::connect();
    }

    /* ---------- helpers ---------- */

    private function csrfPack(): array
    {
        return ['name' => csrf_token(), 'hash' => csrf_hash()];
    }

    private function branchCodeFor(int $branchId): string
    {
        $db  = $this->db();
        $row = $db->table('branches')->select('code')->where('id', $branchId)->get()->getRowArray();
        $code = strtoupper((string)($row['code'] ?? 'UNK'));
        $code = preg_replace('/[^A-Z0-9]/', '', $code);
        return $code ?: 'UNK';
    }

    private function reserveOrderNo(int $branchId): string
    {
        $db         = $this->db();
        $branchCode = $this->branchCodeFor($branchId);
        $ymd        = date('Ymd');

        $hasCounters = $this->hasTable('order_counters')
                    && $this->hasField('order_counters','branch_code')
                    && $this->hasField('order_counters','ymd')
                    && $this->hasField('order_counters','seq');

        if ($hasCounters) {
            $sql = "INSERT INTO order_counters (branch_code, ymd, seq, created_at, updated_at)
                    VALUES (?, ?, 1, NOW(), NOW())
                    ON DUPLICATE KEY UPDATE
                        seq = LAST_INSERT_ID(seq + 1),
                        updated_at = NOW()";
            $db->query($sql, [$branchCode, $ymd]);
            $seqRow = $db->query("SELECT LAST_INSERT_ID() AS seq")->getRow();
            $seq = (int)($seqRow->seq ?? 1);
        } else {
            $sql = "SELECT COALESCE(MAX(CAST(RIGHT(order_no, 3) AS UNSIGNED)), 0) + 1 AS seq
                    FROM orders
                    WHERE branch_id = ? AND DATE(created_at) = CURDATE()";
            $seqRow = $db->query($sql, [$branchId])->getRow();
            $seq = (int)($seqRow->seq ?? 1);
        }

        return sprintf('ORD-%s-%s-%03d', $branchCode, $ymd, $seq);
    }

    private function currentBranchId(): ?int
    {
        $bid = (int) (session('user.branch_id') ?? 0);
        return $bid > 0 ? $bid : null;
    }

    private function hasTable(string $table): bool
    {
        try { return $this->db()->tableExists($table); }
        catch (\Throwable $e) { return false; }
    }

    private function hasField(string $table, string $field): bool
    {
        $db = $this->db();
        try {
            $fields = $db->getFieldData($table);
            foreach ($fields as $f) {
                if (($f->name ?? '') === $field) return true;
            }
        } catch (\Throwable $e) { /* ignore */ }
        return false;
    }

    private function insertStatusLog(int $orderId, string $status, string $note = ''): void
    {
        $db = $this->db();
        if (!$this->hasTable('order_status_logs')) return;

        $row = ['order_id' => $orderId, 'status' => $status];
        if ($this->hasField('order_status_logs','note'))       $row['note']       = $note;
        if ($this->hasField('order_status_logs','staff_id'))   $row['staff_id']   = (int)(session('user.id') ?? 0) ?: null;
        if ($this->hasField('order_status_logs','created_at')) $row['created_at'] = date('Y-m-d H:i:s');
        if ($this->hasField('order_status_logs','updated_at')) $row['updated_at'] = date('Y-m-d H:i:s');

        $db->table('order_status_logs')->insert($row);
    }

    private function insertRefundPayment(array $order, int $orderId): void
    {
        if (!$this->hasTable('payments')) return;
        $db = $this->db();

        $channel = in_array(($order['payment_method'] ?? 'cash'), ['cash','wallet'], true)
            ? $order['payment_method'] : 'cash';

        $row = [];
        if ($this->hasField('payments','user_id'))         $row['user_id']        = (int)($order['user_id'] ?? 0) ?: null;
        if ($this->hasField('payments','channel'))         $row['channel']        = $channel;
        if ($this->hasField('payments','amount'))          $row['amount']         = 0 - (float)($order['total_rm'] ?? 0);
        if ($this->hasField('payments','status'))          $row['status']         = 'refunded';
        if ($this->hasField('payments','reference_type'))  $row['reference_type'] = 'order';
        if ($this->hasField('payments','reference_id'))    $row['reference_id']   = $orderId;
        if ($this->hasField('payments','description'))     $row['description']    = 'Refunded order '.$order['order_no'];
        if ($this->hasField('payments','created_at'))      $row['created_at']     = date('Y-m-d H:i:s');

        if ($row) $db->table('payments')->insert($row);
    }

    private function nextQueueNo(int $branchId, string $prefix = 'C'): int
    {
        $db = $this->db();

        if (!$this->hasField('orders','queue_no')) {
            return $this->orders->todaySequenceForBranch($branchId);
        }

        $today    = date('Y-m-d 00:00:00');
        $tomorrow = date('Y-m-d 00:00:00', strtotime('+1 day'));

        $q = $db->query(
            "SELECT MAX(queue_no) AS mx FROM orders
              WHERE branch_id = ? AND created_at >= ? AND created_at < ?
              FOR UPDATE",
            [$branchId, $today, $tomorrow]
        );
        if (!$q) {
            $q = $db->query(
                "SELECT MAX(queue_no) AS mx FROM orders
                  WHERE branch_id = ? AND created_at >= ? AND created_at < ?",
                [$branchId, $today, $tomorrow]
            );
        }
        $row = $q ? $q->getRowArray() : null;
        return (int)($row['mx'] ?? 0) + 1;
    }

    /** Did we already write a REDEEM tx for this order? (via meta->order_id) */
    private function hasRedeemTx(int $userId, int $orderId): bool
    {
        if (!$this->ptx || !$this->hasTable('point_transactions')) return false;
        $db = $this->db();
        // meta is JSON text; use LIKE to find "order_id":<id>
        $like = '%"order_id":'.(int)$orderId.'%';
        $row = $db->table('point_transactions')
            ->select('COUNT(*) AS c')
            ->where('user_id', $userId)
            ->where('type', 'redeem')
            ->groupStart()
                ->like('meta', $like, 'both', null, true)
                ->orGroupStart()
                    ->where('meta', null) // safety, but unlikely
                ->groupEnd()
            ->groupEnd()
            ->get()->getRowArray();
        return ((int)($row['c'] ?? 0)) > 0;
    }

    /**
     * On cancel: ensure voucher redeems are mirrored for audit.
     * - If a claim was "used" -> credit back (+adjust) and revert to "claimed".
     * - If no redeem happened yet but order has voucher points_cost -> write a synthetic
     *   redeem (-) followed by adjust (+), so reports always see both.
     */
    private function refundRedeemOnCancel(array $order): void
    {
        if (!$this->hasTable('user_points') || !$this->ptx) return;

        $db  = $this->db();
        $uid = (int)($order['user_id'] ?? 0);
        if ($uid <= 0) return;

        $now       = date('Y-m-d H:i:s');
        $orderId   = (int)($order['id'] ?? 0);
        $voucherId = (int)($order['voucher_id'] ?? 0);

        if ($voucherId <= 0) return;

        // Try to find a related claim (used or claimed)
        $claim = null;
        $claimId = (int)($order['voucher_claim_id'] ?? 0);
        if ($claimId) {
            $claim = $this->voucherClaims->find($claimId);
        } else {
            $claim = $db->table('voucher_claims')
                ->where('user_id', $uid)
                ->groupStart()
                    ->where('order_id', $orderId)
                    ->orWhere('voucher_id', $voucherId)
                ->groupEnd()
                ->orderBy('id','DESC')
                ->get()->getFirstRow('array');
        }

        // Determine points cost
        $pointsCost = 0;
        if ($claim) {
            $pointsCost = (int)($claim['points_spent'] ?? 0);
            if ($pointsCost <= 0) $pointsCost = (int)($claim['points_cost'] ?? 0);
        }
        if ($pointsCost <= 0) {
            $v = model(VoucherModel::class)->find($voucherId);
            $pointsCost = (int)($v['points_cost'] ?? 0);
        }
        if ($pointsCost <= 0) return; // nothing to log

        // Already have a redeem tx tied to this order?
        $alreadyRedeemedForThisOrder = $this->hasRedeemTx($uid, $orderId);

        if ($claim && ($claim['status'] ?? '') === 'used') {
            // A redeem already "happened" conceptually -> credit back only (adjust)
            $db->query(
                "INSERT INTO user_points (user_id, balance, updated_at)
                 VALUES (?, ?, NOW())
                 ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance), updated_at = NOW()",
                [$uid, $pointsCost]
            );

            $this->ptx->insert([
                'user_id'        => $uid,
                'policy_id'      => null,
                'type'           => 'adjust',
                'points'         => $pointsCost,
                'amount'         => (float)($order['total_rm'] ?? 0),
                'reference_type' => 'voucher',
                'reference_id'   => $voucherId ?: null,
                'expires_at'     => null,
                'meta'           => json_encode(['reason'=>'cancel_redeem_refund','order_id'=>$orderId]),
                'created_at'     => $now,
            ]);

            // revert claim to claimed
            $this->voucherClaims->update((int)$claim['id'], [
                'status'       => 'claimed',
                'order_id'     => null,
                'points_spent' => null,
                'used_at'      => null,
                'updated_at'   => $now,
            ]);

            if ($this->hasField('orders','points_spent')) {
                $this->orders->update($orderId, ['points_spent' => 0, 'updated_at'=>$now]);
            }
        } else {
            // No redeem recorded yet (typical for counter-created not completed). For audit,
            // write a synthetic REDEEM then an ADJUST so reports see spend+return.
            if (!$alreadyRedeemedForThisOrder) {
                // synthetic redeem (-points)
                $db->query(
                    "INSERT INTO user_points (user_id, balance, updated_at)
                     VALUES (?, ?, NOW())
                     ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance), updated_at = NOW()",
                    [$uid, 0 - $pointsCost]
                );
                $this->ptx->insert([
                    'user_id'        => $uid,
                    'policy_id'      => null,
                    'type'           => 'redeem',
                    'points'         => 0 - $pointsCost,
                    'amount'         => (float)($order['total_rm'] ?? 0),
                    'reference_type' => 'voucher',
                    'reference_id'   => $voucherId,
                    'expires_at'     => null,
                    'meta'           => json_encode(['reason'=>'cancel_redeem_pair','order_id'=>$orderId]),
                    'created_at'     => $now,
                ]);
            }

            // matching adjust (+points)
            $db->query(
                "INSERT INTO user_points (user_id, balance, updated_at)
                 VALUES (?, ?, NOW())
                 ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance), updated_at = NOW()",
                [$uid, $pointsCost]
            );
            $this->ptx->insert([
                'user_id'        => $uid,
                'policy_id'      => null,
                'type'           => 'adjust',
                'points'         => $pointsCost,
                'amount'         => (float)($order['total_rm'] ?? 0),
                'reference_type' => 'voucher',
                'reference_id'   => $voucherId,
                'expires_at'     => null,
                'meta'           => json_encode(['reason'=>'cancel_redeem_pair_refund','order_id'=>$orderId]),
                'created_at'     => $now,
            ]);

            // keep claim as-is (if it existed and was 'claimed', still claimed)
            if ($claim && ($claim['status'] ?? '') === 'claimed') {
                // no change
            }
            if ($this->hasField('orders','points_spent')) {
                $this->orders->update($orderId, ['points_spent' => 0, 'updated_at'=>$now]);
            }
        }
    }

    /** Award & Redeem on COMPLETED (idempotent) */
    private function finalizeCompletionLoyalty(array $order): void
    {
        if (!$this->hasTable('user_points') || !$this->ptx) return;

        if (($order['payment_status'] ?? '') !== 'paid') return;
        if (($order['status'] ?? '') === 'cancelled')    return;

        $uid = (int)($order['user_id'] ?? 0);
        if ($uid <= 0) return;

        $db  = $this->db();
        $now = date('Y-m-d H:i:s');

        // REDEEM if needed (once)
        $voucherId = (int)($order['voucher_id'] ?? 0);
        if ($voucherId > 0 && $this->hasTable('voucher_claims')) {
            $alreadyRedeemed = $this->hasRedeemTx($uid, (int)$order['id']);
            if (!$alreadyRedeemed) {
                $v     = model(VoucherModel::class)->find($voucherId);
                $cost  = (int)($v['points_cost'] ?? 0);
                if ($cost > 0) {
                    $rowBal = model(UserPointModel::class)->select('balance')->where('user_id', $uid)->first();
                    $bal    = (int)($rowBal['balance'] ?? 0);
                    if ($bal >= $cost) {
                        $db->query(
                            "INSERT INTO user_points (user_id, balance, updated_at)
                             VALUES (?, ?, NOW())
                             ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance), updated_at = NOW()",
                            [$uid, 0 - $cost]
                        );
                        $this->ptx->insert([
                            'user_id'        => $uid,
                            'policy_id'      => null,
                            'type'           => 'redeem',
                            'points'         => 0 - $cost,
                            'amount'         => (float)($order['total_rm'] ?? 0),
                            'reference_type' => 'voucher',
                            'reference_id'   => $voucherId,
                            'expires_at'     => null,
                            'meta'           => json_encode(['order_id' => (int)$order['id'], 'reason' => 'on_completed']),
                            'created_at'     => $now,
                        ]);

                        // Claim handling
                        $claimId = (int)($order['voucher_claim_id'] ?? 0);
                        $claim   = $claimId ? $this->voucherClaims->find($claimId) : null;
                        if ($claim) {
                            $this->voucherClaims->update((int)$claim['id'], [
                                'status'       => 'used',
                                'order_id'     => (int)$order['id'],
                                'points_spent' => $cost,
                                'used_at'      => $now,
                                'updated_at'   => $now,
                            ]);
                        } else {
                            $newClaimId = (int)$this->voucherClaims->insert([
                                'voucher_id'   => $voucherId,
                                'user_id'      => $uid,
                                'status'       => 'used',
                                'order_id'     => (int)$order['id'],
                                'points_spent' => $cost,
                                'claimed_at'   => $now,
                                'used_at'      => $now,
                                'created_at'   => $now,
                                'updated_at'   => $now,
                            ], true);
                            if ($newClaimId && $this->hasField('orders','voucher_claim_id')) {
                                $this->orders->update((int)$order['id'], ['voucher_claim_id' => $newClaimId, 'updated_at' => $now]);
                            }
                        }

                        if ($this->hasField('orders','points_spent')) {
                            $this->orders->update((int)$order['id'], ['points_spent' => $cost, 'updated_at' => $now]);
                        }
                    }
                }
            }
        }

        // AWARD (once)
        $alreadyAwarded = (int)($order['points_awarded'] ?? 0);
        if ($alreadyAwarded <= 0) {
            $rate = 1.0; $expiryDays = 365; $pol = null;
            if ($this->policies) {
                $pol = $this->policies->activePolicy();
                if ($pol) {
                    $rate       = (float)($pol['earn_rate'] ?? 1.0);
                    $expiryDays = (int)($pol['expiry_days'] ?? 365);
                }
            }
            $total   = (float)($order['total_rm'] ?? 0);
            $awarded = (int) floor($total * $rate);
            if ($awarded > 0) {
                $db->query(
                    "INSERT INTO user_points (user_id, balance, updated_at)
                     VALUES (?, ?, NOW())
                     ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance), updated_at = NOW()",
                    [$uid, $awarded]
                );

                $this->ptx->insert([
                    'user_id'        => $uid,
                    'policy_id'      => $pol['id'] ?? null,
                    'type'           => 'award',
                    'points'         => $awarded,
                    'amount'         => $total,
                    'reference_type' => 'order',
                    'reference_id'   => (int)$order['id'],
                    'expires_at'     => date('Y-m-d H:i:s', strtotime("+{$expiryDays} days")),
                    'meta'           => null,
                    'created_at'     => $now,
                ]);

                if ($this->hasField('orders','points_awarded')) {
                    $this->orders->update((int)$order['id'], ['points_awarded' => $awarded, 'updated_at' => $now]);
                }
            }
        }
    }

    /* ---------- pages ---------- */

    public function index()
    {
        $branchId = $this->currentBranchId();

        $b = $this->orders
            ->select('orders.*, u.name AS customer_name, b.name AS branch_name')
            ->join('users u', 'u.id = orders.user_id', 'left')
            ->join('branches b', 'b.id = orders.branch_id', 'left')
            ->whereIn('orders.status', ['pending','confirmed','preparing','ready'])
            ->orderBy('orders.id','DESC');

        if ($branchId) $b->where('orders.branch_id', $branchId);

        $rows = $b->findAll();

        $badge = [
            'pending'   => ['label'=>'Pending',   'class'=>'secondary'],
            'confirmed' => ['label'=>'Confirmed', 'class'=>'primary'],
            'preparing' => ['label'=>'Preparing', 'class'=>'warning'],
            'ready'     => ['label'=>'Ready',     'class'=>'info'],
            'completed' => ['label'=>'Completed', 'class'=>'success'],
            'cancelled' => ['label'=>'Cancelled', 'class'=>'danger'],
        ];

        return view('counter/orders/index', [
            'title' => 'Active Orders',
            'rows'  => $rows,
            'badge' => $badge,
        ]);
    }

   public function history()
{
    $db = $this->db();

    $branchId      = (int) (session('user.branch_id') ?? 0);
    $from          = (string) ($this->request->getGet('from') ?? date('Y-m-d'));
    $to            = (string) ($this->request->getGet('to')   ?? date('Y-m-d'));
    $status        = trim((string) ($this->request->getGet('status') ?? ''));
    $paymentStatus = trim((string) ($this->request->getGet('payment_status') ?? ''));
    $method        = trim((string) ($this->request->getGet('method') ?? ''));
    $q             = trim((string) ($this->request->getGet('q') ?? ''));

    $fromDt = $from . ' 00:00:00';
    $toDt   = $to   . ' 23:59:59';

    $tblExists = fn(string $t): bool => $db->tableExists($t);
    $hasCol = function(string $table, string $col) use ($db): bool {
        try { return in_array(strtolower($col), array_map('strtolower', $db->getFieldNames($table)), true); }
        catch (\Throwable $e) { return false; }
    };
    $hasOrder = fn(string $c): bool => $hasCol('orders', $c);
    $hasVC    = fn(string $c): bool => $hasCol('voucher_claims', $c);

    // Correlated subselects so we can include BOTH order- and voucher-referenced redeems
    $selPtsAward = $tblExists('point_transactions')
        ? "(SELECT COALESCE(SUM(pt.points),0)
              FROM point_transactions pt
             WHERE pt.reference_type='order'
               AND pt.reference_id = o.id
               AND pt.type IN ('award','earn')) AS pts_awarded_calc"
        : "0 AS pts_awarded_calc";

    $selPtsSpent = $tblExists('point_transactions')
        ? "(SELECT COALESCE(SUM(ABS(pt.points)),0)
              FROM point_transactions pt
             WHERE pt.type='redeem'
               AND (
                    (pt.reference_type='order'   AND pt.reference_id = o.id)
                 OR (pt.reference_type='voucher' AND pt.reference_id = COALESCE(o.voucher_id, vc.voucher_id))
               )
           ) AS pts_spent_calc"
        : "0 AS pts_spent_calc";

    $parts = [
        'o.id','o.order_no','o.status','o.total_rm','o.payment_status','o.payment_method','o.paid_at',
        'o.source','o.voucher_id','o.voucher_claim_id',
        ($hasOrder('created_at')   ? 'o.created_at'   : 'NULL AS created_at'),
        ($hasOrder('queue_no')     ? 'o.queue_no'     : 'NULL AS queue_no'),
        ($hasOrder('queue_prefix') ? 'o.queue_prefix' : '"C" AS queue_prefix'),
        ($hasOrder('voucher_code') ? 'o.voucher_code' : 'NULL AS voucher_code'),
        ($hasOrder('discount_rm')  ? 'o.discount_rm'  : '0 AS discount_rm'),
        ($hasOrder('points_awarded') ? 'o.points_awarded AS ord_points_awarded' : 'NULL AS ord_points_awarded'),
        ($hasOrder('points_spent')   ? 'o.points_spent   AS ord_points_spent'   : 'NULL AS ord_points_spent'),
        'u.name AS customer_name',
        'b.name AS branch_name',
        'v.name AS voucher_name',
        'COALESCE(vc.claim_code, v.code) AS claim_code',
        $selPtsAward,
        $selPtsSpent,
    ];

    if ($tblExists('voucher_claims')) {
        $parts[] = ($hasVC('points_spent') ? 'vc.points_spent' : '0') . ' AS vc_points_spent';
        $parts[] = ($hasVC('points_cost')  ? 'vc.points_cost'  : '0') . ' AS vc_points_cost';
    } else {
        $parts[] = '0 AS vc_points_spent';
        $parts[] = '0 AS vc_points_cost';
    }

    $b = $db->table('orders o')
        ->select(implode(',', $parts))
        ->join('users u', 'u.id = o.user_id', 'left')
        ->join('branches b', 'b.id = o.branch_id', 'left')
        ->join('voucher_claims vc', 'vc.id = o.voucher_claim_id', 'left')
        ->join('vouchers v', 'v.id = COALESCE(o.voucher_id, vc.voucher_id)', 'left');

    if ($branchId) $b->where('o.branch_id', $branchId);
    if ($hasOrder('created_at')) {
        $b->where('o.created_at >=', $fromDt)->where('o.created_at <=', $toDt);
    }
    $b->whereIn('o.status', ['completed','cancelled']);

    if ($status        !== '') $b->where('o.status', $status);
    if ($paymentStatus !== '') $b->where('o.payment_status', $paymentStatus);
    if ($method        !== '') $b->where('o.payment_method', $method);

    if ($q !== '') {
        $b->groupStart()
              ->like('o.order_no', $q)
              ->orLike('u.name', $q)
              ->orLike('v.name', $q)
              ->orLike('o.voucher_code', $q)
              ->orLike('vc.claim_code', $q)
          ->groupEnd();
    }

    $b->groupBy('o.id')->orderBy('o.id', 'DESC');
    $rows = $b->get()->getResultArray();

    foreach ($rows as &$r) {
        // REDEEM: prefer explicit order field, then claim fields, then calc that includes voucher-references
        $spent = $r['ord_points_spent'] ?? null;
        if ($spent === '' || $spent === null) $spent = null;
        if ($spent === null) $spent = (int)($r['vc_points_spent'] ?? 0);
        if (!$spent)         $spent = (int)($r['vc_points_cost']  ?? 0);
        if (!$spent)         $spent = (int)($r['pts_spent_calc']  ?? 0);
        $r['points_spent'] = (int)$spent;

        // AWARD: prefer orders.points_awarded then calc from PTX (award/earn)
        $awarded = $r['ord_points_awarded'] ?? null;
        if ($awarded === '' || $awarded === null) $awarded = (int)($r['pts_awarded_calc'] ?? 0);
        if (($r['status'] ?? '') === 'cancelled') $awarded = 0;
        $r['points_awarded'] = (int)$awarded;
    }
    unset($r);

    $statusOptions    = ['completed'=>'Completed','cancelled'=>'Cancelled'];
    $payStatusOptions = ['paid'=>'paid','pending'=>'pending','unpaid'=>'unpaid','failed'=>'failed','refunded'=>'refunded','void'=>'void'];
    $methodOptions    = ['cash'=>'Cash','wallet'=>'Wallet','ewallet'=>'eWallet','toyyibpay'=>'ToyyibPay','card'=>'Card','online'=>'Online'];

    return view('counter/orders/history', [
        'rows'             => $rows,
        'from'             => $from,
        'to'               => $to,
        'status'           => $status,
        'payment_status'   => $paymentStatus,
        'method'           => $method,
        'q'                => $q,
        'statusOptions'    => $statusOptions,
        'payStatusOptions' => $payStatusOptions,
        'methodOptions'    => $methodOptions,
    ]);
}


    public function create()
    {
        $branchId = $this->currentBranchId();

        $categories = $this->categories
            ->select('id,name')
            ->where('status', 1)
            ->orderBy('name','ASC')
            ->findAll();

        $menusQ = $this->menus
            ->select('menus.id, menus.name, menus.price, menus.image_path, menus.category_id, menus.status')
            ->where('menus.status', 1)
            ->orderBy('menus.name', 'ASC');

        if ($branchId) {
            $menusQ->join('menu_branches mb', 'mb.menu_id = menus.id', 'inner')
                   ->where('mb.branch_id', $branchId)
                   ->where('mb.is_available', 1)
                   ->groupBy('menus.id');
        } else {
            $menusQ->where('1=', '0', false);
        }

        $menus = $menusQ->findAll();
        $cartAdd = session()->getFlashdata('cart_add');

        return view('counter/orders/create', [
            'title'      => 'New Counter Order',
            'categories' => $categories,
            'menus'      => $menus,
            'cartAdd'    => $cartAdd,
        ]);
    }

    public function memberLookup()
    {
        $code  = trim((string)$this->request->getGet('code'));
        $token = trim((string)$this->request->getGet('token'));

        $row = null;
        if ($token !== '') {
            $row = $this->memberships->byToken($token);
        } elseif ($code !== '') {
            $row = $this->memberships->byCode($code);
        }

        if (!$row)           return $this->response->setJSON(['ok'=>false,'error'=>'Membership not found']);
        if ((int)$row['status'] !== 1) return $this->response->setJSON(['ok'=>false,'error'=>'Membership disabled']);

        return $this->response->setJSON([
            'ok' => true,
            'user' => [
                'id'    => (int)$row['user_id'],
                'name'  => $row['user_name'] ?? ('User #'.$row['user_id']),
                'email' => $row['user_email'] ?? null,
            ],
            'membership' => [
                'id'           => (int)$row['id'],
                'card_no'      => $row['card_no'] ?? null,
                'display_code' => $row['display_code'],
                'qr_token'     => $row['qr_token'],
            ]
        ]);
    }

    public function eligibleVouchers()
    {
        $uid = (int)$this->request->getGet('user_id');
        if ($uid <= 0) {
            return $this->response->setJSON(['ok'=>false,'error'=>'Missing user_id']);
        }

        $pointsRow = model(UserPointModel::class)
            ->select('balance')->where('user_id',$uid)->first();
        $points = (int)($pointsRow['balance'] ?? 0);
        $now = date('Y-m-d H:i:s');

        $vouchers = model(VoucherModel::class)
            ->select('vouchers.*, MAX(vc.id) AS claim_id')
            ->join('voucher_claims vc',
                   "vc.voucher_id = vouchers.id AND vc.user_id = {$uid} AND vc.status = 'claimed'",
                   'left')
            ->where('vouchers.status', 1)
            ->groupStart()->where('vouchers.start_at <=', $now)->orWhere('vouchers.start_at', null)->groupEnd()
            ->groupStart()->where('vouchers.end_at >=',   $now)->orWhere('vouchers.end_at',   null)->groupEnd()
            ->groupBy('vouchers.id')
            ->orderBy('vouchers.name','ASC')
            ->findAll();

        $vm = model(VoucherMenuModel::class);
        $menuModel = model(MenuModel::class);

        $branchId = (int)(session('user.branch_id') ?? 0);

        $items = [];
        foreach ($vouchers as $v) {
            $hasClaim = !empty($v['claim_id']);
            $canClaim = ((int)$v['points_cost']) <= $points;
            if (!$hasClaim && !$canClaim) continue;

            $menuIds = $vm->select('menu_id')
                          ->where('voucher_id', (int)$v['id'])
                          ->findColumn('menu_id') ?? [];
            $menuIds = array_map('intval', $menuIds);

            $menuNames = [];
            if (!empty($menuIds)) {
                $builder = $menuModel->select('menus.id, menus.name')
                                     ->whereIn('menus.id', $menuIds)
                                     ->where('menus.status', 1);

                if ($branchId > 0) {
                    $builder->join('menu_branches mb', 'mb.menu_id = menus.id', 'inner')
                            ->where('mb.branch_id', $branchId)
                            ->where('mb.is_available', 1);
                }

                $rows = $builder->orderBy('menus.name','ASC')->findAll();
                foreach ($rows as $r) $menuNames[] = (string)$r['name'];
            }

            $items[] = [
                'id'            => (int)$v['id'],
                'code'          => $v['code'],
                'name'          => $v['name'],
                'type'          => $v['type'],
                'amount_rm'     => $v['amount_rm'],
                'percent_off'   => $v['percent_off'],
                'menu_free_qty' => (int)$v['menu_free_qty'],
                'points_cost'   => (int)$v['points_cost'],
                'claim_id'      => $hasClaim ? (int)$v['claim_id'] : null,
                'menu_ids'      => $menuIds,
                'menu_names'    => $menuNames,
            ];
        }

        return $this->response->setJSON([
            'ok'     => true,
            'points' => $points,
            'items'  => array_values($items),
        ]);
    }

    public function store()
    {
        $payload  = $this->request->getPost();
        $items    = json_decode($payload['cart_json'] ?? '[]', true) ?: [];
        if (!is_array($items) || empty($items)) {
            return redirect()->back()->with('error','Cart is empty.')->withInput();
        }

        $userId          = (int)($payload['user_id'] ?? 0) ?: null;
        $voucherId       = (int)($payload['voucher_id'] ?? 0) ?: null;
        $voucherClaimId  = (int)($payload['voucher_claim_id'] ?? 0) ?: null;

        $subtotal = 0.0;
        $lines = [];

        foreach ($items as $it) {
            $menuId = (int)($it['menu_id'] ?? 0);
            $name   = (string)($it['name']    ?? '');
            $price  = round((float)($it['price'] ?? 0), 2);
            $qty    = max(1, (int)($it['qty'] ?? 1));
            $lineSub = round($price * $qty, 2);

            $lines[] = [
                'menu_id'           => $menuId,
                'size_id'           => null,
                'sugar_id'          => null,
                'item_name'         => $name,
                'size_label'        => null,
                'sugar_label'       => null,
                'qty'               => $qty,
                'unit_price_rm'     => $price,
                'toppings_total_rm' => 0.00,
                'line_subtotal_rm'  => $lineSub,
                'line_discount_rm'  => 0.00,
                'line_total_rm'     => $lineSub,
                'created_at'        => date('Y-m-d H:i:s'),
            ];
            $subtotal += $lineSub;
        }
        $subtotal = round($subtotal, 2);

        // voucher discount
        $discount               = 0.0;
        $vType                  = $payload['voucher_type'] ?? '';
        $amountRm               = (float)($payload['voucher_amount_rm'] ?? 0);
        $percentOff             = (float)($payload['voucher_percent_off'] ?? 0);

        $metaVoucherType        = null;
        $metaVoucherAmount      = null;
        $metaVoucherPercent     = null;
        $metaVoucherFreeQty     = 0;
        $metaVoucherMenuIds     = [];

        if ($voucherId && $vType === 'amount' && $amountRm > 0) {
            $discount            = min($subtotal, round($amountRm, 2));
            $metaVoucherType     = 'amount';
            $metaVoucherAmount   = round($amountRm, 2);

        } elseif ($voucherId && $vType === 'percent' && $percentOff > 0) {
            $discount            = round($subtotal * ($percentOff / 100), 2);
            $metaVoucherType     = 'percent';
            $metaVoucherPercent  = (float)$percentOff;

        } elseif ($voucherId && $vType === 'menu') {
            $v       = model(VoucherModel::class)->find($voucherId);
            $freeQty = $v ? (int)($v['menu_free_qty'] ?? 0) : 0;

            if ($freeQty > 0) {
                $eligible = model(VoucherMenuModel::class)
                    ->select('menu_id')
                    ->where('voucher_id', $voucherId)
                    ->findColumn('menu_id') ?? [];
                $eligible = array_map('intval', $eligible);

                $remaining = $freeQty;
                foreach ($lines as $L) {
                    if ($remaining <= 0) break;
                    if (!in_array((int)$L['menu_id'], $eligible, true)) continue;
                    $unit = (float)$L['unit_price_rm'];
                    $give = min((int)$L['qty'], $remaining);
                    if ($unit > 0 && $give > 0) {
                        $discount += round($unit * $give, 2);
                        $remaining -= $give;
                    }
                }

                $metaVoucherType     = 'menu';
                $metaVoucherFreeQty  = $freeQty;
                $metaVoucherMenuIds  = $eligible;
            }
        }

        $total      = round($subtotal - $discount, 2);
        $rounded    = round($total * 20) / 20; // 0.05 rounding
        $amountPaid = round((float)($payload['amount_paid_rm'] ?? 0), 2);

        if ($amountPaid + 1e-9 < $rounded) {
            return redirect()->back()
                ->with('error', 'Amount paid (RM ' . number_format($amountPaid, 2) . ') is less than total due (RM ' . number_format($rounded, 2) . ').')
                ->withInput();
        }

        $change = max(0, round($amountPaid - $rounded, 2));

        $branchId = $this->currentBranchId();
        if (!$branchId) {
            return redirect()->back()->with('error','Your user has no branch assigned.')->withInput();
        }

        $orderNo = $this->reserveOrderNo($branchId);

        $db = $this->db();
        $db->transException(true);
        $db->transBegin();

        try {
            $prefix  = 'C';
            $queueNo = $this->hasField('orders','queue_no') ? $this->nextQueueNo($branchId, $prefix) : null;

            $insert = [
                'order_no'         => $orderNo,
                'source'           => 'counter',
                'user_id'          => $userId,
                'branch_id'        => $branchId,
                'staff_id'         => (int)(session('user.id') ?? 0) ?: null,
                'status'           => 'confirmed',
                'payment_method'   => 'cash',
                'payment_status'   => 'paid',
                'subtotal_rm'      => $subtotal,
                'discount_rm'      => ($discount !== 0.0) ? $discount : null,
                'total_rm'         => $rounded,
                'voucher_id'       => $voucherId ?: null,
                'voucher_claim_id' => $voucherClaimId ?: null,
                'paid_at'          => date('Y-m-d H:i:s'),
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s'),
            ];
            if ($queueNo !== null) $insert['queue_no'] = $queueNo;

            if (!empty($metaVoucherMenuIds)) {
                if ($this->hasField('orders','voucher_menu_ids')) {
                    $insert['voucher_menu_ids'] = json_encode(array_values($metaVoucherMenuIds));
                } elseif ($this->hasField('orders','voucher_menu_ids_json')) {
                    $insert['voucher_menu_ids_json'] = json_encode(array_values($metaVoucherMenuIds));
                } elseif ($this->hasField('orders','voucher_menu_ids_csv')) {
                    $insert['voucher_menu_ids_csv'] = implode(',', array_map('intval', $metaVoucherMenuIds));
                }
            }
            if ($this->hasField('orders','voucher_type'))         $insert['voucher_type']        = $metaVoucherType;
            if ($this->hasField('orders','voucher_amount_rm'))    $insert['voucher_amount_rm']   = $metaVoucherAmount;
            if ($this->hasField('orders','voucher_percent_off'))  $insert['voucher_percent_off'] = $metaVoucherPercent;
            if ($this->hasField('orders','voucher_free_qty'))     $insert['voucher_free_qty']    = $metaVoucherFreeQty ?: null;
            if ($this->hasField('orders','amount_paid_rm'))       $insert['amount_paid_rm']      = $amountPaid ?: null;
            if ($this->hasField('orders','change_rm'))            $insert['change_rm']           = $change ?: null;

            $orderId = (int)$this->orders->insert($insert, true);

            foreach ($lines as $L) {
                $L['order_id'] = $orderId;
                $this->items->insert($L);
            }

            $this->insertStatusLog($orderId, 'confirmed', 'Counter sale (cash)');

            if ($this->hasTable('payments')) {
                $this->payments->insert([
                    'user_id'        => $userId,
                    'channel'        => 'cash',
                    'amount'         => $rounded,
                    'status'         => 'paid',
                    'reference_type' => 'order',
                    'reference_id'   => $orderId,
                    'description'    => 'Paid RM '.number_format($amountPaid,2).' | Change RM '.number_format($change,2),
                    'created_at'     => date('Y-m-d H:i:s'),
                ]);
            }

            // Do NOT touch points here. Only on complete/cancel.
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Save failed: '.$e->getMessage())->withInput();
        }

        return redirect()->to(site_url('counter/orders/'))
                         ->with('success','Order saved.');
    }

    public function updateStatus($id)
    {
        $db = $this->db();
        try {
            $id    = (int) $id;
            $order = $this->orders->find($id);
            if (!$order) {
                return $this->response->setJSON([
                    'ok' => false, 'error' => 'Order not found', 'csrf' => $this->csrfPack()
                ])->setStatusCode(404);
            }

            $branchId = $this->currentBranchId();
            if ($branchId && (int)$order['branch_id'] !== $branchId) {
                return $this->response->setJSON([
                    'ok' => false, 'error' => 'Forbidden for this branch', 'csrf' => $this->csrfPack()
                ])->setStatusCode(403);
            }

            $mode   = (string)($this->request->getPost('mode') ?? 'next');
            $target = (string)$this->request->getPost('status');

            $cur  = $order['status'];
            $flow = $this->flow;
            if ($mode === 'set' && $target && in_array($target, array_merge($flow,['cancelled']), true)) {
                $new = $target;
            } else {
                $idx = array_search($cur, $flow, true);
                $new = $flow[min(($idx === false ? 0 : $idx + 1), count($flow) - 1)];
            }

            if ($new === $cur) {
                return $this->response->setJSON(['ok'=>true,'status'=>$cur,'csrf'=>$this->csrfPack()]);
            }

            $db->transStart();

            if ($new === 'cancelled') {
                if ($cur === 'completed') {
                    $db->transComplete();
                    return $this->response->setJSON([
                        'ok'=>false,'error'=>'Completed orders cannot be cancelled.','csrf'=>$this->csrfPack()
                    ])->setStatusCode(400);
                }

                $this->orders->update($id, [
                    'status'         => 'cancelled',
                    'payment_status' => 'refunded',
                    'updated_at'     => date('Y-m-d H:i:s'),
                ]);

                // NEW: always ensure redeem+adjust pair exists for audit on cancel (if voucher present)
                $this->refundRedeemOnCancel($order);

                $this->insertRefundPayment($order, $id);

                // Reverse awarded points (if any were pre-written)
                if ($this->hasTable('user_points')) {
                    $awarded = (int) ($order['points_awarded'] ?? 0);
                    if ($awarded > 0 && (int)$order['user_id'] > 0) {
                        $db->query(
                            "INSERT INTO user_points (user_id, balance, updated_at)
                             VALUES (?, ?, NOW())
                             ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance), updated_at = NOW()",
                            [(int)$order['user_id'], 0 - $awarded]
                        );

                        if ($this->hasTable('point_transactions') && $this->ptx) {
                            $this->ptx->insert([
                                'user_id'        => (int)$order['user_id'],
                                'policy_id'      => null,
                                'type'           => 'adjust',
                                'points'         => 0 - $awarded,
                                'amount'         => (float)($order['total_rm'] ?? 0),
                                'reference_type' => 'order',
                                'reference_id'   => $id,
                                'expires_at'     => null,
                                'meta'           => json_encode(['reason'=>'cancel_refund']),
                                'created_at'     => date('Y-m-d H:i:s'),
                            ]);
                        }
                        if ($this->hasField('orders','points_awarded')) {
                            $this->orders->update($id, ['points_awarded' => 0]);
                        }
                    }
                }

                $this->insertStatusLog($id, 'cancelled', 'Order cancelled & refunded');
                $db->transComplete();

                return $this->response->setJSON([
                    'ok'=>true,'status'=>'cancelled','csrf'=>$this->csrfPack()
                ]);
            }

            // Forward transition
            $this->orders->update($id, [
                'status'     => $new,
                'updated_at' => date('Y-m-d H:i:s'),
                'paid_at'    => $order['paid_at'] ?: ($new === 'completed' ? date('Y-m-d H:i:s') : $order['paid_at']),
            ]);

            if ($new === 'completed') {
                $order = $this->orders->find($id); // refresh
                $this->finalizeCompletionLoyalty($order);
            }

            $this->insertStatusLog($id, $new, 'Status changed by counter');
            $db->transComplete();

            return $this->response->setJSON([
                'ok'=>true,'status'=>$new,'csrf'=>$this->csrfPack()
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'updateStatus error: {msg}', ['msg'=>$e->getMessage()]);
            return $this->response->setJSON([
                'ok'=>false,'error'=>$e->getMessage(),'csrf'=>$this->csrfPack()
            ])->setStatusCode(500);
        }
    }

    public function options($id)
    {
        $id   = (int) $id;
        $menu = $this->menus->find($id);
        if (!$menu || (int)($menu['status'] ?? 0) !== 1) {
            return $this->response->setJSON(['ok'=>false,'error'=>'Menu not found or inactive']);
        }

        $db = $this->db();
        $sizes = $sugars = $toppings = [];

        if ($this->hasTable('menu_sizes')) {
            $cols = array_map('strtolower', $db->getFieldNames('menu_sizes') ?: []);
            $hasPrice = in_array('price', $cols, true);
            $orderCol = in_array('sort_order', $cols, true) ? 'sort_order' :
                        (in_array('sort',$cols,true) ? 'sort' :
                        (in_array('label',$cols,true) ? 'label' : 'id'));

            $rows = $db->table('menu_sizes')
                ->where('menu_id', $id)->where('status', 1)
                ->orderBy($orderCol, 'ASC')
                ->get()->getResultArray();

            $base = (float)($menu['price'] ?? 0);
            foreach ($rows as $r) {
                $abs = $hasPrice ? (float)($r['price'] ?? $base) : $base;
                $sizes[] = [
                    'id'           => (int)$r['id'],
                    'label'        => (string)($r['label'] ?? ''),
                    'price'        => round($abs, 2),
                    'price_delta'  => round($abs - $base, 2),
                ];
            }
        }

        if ($this->hasTable('sugar_levels')) {
            $cols = array_map('strtolower', $db->getFieldNames('sugar_levels') ?: []);
            $orderCol = in_array('sort_order',$cols,true) ? 'sort_order' :
                        (in_array('sort',$cols,true) ? 'sort' :
                        (in_array('percent',$cols,true) ? 'percent' :
                        (in_array('label',$cols,true) ? 'label' : 'id')));

            $rows = $db->table('sugar_levels')
                ->select('id,label')->where('status',1)
                ->orderBy($orderCol,'ASC')->get()->getResultArray();
            foreach ($rows as $r) $sugars[] = ['id'=>(int)$r['id'], 'label'=>(string)($r['label'] ?? '')];
        }

        if ($this->hasTable('menu_toppings') && $this->hasTable('toppings')) {
            $rows = $db->query(
                "SELECT t.id, t.name, t.price
                   FROM menu_toppings mt
                   JOIN toppings t ON t.id = mt.topping_id
                  WHERE mt.menu_id = ? AND mt.status = 1 AND t.status = 1
                  ORDER BY t.name ASC",
                [$id]
            )->getResultArray();
            foreach ($rows as $r) {
                $toppings[] = [
                    'id'    => (int)$r['id'],
                    'name'  => (string)($r['name'] ?? ''),
                    'price' => (float)($r['price'] ?? 0),
                ];
            }
        }

        return $this->response->setJSON([
            'ok'       => true,
            'menu'     => ['id'=>$id,'name'=>$menu['name'] ?? '','base_price'=>(float)($menu['price'] ?? 0)],
            'sizes'    => $sizes,
            'sugars'   => $sugars,
            'toppings' => $toppings,
        ]);
    }

    public function customize($id)
    {
        $id = (int)$id;
        $menu = $this->menus->find($id);
        if (!$menu || (int)($menu['status'] ?? 0) !== 1) {
            return redirect()->to(site_url('counter/orders/create'))
                ->with('error', 'Menu not found or inactive.');
        }

        $db = $this->db();

        $sizes = $sugars = $toppings = [];

        if ($this->hasTable('menu_sizes')) {
            $cols = array_map('strtolower', $db->getFieldNames('menu_sizes') ?: []);
            $orderCol = in_array('sort_order',$cols,true) ? 'sort_order' :
                        (in_array('sort',$cols,true) ? 'sort' :
                        (in_array('label',$cols,true) ? 'label' : 'id'));

            $sizes = $db->table('menu_sizes')
                ->where('menu_id', $id)->where('status', 1)
                ->orderBy($orderCol, 'ASC')
                ->get()->getResultArray();
        }

        if ($this->hasTable('sugar_levels')) {
            $cols = array_map('strtolower', $db->getFieldNames('sugar_levels') ?: []);
            $orderCol = in_array('sort_order',$cols,true) ? 'sort_order' :
                        (in_array('sort',$cols,true) ? 'sort' :
                        (in_array('percent',$cols,true) ? 'percent' :
                        (in_array('label',$cols,true) ? 'label' : 'id')));

            $sugars = $db->table('sugar_levels')
                ->where('status', 1)
                ->orderBy($orderCol, 'ASC')
                ->get()->getResultArray();
        }

        if ($this->hasTable('menu_toppings') && $this->hasTable('toppings')) {
            $toppings = $db->query(
                "SELECT t.id, t.name, t.price
                   FROM menu_toppings mt
                   JOIN toppings t ON t.id = mt.topping_id
                  WHERE mt.menu_id = ? AND mt.status = 1 AND t.status = 1
                  ORDER BY t.name ASC",
                [$id]
            )->getResultArray();
        }

        if ($this->request->getMethod() === 'post') {
            $qty     = max(1, (int)$this->request->getPost('qty'));
            $note    = trim((string)$this->request->getPost('note'));
            $sizeId  = (int)$this->request->getPost('size_id');
            $sugarId = (int)$this->request->getPost('sugar_id');
            $topIds  = (array)$this->request->getPost('toppings');

            $basePrice = (float)($menu['price'] ?? 0);
            $price     = $basePrice;

            $sz = null;
            if ($sizeId && $this->hasTable('menu_sizes')) {
                $sz = $db->table('menu_sizes')->where('id', $sizeId)->get()->getFirstRow('array');
                if ($sz) {
                    if (array_key_exists('price', $sz)) {
                        $price = (float)$sz['price'];
                    } elseif (array_key_exists('price_delta', $sz)) {
                        $price = $basePrice + (float)$sz['price_delta'];
                    }
                }
            }

            $topsChosen = [];
            $topsTotal  = 0.0;
            if (!empty($topIds) && $this->hasTable('toppings')) {
                $ids  = array_map('intval', $topIds);
                $in   = implode(',', $ids);
                $rows = $db->query("SELECT id, name, price FROM toppings WHERE id IN ($in)")->getResultArray();
                foreach ($rows as $t) {
                    $topsChosen[] = $t['name'];
                    $topsTotal   += (float)$t['price'];
                }
            }
            $price = round($price + $topsTotal, 2);

            $display = $menu['name'];
            if ($sz && isset($sz['label'])) $display .= ' ('.$sz['label'].')';
            if ($sugarId && $this->hasTable('sugar_levels')) {
                $sg = $db->table('sugar_levels')->where('id', $sugarId)->get()->getFirstRow('array');
                if ($sg && isset($sg['label'])) $display .= ' • '.$sg['label'];
            }
            if ($topsChosen) $display .= ' • +'.implode(', ', $topsChosen);

            session()->setFlashdata('cart_add', [
                'menu_id' => $id,
                'name'    => $display,
                'price'   => $price,
                'qty'     => $qty,
                'note'    => $note ?: null,
            ]);

            return redirect()->to(site_url('counter/orders/create'))
                ->with('success', 'Customized item added to cart.');
        }

        return view('counter/orders/customize', [
            'menu'     => $menu,
            'sizes'    => $sizes,
            'sugars'   => $sugars,
            'toppings' => $toppings,
        ]);
    }

    public function printCustomer($id)
    {
        $id = (int) $id;

        $order = $this->orders
            ->select('orders.*,
                      b.name AS branch_name, b.address, b.phone,
                      u.name AS customer_name,
                      v.code AS voucher_code, v.name AS voucher_name,
                      v.type AS voucher_type, 
                      v.amount_rm AS voucher_amount_rm,
                      v.percent_off AS voucher_percent_off,
                      v.menu_free_qty AS voucher_free_qty')
            ->join('branches b','b.id=orders.branch_id','left')
            ->join('users u','u.id=orders.user_id','left')
            ->join('vouchers v','v.id=orders.voucher_id','left')
            ->find($id);

        if (!$order) return redirect()->to(site_url('counter/orders'))->with('error','Order not found');

        $items = $this->items
            ->select('order_items.*, m.name AS menu_name')
            ->join('menus m','m.id = order_items.menu_id','left')
            ->where('order_id', $id)
            ->findAll();

        $isRefund = ($order['status']==='cancelled' || $order['payment_status']==='refunded');

        return view('counter/orders/print_customer', [
            'order'    => $order,
            'items'    => $items,
            'isRefund' => $isRefund,
        ]);
    }

    public function printKitchen($id)
    {
        $order = $this->orders
            ->select('orders.*, b.name AS branch_name')
            ->join('branches b','b.id=orders.branch_id','left')
            ->find((int)$id);

        if (!$order) return redirect()->to(site_url('counter/orders'))->with('error','Order not found');

        $items = $this->items->where('order_id',$id)->findAll();

        return view('counter/orders/print_kitchen', [
            'order' => $order,
            'items' => $items,
        ]);
    }
}