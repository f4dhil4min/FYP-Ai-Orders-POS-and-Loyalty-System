<?php
declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;
use Config\Database;

class OrderModel extends Model
{
    protected $table      = 'orders';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = [
  'order_no','source','user_id','branch_id','staff_id','status',
  'payment_method','payment_status','paid_at',   // ← add this
  'subtotal_rm','discount_rm','points_spent','points_value_rm','rounding_rm','total_rm',
  'voucher_id','voucher_claim_id','voucher_code',
  'pickup_name','pickup_phone','note','queue_no',
  'created_at','updated_at','pickup_at','pickup_time_label', 'idempotency_key',
    ];


    /* =========================
       Queries (branch views)
       ========================= */
    public function activeForBranch(int $branchId): array
    {
        return $this->where('branch_id', $branchId)
            ->whereIn('status', ['pending','confirmed','preparing','ready'])
            ->orderBy('created_at', 'DESC')
            ->findAll();
    }

    public function historyForBranch(int $branchId, int $limit = 200): array
    {
        return $this->where('branch_id', $branchId)
            ->whereIn('status', ['completed','canceled'])
            ->orderBy('created_at', 'DESC')
            ->findAll($limit);
    }

    /** Generate unique order number, e.g. ORD20251106-000123 */
    public function nextOrderNo(?string $prefix = 'ORD'): string
    {
        $date = date('Ymd');
        $db   = Database::connect();
        $row  = $db->query("SELECT COUNT(*) c FROM orders WHERE DATE(created_at)=CURDATE()")->getFirstRow('array');
        $n    = (int)($row['c'] ?? 0) + 1;
        return sprintf('%s%s-%06d', $prefix, $date, $n);
    }

// Inside class OrderModel

/** Short 3-char code for a branch: prefer branches.code/abbr, else derive from name */
public function branchShortCode(int $branchId, int $len = 3): string
{
    $db = \Config\Database::connect();

    // Try explicit columns first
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
        // fallback to name → acronym like "Ai-CHA Berjaya ..." => A C B => "ACB"
        if (in_array('name', $fields, true)) {
            $row = $db->table('branches')->select('name')->where('id', $branchId)->get()->getFirstRow('array');
            if (!empty($row['name'])) {
                $name = strtoupper($row['name']);
                // split by non-letters; keep first letters of first 3 tokens (ignore stopwords)
                $tokens = preg_split('/[^A-Z0-9]+/i', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $stop   = ['THE','OF','AND','AT','IN','ON','DE','DA','DI','LA','LE'];
                $letters = [];
                foreach ($tokens as $t) {
                    if (in_array($t, $stop, true)) continue;
                    $letters[] = $t[0];
                    if (count($letters) >= $len) break;
                }
                // if still short, pad from first token
                if (count($letters) < $len && !empty($tokens[0])) {
                    $extra = substr($tokens[0], 1);
                    foreach (str_split($extra) as $ch) {
                        $letters[] = $ch;
                        if (count($letters) >= $len) break;
                    }
                }
                $acronym = implode('', $letters) ?: 'BRN';
                return substr($acronym, 0, $len);
            }
        }
    } catch (\Throwable $e) { /* ignore → fallback below */ }

    return 'BRN';
}

/** Daily per-branch sequence if you don't persist queue_no */
public function todaySequenceForBranch(int $branchId): int
{
    $db   = $this->db;
    $from = date('Y-m-d 00:00:00');
    $to   = date('Y-m-d 00:00:00', strtotime('+1 day'));

    $q = $db->query(
        "SELECT COUNT(*) AS c FROM orders WHERE branch_id = ? AND created_at >= ? AND created_at < ? FOR UPDATE",
        [$branchId, $from, $to]
    );
    if (!$q) { // fallback without FOR UPDATE
        $q = $db->query(
            "SELECT COUNT(*) AS c FROM orders WHERE branch_id = ? AND created_at >= ? AND created_at < ?",
            [$branchId, $from, $to]
        );
    }
    $row = $q ? $q->getRowArray() : null;
    return (int)($row['c'] ?? 0) + 1;
}

/** Build #ORD-<BRANCH3>-YYYYMMDD-<SEQ3> */
public function composeOrderNo(int $branchId, int $queueNo, string $prefix = 'ORD', ?string $date = null, int $pad = 3): string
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

