<?php
declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;
use Config\Database;

class OrderModel extends Model
{
    protected $table         = 'orders';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $protectFields = true;

    // Keep in sync with your table columns
    protected $allowedFields = [
        'order_no','source','user_id','branch_id','staff_id','status',
        'payment_method','payment_status','paid_at',
        'subtotal_rm','discount_rm','points_spent','points_value_rm','rounding_rm','total_rm',
        'points_awarded', // <- added
        'voucher_id','voucher_claim_id','voucher_code',
        'pickup_name','pickup_phone','pickup_at','pickup_time_label',
        'note','queue_no','created_at','updated_at'
    ];

    /* =========================
       Branch helpers
       ========================= */

    /** Short 3-char code derived from branches.code or name */
    public function branchShortCode(int $branchId, int $len = 3): string
    {
        $db = Database::connect();

        try {
            $fields = array_map('strtolower', $db->getFieldNames('branches') ?: []);
            foreach (['code','short_code','abbr','prefix'] as $col) {
                if (in_array($col, $fields, true)) {
                    $row = $db->table('branches')->select($col)->where('id', $branchId)->get()->getFirstRow('array');
                    if (!empty($row[$col])) {
                        $code = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string)$row[$col]));
                        return substr($code, 0, $len) ?: 'BRN';
                    }
                }
            }
            if (in_array('name', $fields, true)) {
                $row = $db->table('branches')->select('name')->where('id', $branchId)->get()->getFirstRow('array');
                if (!empty($row['name'])) {
                    $name   = strtoupper($row['name']);
                    $tokens = preg_split('/[^A-Z0-9]+/i', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                    $stop   = ['THE','OF','AND','AT','IN','ON','DE','DA','DI','LA','LE'];
                    $letters = [];
                    foreach ($tokens as $t) {
                        if (in_array($t, $stop, true)) continue;
                        $letters[] = $t[0];
                        if (count($letters) >= $len) break;
                    }
                    if (count($letters) < $len && !empty($tokens[0])) {
                        foreach (str_split(substr($tokens[0], 1)) as $ch) {
                            $letters[] = $ch;
                            if (count($letters) >= $len) break;
                        }
                    }
                    $acronym = implode('', $letters) ?: 'BRN';
                    return substr($acronym, 0, $len);
                }
            }
        } catch (\Throwable $e) {}

        return 'BRN';
    }

    /** Daily per-branch sequence if you don't persist queue_no */
    public function todaySequenceForBranch(int $branchId): int
    {
        $db   = $this->db;
        $from = date('Y-m-d 00:00:00');
        $to   = date('Y-m-d 00:00:00', strtotime('+1 day'));

        // FOR UPDATE only helps inside a tx; fallback without it if driver disallows
        $q = $db->query(
            "SELECT COUNT(*) AS c FROM orders WHERE branch_id = ? AND created_at >= ? AND created_at < ? FOR UPDATE",
            [$branchId, $from, $to]
        );
        if (!$q) {
            $q = $db->query(
                "SELECT COUNT(*) AS c FROM orders WHERE branch_id = ? AND created_at >= ? AND created_at < ?",
                [$branchId, $from, $to]
            );
        }
        $row = $q ? $q->getRowArray() : null;
        return (int)($row['c'] ?? 0) + 1;
    }

    /** Build #ORD-<BRANCH3>-YYYYMMDD-<SEQ4> (pad=4 to match reserveOrderNo) */
    public function composeOrderNo(int $branchId, int $queueNo, string $prefix = 'ORD', ?string $date = null, int $pad = 4): string
    {
        $code = $this->branchShortCode($branchId, 3);
        $d    = $date ?: date('Ymd');
        $q    = str_pad((string)max(0, $queueNo), $pad, '0', STR_PAD_LEFT);
        return strtoupper($prefix) . '-' . $code . '-' . $d . '-' . $q;
    }

    /* =========================
       Totals & voucher helpers
       ========================= */

    /** Round to nearest 0.05 (Malaysia cash rounding). */
    public static function roundTo005(float $amount): float
    {
        return round($amount / 0.05) * 0.05;
    }

    /** Sum item rows for an order (uses stored line_* columns). */
    public function calcItemSums(int $orderId): array
    {
        $db = Database::connect();
        $q  = $db->query("
            SELECT
              COALESCE(SUM(line_subtotal_rm),0) AS subtotal_items,
              COALESCE(SUM(line_discount_rm),0) AS discount_items,
              COALESCE(SUM(line_total_rm),0)    AS total_items
            FROM order_items WHERE order_id = ?", [$orderId]
        )->getFirstRow('array');

        return [
            'subtotal_items' => (float)($q['subtotal_items'] ?? 0),
            'discount_items' => (float)($q['discount_items'] ?? 0),
            'total_items'    => (float)($q['total_items'] ?? 0),
        ];
    }

    public function evaluateVoucher(?int $voucherId, int $orderId): array
    {
        if (!$voucherId) return ['discount' => 0.0, 'note' => 'no_voucher'];

        $db = Database::connect();

        $v = $db->table('vouchers')->where('id', $voucherId)->get()->getFirstRow('array');
        if (!$v || (int)$v['status'] !== 1) return ['discount'=>0.0, 'note'=>'voucher_inactive'];

        $now = date('Y-m-d H:i:s');
        if (($v['start_at'] && $now < $v['start_at']) || ($v['end_at'] && $now > $v['end_at'])) {
            return ['discount'=>0.0, 'note'=>'voucher_out_of_window'];
        }

        $sums        = $this->calcItemSums($orderId);
        $itemsTotal  = $sums['total_items'];

        $allowedMenuIds = array_column(
            $db->table('voucher_menus')->select('menu_id')->where('voucher_id', $voucherId)->get()->getResultArray(),
            'menu_id'
        );

        $type = $v['type'];
        $disc = 0.0;

        if ($type === 'amount') {
            $amt  = (float)($v['amount_rm'] ?? 0);
            $disc = max(0.0, min($amt, $itemsTotal));
            return ['discount'=>$disc, 'note'=>'voucher_amount'];
        }

        if ($type === 'percent') {
            $pct  = (float)($v['percent_off'] ?? 0);
            $disc = round($itemsTotal * $pct / 100, 2);
            return ['discount'=>$disc, 'note'=>'voucher_percent'];
        }

        // type === 'menu' -> cheapest N eligible free
        $builder = $db->table('order_items')->select('id, menu_id, line_total_rm, qty');
        $builder->where('order_id', $orderId);
        if (!empty($allowedMenuIds)) $builder->whereIn('menu_id', $allowedMenuIds);
        $items = $builder->get()->getResultArray();
        if (!$items) return ['discount'=>0.0, 'note'=>'voucher_menu_no_match'];

        $units = [];
        foreach ($items as $it) {
            $unitPrice = ((float)$it['line_total_rm']) / max(1, (int)$it['qty']);
            for ($i=0; $i<(int)$it['qty']; $i++) $units[] = $unitPrice;
        }
        sort($units);

        $freeQty = max(1, (int)($v['menu_free_qty'] ?? 1));
        $disc    = round(array_sum(array_slice($units, 0, min($freeQty, count($units)))), 2);

        return ['discount'=>$disc, 'note'=>'voucher_menu_cheapest'];
    }

    /**
     * Recalculate and persist order totals (optionally override parts via $opts).
     * $opts keys: payment_method, voucher_id, points_value_rm, points_spent
     */
    public function recalcTotals(int $orderId, array $opts = []): array
    {
        $db = Database::connect();
        $db->transStart();

        $order = $this->find($orderId);
        if (!$order) {
            $db->transRollback();
            throw new \RuntimeException("Order not found: {$orderId}");
        }

        $paymentMethod  = (string)($opts['payment_method'] ?? $order['payment_method'] ?? 'cash');
        $voucherId      = $opts['voucher_id']      ?? ($order['voucher_id'] ?? null);
        $pointsValueRm  = $opts['points_value_rm'] ?? ($order['points_value_rm'] ?? 0.00);
        $pointsValueRm  = round((float)$pointsValueRm, 2);

        $sums          = $this->calcItemSums($orderId);
        $itemsSubtotal = round($sums['subtotal_items'], 2);
        $itemsTotal    = round($sums['total_items'], 2);

        $voucher       = $this->evaluateVoucher($voucherId ? (int)$voucherId : null, $orderId);
        $voucherDisc   = round((float)$voucher['discount'], 2);

        $gross        = max(0.0, round($itemsTotal - $voucherDisc - $pointsValueRm, 2));
        $final        = ($paymentMethod === 'cash') ? self::roundTo005($gross) : round($gross, 2);
        $roundingDiff = round($final - $gross, 2);

        $update = [
            'subtotal_rm'     => $itemsSubtotal,
            'discount_rm'     => $voucherDisc,
            'points_value_rm' => $pointsValueRm,
            'rounding_rm'     => $roundingDiff,
            'total_rm'        => $final,
            'voucher_id'      => $voucherId ?: null,
            'updated_at'      => date('Y-m-d H:i:s'),
        ];

        // allow caller to persist a corrected raw points_spent if supplied
        if (array_key_exists('points_spent', $opts)) {
            $update['points_spent'] = (int)$opts['points_spent'];
        }

        $this->update($orderId, $update);

        $db->transComplete();
        return $this->find($orderId);
    }

    /* =========================
       Membership quick check
       ========================= */
    public function membershipOfUser(int $userId): ?array
    {
        $db = Database::connect();
        $row = $db->table('memberships')
                  ->where('user_id', $userId)
                  ->where('status', 1)
                  ->get()->getFirstRow('array');
        return $row ?: null;
    }

    /* =========================
       Order number reservation
       ========================= */
    public function reserveOrderNo(int $branchId): ?string
    {
        $db = Database::connect();

        // Malaysia time
        $dt  = new \DateTime('now', new \DateTimeZone('Asia/Kuala_Lumpur'));
        $ymd = $dt->format('Ymd');

        // Get branch code
        $row = $db->table('branches')
                  ->select('UPPER(code) AS code')
                  ->where('id', $branchId)
                  ->get()->getRowArray();
        if (!$row || empty($row['code'])) {
            return null; // let controller decide fallback
        }
        $code = $row['code'];

        $db->transStart();

        // Atomic bump using ON DUPLICATE KEY + LAST_INSERT_ID trick
        $db->query(
            "INSERT INTO order_counters (branch_code, ymd, last_no)
             VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE last_no = LAST_INSERT_ID(last_no + 1)",
            [$code, $ymd]
        );
        $seq = (int) $db->query("SELECT LAST_INSERT_ID() AS v")->getRow('v');

        $db->transComplete();
        if ($db->transStatus() === false) {
            return null;
        }

        return sprintf('%s-%s-%04d', $code, $ymd, $seq);
    }

    /* =========================
       Points helpers (for UI)
       ========================= */

    /** Get the points cost tied to a voucher_claim (prefer actual spent; fallback to voucher.points_cost). */
    public function voucherClaimPointsCost(int $voucherClaimId): int
    {
        if ($voucherClaimId <= 0) return 0;
        $db = Database::connect();
        $row = $db->query(
            "SELECT COALESCE(vc.points_spent,0) AS vc_spent, COALESCE(v.points_cost,0) AS v_cost
               FROM voucher_claims vc
               LEFT JOIN vouchers v ON v.id = vc.voucher_id
              WHERE vc.id = ? LIMIT 1",
            [$voucherClaimId]
        )->getRowArray();
        return (int)($row['vc_spent'] ?? 0) ?: (int)($row['v_cost'] ?? 0);
    }

    /** Compute total points spent for an order: redeem points + voucher claim cost. */
    public function pointsSpentTotalOfOrder(int $orderId): int
    {
        $o = $this->find($orderId);
        if (!$o) return 0;
        $redeem = (int)($o['points_spent'] ?? 0);
        $claimCost = !empty($o['voucher_claim_id']) ? $this->voucherClaimPointsCost((int)$o['voucher_claim_id']) : 0;
        return max(0, $redeem + $claimCost);
    }

    /**
     * Decorate an order list with 'points_spent_total' (batch helper).
     * Usage: $orders = model(OrderModel::class)->decoratePointsMeta($orders);
     */
    public function decoratePointsMeta(array $orders): array
    {
        if (!$orders) return $orders;

        // Collect claim ids
        $claimIds = [];
        foreach ($orders as $o) {
            $cid = (int)($o['voucher_claim_id'] ?? 0);
            if ($cid > 0) $claimIds[$cid] = true;
        }
        $claimMap = [];
        if ($claimIds) {
            $in = implode(',', array_map('intval', array_keys($claimIds)));
            $rows = Database::connect()->query(
                "SELECT vc.id, COALESCE(vc.points_spent,0) AS vc_spent, COALESCE(v.points_cost,0) AS v_cost
                   FROM voucher_claims vc
                   LEFT JOIN vouchers v ON v.id = vc.voucher_id
                  WHERE vc.id IN ($in)"
            )->getResultArray();
            foreach ($rows as $r) {
                $claimMap[(int)$r['id']] = (int)$r['vc_spent'] ?: (int)$r['v_cost'];
            }
        }

        foreach ($orders as &$o) {
            $redeem = (int)($o['points_spent'] ?? 0);
            $cid    = (int)($o['voucher_claim_id'] ?? 0);
            $voucherPts = $cid ? ($claimMap[$cid] ?? 0) : 0;
            $o['points_spent_total'] = max(0, $redeem + $voucherPts);
        }
        unset($o);

        return $orders;
    }
}
