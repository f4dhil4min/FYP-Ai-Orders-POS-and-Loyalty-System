<?php
declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\OrderModel;
use App\Models\OrderItemModel;
use App\Models\WalletModel;
use App\Models\VoucherModel;
use App\Models\VoucherClaimModel;
use App\Models\VoucherMenuModel;
use App\Models\UserPointModel;
use App\Models\PointTransactionModel;
use App\Models\PointsPolicyModel;
use Config\Database;

class OrderCheckoutController extends BaseController
{
    protected OrderModel $orders;
    protected OrderItemModel $items;
    protected WalletModel $wallets;
    protected VoucherModel $vouchers;
    protected VoucherClaimModel $voucherClaims;
    protected VoucherMenuModel $voucherMenus;

    // optional (guard with tableExists)
    protected ?UserPointModel $userPoints = null;
    protected ?PointTransactionModel $ptx = null;
    protected ?PointsPolicyModel $policies = null;

    public function __construct()
    {
        $this->orders        = new OrderModel();
        $this->items         = new OrderItemModel();
        $this->wallets       = new WalletModel();
        $this->vouchers      = new VoucherModel();
        $this->voucherClaims = new VoucherClaimModel();
        $this->voucherMenus  = new VoucherMenuModel();

        $db = Database::connect();
        try {
            if ($db->tableExists('user_points'))        $this->userPoints = new UserPointModel();
            if ($db->tableExists('point_transactions')) $this->ptx        = new PointTransactionModel();
            if ($db->tableExists('points_policies'))    $this->policies   = new PointsPolicyModel();
        } catch (\Throwable $e) { /* ignore */ }
    }

    public function index()
    {
        return redirect()->to(site_url('app/cart'));
    }

    /* ---------------- schema helpers ---------------- */

    private function db() { return Database::connect(); }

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

    private function cols(string $t): array
    {
        try { return array_map('strtolower', $this->db()->getFieldNames($t) ?: []); }
        catch (\Throwable) { return [];
        }
    }

    private function ptxCols(): array
    {
        try { return array_map('strtolower', $this->db()->getFieldNames('point_transactions') ?: []); }
        catch (\Throwable) { return [];
        }
    }

    /**
     * Some databases have a strict ENUM for point_transactions.type.
     * This inserts with preferred type, and if it fails, falls back to a safe alternative.
     */
    private function insertPtxSafe(array $baseRow, array $preferredTypes): void
    {
        if (!$this->ptx || !$this->hasTable('point_transactions')) return;

        $db     = $this->db();
        $ptCols = $this->ptxCols();

        // keep only existing cols (avoid unknown columns on some schemas)
        $row = [];
        foreach ($baseRow as $k => $v) {
            if (in_array(strtolower($k), $ptCols, true)) $row[$k] = $v;
        }

        $types = array_values(array_unique(array_map('strtolower', $preferredTypes)));
        // last-resort fallbacks
        foreach (['earn'] as $fallback) {
            if (!in_array($fallback, $types, true)) $types[] = $fallback;
        }

        foreach ($types as $t) {
            $row['type'] = $t;
            $ok = $db->table('point_transactions')->insert($row);
            $err = $db->error();
            if ($ok && (($err['code'] ?? 0) === 0)) return;
        }
        $err = $db->error();
        throw new \RuntimeException('Failed to write point transaction ('.$err['code'].'): '.$err['message']);
    }

    /* ---------------- business helpers ---------------- */

    private function currentBranchId(): int
    {
        return (int) ($this->request->getPost('branch_id') ?? (session('pickup_branch_id') ?? 0));
    }

    private function branchCodeFor(int $branchId): string
    {
        if (!$this->hasTable('branches') || !$branchId) return 'UNK';
        $r = $this->db()->table('branches')->select('code')->where('id', $branchId)->get()->getFirstRow('array');
        $code = strtoupper(preg_replace('~[^A-Z0-9]~', '', (string)($r['code'] ?? 'UNK')));
        return $code ?: 'UNK';
    }