    /**
     * Compute voucher discount for this order total.
     * - Supports: amount | percent | menu (free cheapest eligible item, qty=menu_free_qty)
     * - Respects voucher_menus whitelist if present
     */
    public function evaluateVoucher(?int $voucherId, int $orderId): array
    {
        if (!$voucherId) return ['discount' => 0.0, 'note' => 'no_voucher'];

        $db = Database::connect();

        // Load voucher (must be active by status + window if set)
        $v = $db->table('vouchers')->where('id', $voucherId)->get()->getFirstRow('array');
        if (!$v || (int)$v['status'] !== 1) return ['discount'=>0.0, 'note'=>'voucher_inactive'];

        $now = date('Y-m-d H:i:s');
        if (($v['start_at'] && $now < $v['start_at']) || ($v['end_at'] && $now > $v['end_at'])) {
            return ['discount'=>0.0, 'note'=>'voucher_out_of_window'];
        }

        // Items total (post line-level discounts)
        $sums        = $this->calcItemSums($orderId);
        $itemsTotal  = $sums['total_items'];

        // Whitelist menus (if any)
        $allowedMenuIds = array_column(
            $db->table('voucher_menus')->select('menu_id')->where('voucher_id', $voucherId)->get()->getResultArray(),
            'menu_id'
        );

        $type = $v['type']; // amount | percent | menu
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

        // type === 'menu' → free cheapest eligible item(s)
        // Find eligible order_items (by menu whitelist if present), use their line_total as base
        $builder = $db->table('order_items')->select('id, menu_id, line_total_rm, qty');
        $builder->where('order_id', $orderId);
        if (!empty($allowedMenuIds)) $builder->whereIn('menu_id', $allowedMenuIds);
        $items = $builder->get()->getResultArray();

        if (!$items) return ['discount'=>0.0, 'note'=>'voucher_menu_no_match'];

        // Expand by qty to pick exact free units
        $units = [];
        foreach ($items as $it) {
            $unitPrice = ((float)$it['line_total_rm']) / max(1, (int)$it['qty']);
            for ($i=0; $i<(int)$it['qty']; $i++) $units[] = $unitPrice;
        }
        sort($units); // cheapest first

        $freeQty = max(1, (int)($v['menu_free_qty'] ?? 1));
        $disc    = round(array_sum(array_slice($units, 0, min($freeQty, count($units)))), 2);

        return ['discount'=>$disc, 'note'=>'voucher_menu_cheapest'];
    }

    /**
     * Recalculate order totals.
     * Options:
     *  - payment_method: cash|card|ewallet|wallet (cash uses 0.05 rounding)
     *  - voucher_id: override voucher for this calc (also writes voucher_id)
     *  - points_value_rm: override points value already decided (kept as-is if null)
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
        $voucherId      = $opts['voucher_id']     ?? ($order['voucher_id'] ?? null);
        $pointsValueRm  = $opts['points_value_rm'] ?? ($order['points_value_rm'] ?? 0.00);
        $pointsValueRm  = round((float)$pointsValueRm, 2);

        $sums          = $this->calcItemSums($orderId);
        $itemsSubtotal = round($sums['subtotal_items'], 2);
        $itemsTotal    = round($sums['total_items'], 2); // after line-level discount

        // Voucher discount (order-level)
        $voucher       = $this->evaluateVoucher($voucherId ? (int)$voucherId : null, $orderId);
        $voucherDisc   = round((float)$voucher['discount'], 2);

        // Compute gross → rounding
        $gross        = max(0.0, round($itemsTotal - $voucherDisc - $pointsValueRm, 2));
        $final        = ($paymentMethod === 'cash') ? self::roundTo005($gross) : round($gross, 2);
        $roundingDiff = round($final - $gross, 2);

        // Persist
        $update = [
            'subtotal_rm'    => $itemsSubtotal,
            'discount_rm'    => $voucherDisc,
            'points_value_rm'=> $pointsValueRm,
            'rounding_rm'    => $roundingDiff,
            'total_rm'       => $final,
            'voucher_id'     => $voucherId ?: null,
            'updated_at'     => date('Y-m-d H:i:s'),
        ];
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
}