    /** Reserve: ORD-<BRANCH>-<YYYYMMDD>-NNN (uses order_counters.seq when available) */
    private function reserveOrderNo(int $branchId): string
    {
        $db   = $this->db();
        $code = $this->branchCodeFor($branchId);
        $ymd  = date('Ymd');

        $has = $this->hasTable('order_counters')
            && $this->hasField('order_counters','branch_code')
            && $this->hasField('order_counters','ymd')
            && $this->hasField('order_counters','seq');

        if ($has) {
            $db->query(
                "INSERT INTO order_counters (branch_code, ymd, seq, created_at, updated_at)
                 VALUES (?, ?, 1, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE seq = LAST_INSERT_ID(seq + 1), updated_at = NOW()",
                 [$code, $ymd]
            );
            $seqRow = $db->query("SELECT LAST_INSERT_ID() AS seq")->getRow();
            $seq    = (int)($seqRow->seq ?? 1);
        } else {
            $row = $db->query(
                "SELECT COALESCE(MAX(CAST(RIGHT(order_no,3) AS UNSIGNED)),0)+1 AS seq
                   FROM orders WHERE branch_id=? AND DATE(created_at)=CURDATE()",
                [$branchId]
            )->getRow();
            $seq = (int)($row->seq ?? 1);
        }

        return sprintf('ORD-%s-%s-%03d', $code, $ymd, $seq);
    }

    /** Per-branch, per-day queue number; only used if orders.queue_no exists. */
    private function nextQueueNo(int $branchId): int
    {
        $db = $this->db();
        if (!$this->hasField('orders','queue_no')) return 0;

        $today    = date('Y-m-d 00:00:00');
        $tomorrow = date('Y-m-d 00:00:00', strtotime('+1 day'));

        // try FOR UPDATE (inside our transaction)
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

    private function insertStatusLog(int $orderId, string $status, string $note = ''): void
    {
        if (!$this->hasTable('order_status_logs')) return;
        $row = ['order_id'=>$orderId, 'status'=>$status];
        if ($this->hasField('order_status_logs','note'))       $row['note']       = $note;
        if ($this->hasField('order_status_logs','staff_id'))   $row['staff_id']   = null;
        if ($this->hasField('order_status_logs','created_at')) $row['created_at'] = date('Y-m-d H:i:s');
        if ($this->hasField('order_status_logs','updated_at')) $row['updated_at'] = date('Y-m-d H:i:s');
        $this->db()->table('order_status_logs')->insert($row);
    }

    private function parseItems(string $json): array
    {
        $items = [];
        try { $arr = json_decode($json, true, flags: JSON_THROW_ON_ERROR); }
        catch (\Throwable) { $arr = []; }

        if (!is_array($arr)) return [];

        foreach ($arr as $it) {
            $qty = (int)($it['qty'] ?? 0); if ($qty <= 0) continue;

            // find a reasonable unit price key
            $unit = 0.0;
            foreach (['unit_price','unitPrice','price','price_rm','branch_price','final_price','amount'] as $k) {
                if (isset($it[$k]) && (float)$it[$k] > 0) { $unit = (float)$it[$k]; break; }
            }
            if ($unit <= 0) continue;

            $menuId = (int)($it['menu_id'] ?? $it['menuId'] ?? 0);
            $name   = trim((string)($it['name'] ?? 'Item'));
            $opts   = trim((string)($it['options'] ?? ''));

            $items[] = [
                '__menuId' => $menuId,
                'qty'      => $qty,
                'name'     => $name,
                'options'  => $opts,
                '__unit'   => round($unit, 2),
            ];
        }
        return $items;
    }

    /** Merge identical cart lines (same menu, same unit price, same name+options) */
    private function mergeItems(array $items): array
    {
        $map = [];
        foreach ($items as $it) {
            $menuId = (int)($it['__menuId'] ?? 0);
            $unit   = number_format((float)($it['__unit'] ?? 0), 2, '.', '');
            $name   = strtolower(trim((string)($it['name'] ?? '')));
            $opts   = strtolower(trim((string)($it['options'] ?? '')));
            $key    = $menuId . '|' . $unit . '|' . $name . '|' . $opts;

            if (!isset($map[$key])) {
                $map[$key] = $it;
                $map[$key]['qty'] = (int)($it['qty'] ?? 0);
            } else {
                $map[$key]['qty'] = (int)$map[$key]['qty'] + (int)($it['qty'] ?? 0);
            }
        }
        return array_values(array_filter($map, static fn($r) => (int)($r['qty'] ?? 0) > 0));
    }

    /** Compute voucher discount (amount / percent / menu free qty) */
    private function computeVoucherDiscount(array $items, ?array $voucherRow): array
    {
        $meta = [
            'type'      => null,
            'amount_rm' => null,
            'percent'   => null,
            'free_qty'  => 0,
            'menu_ids'  => [],
        ];
        if (!$voucherRow) return [0.00, $meta];

        // basic validity: status + window
        $now = date('Y-m-d H:i:s');
        $statusOk = ((int)($voucherRow['status'] ?? 1) === 1);
        $startOk  = empty($voucherRow['start_at']) || (strcmp((string)$voucherRow['start_at'], $now) <= 0);
        $endOk    = empty($voucherRow['end_at'])   || (strcmp((string)$voucherRow['end_at'],   $now) >= 0);
        if (!$statusOk || !$startOk || !$endOk) return [0.00, $meta];

        $type = (string)($voucherRow['type'] ?? '');
        $meta['type'] = $type;

        // subtotal from items
        $subtotal = 0.0;
        foreach ($items as $it) $subtotal += $it['qty'] * $it['__unit'];
        $subtotal = round($subtotal, 2);

        if ($type === 'amount') {
            $amt = (float)($voucherRow['amount_rm'] ?? 0);
            $d = max(0.0, min($subtotal, round($amt, 2)));
            $meta['amount_rm'] = $d > 0 ? round($amt, 2) : null;
            return [$d, $meta];

        } elseif ($type === 'percent') {
            $pct = (float)($voucherRow['percent_off'] ?? 0);
            $d = ($pct > 0) ? round($subtotal * ($pct / 100), 2) : 0.0;
            $d = max(0.0, min($subtotal, $d));
            $meta['percent'] = $pct > 0 ? $pct : null;
            return [$d, $meta];

        } elseif ($type === 'menu') {
            // free N items among eligible menus (choose priciest first to maximize benefit)
            $freeQty = (int)($voucherRow['menu_free_qty'] ?? 0);
            if ($freeQty <= 0) return [0.00, $meta];

            $eligible = $this->voucherMenus
                ->select('menu_id')
                ->where('voucher_id', (int)$voucherRow['id'])
                ->findColumn('menu_id') ?? [];
            $eligible = array_map('intval', $eligible);
            $meta['free_qty'] = $freeQty;
            $meta['menu_ids'] = $eligible;

            if (empty($eligible)) return [0.00, $meta];

            // gather unit prices for every eligible unit in cart
            $units = [];
            foreach ($items as $it) {
                if (!in_array((int)$it['__menuId'], $eligible, true)) continue;
                $qty = max(0, (int)$it['qty']);
                for ($i=0; $i<$qty; $i++) $units[] = (float)$it['__unit'];
            }
            if (empty($units)) return [0.00, $meta];

            rsort($units); // highest first
            $take = array_slice($units, 0, $freeQty);
            $d = round(array_sum($take), 2);
            $d = max(0.0, min($subtotal, $d));
            return [$d, $meta];
        }

        return [0.00, $meta];
    }

    /** POST /app/checkout */
    public function checkout()
    {
        $uid = (int) (session('user_id') ?? 0);
        if ($uid <= 0) {
            session()->set('redirect_after_login', site_url('app/cart'));
            return redirect()->to(site_url('app/login'));
        }

        $db       = $this->db();
        $branchId = $this->currentBranchId();
        if ($branchId <= 0) {
            return redirect()->to(site_url('app/pickup-store'))->with('error','Please select a pickup store.');
        }

        $items = $this->parseItems((string)$this->request->getPost('items_json'));
        $items = $this->mergeItems($items); // <-- ensure no duplicated lines
        if (empty($items)) {
            return redirect()->back()->with('error','Your cart is empty.')->withInput();
        }

        // ---------- Voucher inputs / resolution ----------
        $postedClaimId = (int)($this->request->getPost('voucher_claim_id') ?? 0);
        $voucherIdIn   = (int)($this->request->getPost('voucher_id') ?? 0);
        $voucherCodeIn = strtoupper(trim((string)$this->request->getPost('voucher_code')));

        $voucherId      = null;
        $voucherCode    = null;
        $voucherClaimId = null;
        $pointsSpent    = 0;     // will be written to orders.points_spent
        $willAutoClaim  = false; // no claim yet -> create & deduct
        $autoPointsCost = 0;     // points cost for auto-claim path

        // load voucher
        $voucherRow = null;
        if ($voucherIdIn > 0) {
            $voucherRow = $this->vouchers->find($voucherIdIn);
        } elseif ($voucherCodeIn !== '') {
            $voucherRow = $this->vouchers->where('code',$voucherCodeIn)->first();
        }
        if ($voucherRow) {
            $voucherId   = (int)$voucherRow['id'];
            $voucherCode = (string)($voucherRow['code'] ?? $voucherCodeIn);
        }

        // resolve claim (if provided/exists)
        if ($postedClaimId > 0) {
            $vc = $this->voucherClaims->where('id',$postedClaimId)->where('user_id',$uid)->first();
            if ($vc) {
                $voucherClaimId = (int)$vc['id'];
                if (!$voucherId) { $voucherId = (int)($vc['voucher_id'] ?? 0); }
                $pointsSpent = (int)($vc['points_spent'] ?? 0);
                if ($pointsSpent <= 0) $pointsSpent = (int)($vc['points_cost'] ?? 0);
            }
        }
        if (!$voucherClaimId && $voucherId) {
            $vc = $this->voucherClaims
                ->where('voucher_id',$voucherId)
                ->where('user_id',$uid)
                ->where('status','claimed')
                ->orderBy('id','DESC')->first();
            if ($vc) {
                $voucherClaimId = (int)$vc['id'];
                $pointsSpent = (int)($vc['points_spent'] ?? 0);
                if ($pointsSpent <= 0) $pointsSpent = (int)($vc['points_cost'] ?? 0);
            }
        }
        if (!$voucherClaimId && $voucherRow) {
            $pc = (int)($voucherRow['points_cost'] ?? 0);
            if ($pc > 0) {
                $willAutoClaim  = true;
                $autoPointsCost = $pc;
                $pointsSpent    = $pc; // show on order now
            }
        }

        // ---------- Subtotal ----------
        $subtotal = 0.0;
        foreach ($items as $it) $subtotal += $it['qty'] * $it['__unit'];
        $subtotal = round($subtotal, 2);

        // ---------- Voucher discount ----------
        [$discount, $vmeta] = $this->computeVoucherDiscount($items, $voucherRow);
        $discount = max(0.0, min($subtotal, $discount));

        // ---------- Totals (wallet) ----------
        $preTotal = max(0.0, round($subtotal - $discount, 2));
        $rounding = 0.00; // wallet: no 0.05 rounding
        $total    = $preTotal;

        if ($total <= 0) {
            return redirect()->back()->with('error','Cart total must be greater than zero.')->withInput();
        }

        // Pickup extras
        $pickupLabel = trim((string)$this->request->getPost('pickup_time'));
        $pickupAt = null;
        if ($pickupLabel && strtoupper($pickupLabel) !== 'ASAP') {
            $ts = strtotime(date('Y-m-d') . ' ' . $pickupLabel);
            if ($ts) $pickupAt = date('Y-m-d H:i:s', $ts);
        }
        $pickupName  = trim((string)$this->request->getPost('pickup_name'));
        $pickupPhone = trim((string)$this->request->getPost('pickup_phone'));
        $note        = trim((string)$this->request->getPost('note'));

        // points policy (for value display only)
        $redeemValue = 0.01;
        if ($this->policies) {
            $pol = method_exists($this->policies,'activePolicy')
                ? $this->policies->activePolicy()
                : $this->policies->where('status',1)->orderBy('id','DESC')->first();
            if ($pol) $redeemValue = (float)($pol['redeem_value'] ?? 0.01);
        }
        $pointsValueRm = $pointsSpent > 0 ? round($pointsSpent * $redeemValue, 2) : null;

        $now = date('Y-m-d H:i:s');

        $db->transBegin();
        try {
            // 1) Wallet debit (atomic)
            $wallet  = $this->wallets->getOrCreateByUser($uid);
            $balance = (float)($wallet['balance'] ?? 0.0);
            if ($total > $balance + 1e-6) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Insufficient wallet balance. Please top up.');
            }
            $ok = $db->query(
                "UPDATE wallets SET balance = balance - ? WHERE user_id = ? AND balance >= ?",
                [$total, $uid, $total]
            );
            if (!$ok || $db->affectedRows() !== 1) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Wallet update failed. Please try again.');
            }

            // 2) Reserve order number
            $orderNo = $this->reserveOrderNo($branchId);

            // 2.1 Optional queue number (only if column exists)
            $queueNo     = $this->hasField('orders','queue_no') ? $this->nextQueueNo($branchId) : 0;
            $queuePrefix = $this->hasField('orders','queue_prefix') ? 'C' : null;

            // Optional idempotency key if column exists
            $idemKey = null;
            if ($this->hasField('orders','idempotency_key')) {
                try { $idemKey = bin2hex(random_bytes(16)); } catch (\Throwable) { $idemKey = uniqid('idem_', true); }
            }

            // 3) Insert order header (includes discount + points_spent)
            $order = [
                'order_no'          => $orderNo,
                'source'            => 'mobile',
                'user_id'           => $uid,
                'branch_id'         => $branchId,
                'status'            => 'confirmed',
                'payment_method'    => 'wallet',
                'payment_status'    => 'paid',
                'paid_at'           => $now,
                'subtotal_rm'       => $subtotal,
                'discount_rm'       => ($discount > 0 ? $discount : null),
                'rounding_rm'       => $rounding ?: null,
                'total_rm'          => $total,
                'voucher_id'        => $voucherId ?: null,
                'voucher_claim_id'  => $voucherClaimId ?: null,
                'voucher_code'      => $voucherId && $voucherCode ? $voucherCode : null,
                'pickup_name'       => $pickupName ?: (string)(session('user.name')  ?? ''),
                'pickup_phone'      => $pickupPhone ?: (string)(session('user.phone') ?? ''),
                'pickup_at'         => $pickupAt,
                'pickup_time_label' => $pickupLabel ?: 'ASAP',
                'note'              => $note ?: null,
                'points_spent'      => $pointsSpent ?: null,
                'points_value_rm'   => $pointsValueRm,
                'created_at'        => $now,
                'updated_at'        => $now,
            ];
            if ($queueNo > 0)             $order['queue_no']        = $queueNo;
            if ($queuePrefix !== null)    $order['queue_prefix']    = $queuePrefix;
            if ($idemKey !== null)        $order['idempotency_key'] = $idemKey;

            if ($this->hasField('orders','voucher_type'))         $order['voucher_type']        = $vmeta['type'];
            if ($this->hasField('orders','voucher_amount_rm'))    $order['voucher_amount_rm']   = $vmeta['amount_rm'];
            if ($this->hasField('orders','voucher_percent_off'))  $order['voucher_percent_off'] = $vmeta['percent'];
            if ($this->hasField('orders','voucher_free_qty'))     $order['voucher_free_qty']    = $vmeta['free_qty'] ?: null;
            if (!empty($vmeta['menu_ids'])) {
                if ($this->hasField('orders','voucher_menu_ids'))          $order['voucher_menu_ids']       = json_encode(array_values($vmeta['menu_ids']));
                elseif ($this->hasField('orders','voucher_menu_ids_json')) $order['voucher_menu_ids_json']  = json_encode(array_values($vmeta['menu_ids']));
                elseif ($this->hasField('orders','voucher_menu_ids_csv'))  $order['voucher_menu_ids_csv']   = implode(',', array_map('intval', $vmeta['menu_ids']));
            }

            $orderId = (int)$this->orders->insert($order, true);
            if (!$orderId) throw new \RuntimeException('Order insert failed');

            // 4) Insert order_items
            $oiCols = $this->cols('order_items');
            $tbl    = $db->table('order_items');

            foreach ($items as $it) {
                $qty   = (int)$it['qty'];
                $unit  = (float)$it['__unit'];
                $name  = (string)$it['name'];
                $opts  = trim((string)$it['options']);
                $menuId= (int)$it['__menuId'];

                $nameSnap = $opts ? ($name.' • '.$opts) : $name;
                $line     = round($unit * $qty, 2);

                $row = ['order_id'=>$orderId];

                if (in_array('menu_id', $oiCols, true) && $menuId>0) $row['menu_id']=$menuId;
                if (in_array('item_name', $oiCols, true))            $row['item_name'] = $nameSnap;
                elseif (in_array('name', $oiCols, true))             $row['name']      = $nameSnap;
                elseif (in_array('name_snap', $oiCols, true))        $row['name_snap'] = $nameSnap;

                if (in_array('unit_price_rm', $oiCols, true))      $row['unit_price_rm'] = $unit;
                elseif (in_array('unit_price', $oiCols, true))     $row['unit_price']    = $unit;
                elseif (in_array('price_snap', $oiCols, true))     $row['price_snap']    = $unit;

                if (in_array('qty', $oiCols, true))                $row['qty'] = $qty;
                if (in_array('toppings_total_rm', $oiCols, true))  $row['toppings_total_rm'] = 0.00;
                if (in_array('line_subtotal_rm', $oiCols, true))   $row['line_subtotal_rm'] = $line;
                if (in_array('line_discount_rm', $oiCols, true))   $row['line_discount_rm'] = 0.00;
                if (in_array('line_total_rm', $oiCols, true))      $row['line_total_rm']    = $line;
                if (!in_array('line_total_rm', $oiCols, true) && in_array('total_rm',$oiCols,true)) {
                    $row['total_rm'] = $line;
                }

                if (in_array('created_at',$oiCols,true)) $row['created_at']=$now;
                if (in_array('updated_at',$oiCols,true)) $row['updated_at']=$now;

                $tbl->insert($row);
            }

            // 5) Payment row
            if ($this->hasTable('payments')) {
                $db->table('payments')->insert([
                    'user_id'        => $uid,
                    'channel'        => 'wallet',
                    'amount'         => $total,
                    'status'         => 'paid',
                    'reference_type' => 'order',
                    'reference_id'   => $orderId,
                    'description'    => 'Wallet deduction on customer checkout',
                    'created_at'     => $now,
                ]);
            }

            // 6) Voucher claim + (REDEEM) when needed
            if ($voucherId && $this->hasTable('voucher_claims')) {
                // a) Already claimed -> mark used. If that claim didn't deduct earlier, redeem now.
                if ($voucherClaimId) {
                    $this->voucherClaims->update($voucherClaimId, [
                        'status'     => 'used',
                        'order_id'   => $orderId,
                        'used_at'    => $now,
                        'updated_at' => $now,
                    ]);

                    $needRedeem = false;
                    $redeemPts  = 0;
                    if ($this->userPoints && $this->ptx) {
                        $claimRow   = $this->voucherClaims->find($voucherClaimId);
                        $spentAtClaim = (int)($claimRow['points_spent'] ?? 0);
                        $costAtClaim  = (int)($claimRow['points_cost']  ?? 0);
                        $costConfigured = (int)($voucherRow['points_cost'] ?? 0);

                        if ($spentAtClaim <= 0 && $costAtClaim <= 0 && $costConfigured > 0) {
                            $needRedeem = true;
                            $redeemPts  = $costConfigured;
                        }
                    }

                    if ($needRedeem && $redeemPts > 0) {
                        // ensure balance
                        $rowBal = $this->userPoints->select('balance')->where('user_id',$uid)->first();
                        $balPts = (int)($rowBal['balance'] ?? 0);
                        if ($balPts < $redeemPts) {
                            throw new \RuntimeException('Insufficient points to redeem voucher.');
                        }

                        // deduct user_points
                        $db->query(
                            "INSERT INTO user_points (user_id, balance, updated_at)
                             VALUES (?, ?, NOW())
                             ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance), updated_at = NOW()",
                            [$uid, 0 - $redeemPts]
                        );

                        // PTX redeem (fallback-safe; prefer 'redeem')
                        $this->insertPtxSafe([
                            'user_id'        => $uid,
                            'policy_id'      => null,
                            'type'           => 'redeem',
                            'points'         => 0 - $redeemPts,
                            'amount'         => $total,
                            'reference_type' => 'voucher',
                            'reference_id'   => $voucherId,
                            'expires_at'     => null,
                            'meta'           => json_encode(['order_id'=>$orderId,'reason'=>'claim_missing_debit']),
                            'created_at'     => $now,
                        ], ['redeem']);

                        // persist spent
                        $this->voucherClaims->update($voucherClaimId, ['points_spent'=>$redeemPts, 'updated_at'=>$now]);
                        if ($this->hasField('orders','points_spent')) {
                            $this->orders->update($orderId, ['points_spent'=>$redeemPts, 'updated_at'=>$now]);
                        }
                    }

                // b) No claim -> auto-claim + deduct points now (REDEEM PTX)
                } elseif ($willAutoClaim && $autoPointsCost > 0 && $this->userPoints && $this->ptx) {
                    // ensure balance
                    $rowBal = $this->userPoints->select('balance')->where('user_id',$uid)->first();
                    $balPts = (int)($rowBal['balance'] ?? 0);
                    if ($balPts < $autoPointsCost) {
                        throw new \RuntimeException('Insufficient points to auto-claim voucher.');
                    }

                    // deduct
                    $db->query(
                        "INSERT INTO user_points (user_id, balance, updated_at)
                         VALUES (?, ?, NOW())
                         ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance), updated_at = NOW()",
                        [$uid, 0 - $autoPointsCost]
                    );

                    // PTX redeem
                    $this->insertPtxSafe([
                        'user_id'        => $uid,
                        'policy_id'      => null,
                        'type'           => 'redeem',
                        'points'         => 0 - $autoPointsCost,
                        'amount'         => $total,
                        'reference_type' => 'voucher',
                        'reference_id'   => $voucherId,
                        'expires_at'     => null,
                        'meta'           => json_encode(['order_id'=>$orderId,'reason'=>'customer_auto_claim']),
                        'created_at'     => $now,
                    ], ['redeem']);

                    // create claim as USED and link it
                    $newId = (int)$this->voucherClaims->insert([
                        'voucher_id'   => $voucherId,
                        'user_id'      => $uid,
                        'status'       => 'used',
                        'order_id'     => $orderId,
                        'points_spent' => $autoPointsCost,
                        'claimed_at'   => $now,
                        'used_at'      => $now,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ], true);

                    if ($newId) {
                        $voucherClaimId = $newId;
                        if ($this->hasField('orders','voucher_claim_id')) {
                            $this->orders->update($orderId, ['voucher_claim_id'=>$newId, 'updated_at'=>$now]);
                        }
                    }
                }
            }

            // 7) first status log
            $this->insertStatusLog($orderId, 'confirmed', 'Customer checkout (wallet)');

            $db->transCommit();

            // --- CLEAR CART ON NEXT PAGE LOAD ---
            session()->setFlashdata('recent_order_id', (int)$orderId);
            session()->setFlashdata('clear_cart', 1);
            session()->setFlashdata('clear_cart_keys', ['ai_cart_v1', 'aicha_cart', 'ai_pickup_time']);

            return redirect()->to(site_url('app/orders'))->with('success','Order placed. Thank you!');

        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Customer checkout failed: {msg}', ['msg'=>$e->getMessage()]);
            return redirect()->back()->with('error','Failed to place order. Please try again.')->withInput();
        }
    }
}
