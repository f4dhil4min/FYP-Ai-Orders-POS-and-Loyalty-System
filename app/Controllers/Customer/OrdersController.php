<?php
declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use Config\Database;

class OrdersController extends BaseController
{
    /* ----------------------- helpers ----------------------- */

    private function db() { return Database::connect(); }

    private function fields(string $table): array
    {
        try {
            $f = $this->db()->getFieldNames($table) ?: [];
            return array_map('strtolower', $f);
        } catch (\Throwable) {
            return [];
        }
    }

    private function hasTable(string $table): bool
    {
        try { return $this->db()->tableExists($table); }
        catch (\Throwable) { return false; }
    }

    private function hasField(string $table, string $field): bool
    {
        try {
            $f = $this->fields($table);
            return in_array(strtolower($field), $f, true);
        } catch (\Throwable) { return false; }
    }

    private function orderItemNameCol(): ?string
    {
        $f = $this->fields('order_items');
        if (in_array('name_snap', $f, true)) return 'name_snap';
        if (in_array('item_name', $f, true)) return 'item_name';
        if (in_array('name', $f, true))      return 'name';
        return null;
    }

    private function menuImageCol(): ?string
    {
        $f = $this->fields('menus');
        if (in_array('image_path', $f, true)) return 'image_path';
        if (in_array('image', $f, true))      return 'image';
        return null;
    }

    private function itemsSummary(array $rows): string
    {
        if (!$rows) return '-';
        $names = [];
        $qty   = 0;
        foreach ($rows as $r) {
            $names[] = trim((string)($r['item_name'] ?? ''));
            $qty    += (int)($r['qty'] ?? 0);
        }
        $names = array_values(array_filter(array_unique($names)));
        if (!$names) return $qty > 0 ? ($qty.' item'.($qty>1?'s':'')) : '-';
        $label = implode(', ', array_slice($names, 0, 2));
        if (count($names) > 2) $label .= '…';
        return $label . ' · ' . $qty . ' item' . ($qty > 1 ? 's' : '');
    }

    private function groupOf(string $status): string
    {
        $s = strtolower($status);
        if (in_array($s, ['pending','confirmed','preparing','ready'], true)) return 'active';
        if ($s === 'completed') return 'completed';
        if ($s === 'cancelled') return 'cancelled';
        return 'other';
    }

    /** Map empty/legacy queue prefix to display prefix: C1 -> M1, '' -> M1 */
    private function displayQueuePrefix(?string $raw): string
    {
        $p = strtoupper(trim((string)$raw));
        if ($p === '' || $p === 'C1') return 'M1';
        return $p;
    }

    /* ----------------------- pages ----------------------- */

    public function index()
    {
        $uid = (int) (session('user_id') ?? 0);
        if ($uid <= 0) return redirect()->to('/app/login')->with('error', 'Please login to continue.');

        // Use the model for the main query (with join).
        $orders = (new \App\Models\OrderModel())
            ->select('orders.*, b.name AS branch_name, b.code AS branch_code')
            ->join('branches b', 'b.id = orders.branch_id', 'left')
            ->where('orders.user_id', $uid)
            ->orderBy('orders.created_at', 'DESC')->orderBy('orders.id', 'DESC')
            ->findAll(200);

        // Build items summary using whichever name column exists.
        $itemsByOrder = [];
        $nameCol = $this->orderItemNameCol();
        if ($orders && $nameCol) {
            $ids = implode(',', array_map('intval', array_column($orders, 'id')));
            if ($ids !== '') {
                $sql = "SELECT oi.order_id, oi.`{$nameCol}` AS item_name, oi.qty
                          FROM order_items oi
                         WHERE oi.order_id IN ($ids)
                         ORDER BY oi.id ASC";
                $rows = $this->db()->query($sql)->getResultArray();
                foreach ($rows as $r) { $itemsByOrder[(int)$r['order_id']][] = $r; }
            }
        }

        $counts = ['active'=>0,'completed'=>0,'cancelled'=>0];
        foreach ($orders as &$o) {
            $o['items_summary']     = $this->itemsSummary($itemsByOrder[$o['id']] ?? []);
            $o['status_group']      = $this->groupOf((string)$o['status']);
            $o['queue_prefix_disp'] = $this->displayQueuePrefix($o['queue_prefix'] ?? '');
            if (isset($counts[$o['status_group']])) $counts[$o['status_group']]++;
        }

        // Voucher claim costs (if any)
        $claimMap = [];
        if ($orders && $this->hasTable('voucher_claims')) {
            $claimIds = array_values(array_unique(
                array_filter(array_map(fn($r)=> (int)($r['voucher_claim_id'] ?? 0), $orders))
            ));
            if ($claimIds) {
                $in = implode(',', array_map('intval', $claimIds));
                $rows = $this->db()->query(
                    "SELECT vc.id, COALESCE(vc.points_spent, 0) AS vc_spent, COALESCE(v.points_cost, 0) AS v_cost
                       FROM voucher_claims vc
                       LEFT JOIN vouchers v ON v.id = vc.voucher_id
                      WHERE vc.id IN ($in)"
                )->getResultArray();
                foreach ($rows as $r) {
                    $claimMap[(int)$r['id']] = (int)$r['vc_spent'] ?: (int)$r['v_cost'];
                }
            }
        }

        // Attach computed points; show ONLY for completed/cancelled as requested
        $hasPT = $this->hasTable('point_transactions');
        foreach ($orders as &$o) {
            $spentRedeem  = (int)($o['points_spent']   ?? 0);                  // direct RM redeem
            $spentVoucher = $claimMap[(int)($o['voucher_claim_id'] ?? 0)] ?? 0; // voucher points cost
            $totalSpent   = $spentRedeem + $spentVoucher;

            if ($totalSpent <= 0 && $hasPT) {
                $row = $this->db()->query(
                    "SELECT COALESCE(SUM(CASE WHEN points < 0 THEN -points ELSE 0 END),0) AS spent
                       FROM point_transactions
                      WHERE user_id = ?
                        AND type = 'redeem'
                        AND (
                              (reference_type='order'         AND reference_id = ?)
                           OR (reference_type='voucher-claim' AND reference_id = ?)
                           OR (reference_type='voucher'       AND reference_id = ?)
                        )",
                    [
                        $uid,
                        (int)$o['id'],
                        (int)($o['voucher_claim_id'] ?? 0),
                        (int)($o['voucher_id'] ?? 0),
                    ]
                )->getRowArray();
                $totalSpent = (int)($row['spent'] ?? 0);
            }

            $o['points_spent_total'] = $totalSpent;
            $showPts = in_array($o['status_group'], ['completed','cancelled'], true);
            $o['points_spent_visible']   = $showPts ? $totalSpent : null;
            $o['points_awarded_visible'] = $showPts ? (int)($o['points_awarded'] ?? 0) : null;
        }
        unset($o);

        // Tab selection
        $tab = strtolower((string)($this->request->getGet('tab') ?? ''));
        if (!in_array($tab, ['active','completed','cancelled'], true)) {
            $tab = $counts['active'] > 0 ? 'active' : ($counts['completed'] > 0 ? 'completed' : 'cancelled');
        }

        return view('customer/orders', [
            'orders'          => $orders,
            'counts'          => $counts,
            'activeTab'       => $tab,
            'recent_order_id' => (int) (session('recent_order_id') ?? 0),
        ]);
    }

    
    public function show(int $id)
{
    $uid = (int) (session('user_id') ?? 0);
    if ($uid <= 0) return redirect()->to('/app/login')->with('error', 'Please login to continue.');

    // Order + branch
    $order = (new \App\Models\OrderModel())
        ->select('orders.*, b.name AS branch_name, b.code AS branch_code')
        ->join('branches b', 'b.id = orders.branch_id', 'left')
        ->where('orders.id', $id)
        ->where('orders.user_id', $uid)
        ->first();

    if (!$order) return redirect()->to('/app/orders')->with('error', 'Order not found.');

    // Helper to get DB and fields
    $db = Database::connect();
    $hasField = function(string $t, string $f) use ($db): bool {
        try { return in_array(strtolower($f), array_map('strtolower', $db->getFieldNames($t) ?: []), true); }
        catch (\Throwable) { return false; }
    };

    // Items (oi.* so we can read line totals/qty/unit)
    $nameCol = $this->orderItemNameCol();
    $imgCol  = $this->menuImageCol();

    $select = "oi.*";
    if ($nameCol) $select .= ", oi.`{$nameCol}` AS display_name";
    if ($imgCol)  $select .= ", m.`{$imgCol}` AS menu_image";

    $items = $db->table('order_items oi')
        ->select($select, false)
        ->join('menus m', 'm.id = oi.menu_id', 'left')
        ->where('oi.order_id', $id)
        ->orderBy('oi.id', 'ASC')
        ->get()->getResultArray();

    // ---- Recompute subtotal from items (robust) ----
    $sumFromItems = 0.0;
    foreach ($items as $it) {
        // prefer explicit line totals if present
        foreach (['line_total_rm','line_subtotal_rm','total_rm','amount_rm','amount'] as $k) {
            if (array_key_exists($k, $it) && $it[$k] !== null && $it[$k] !== '') {
                $v = (float)$it[$k];
                if ($v > 0) { $sumFromItems += $v; continue 2; }
            }
        }
        // fallback: qty * unit
        $qty  = (int)($it['qty'] ?? 0);
        $unit = 0.0;
        foreach (['unit_price_rm','unit_price','price_rm','price','final_price','branch_price','price_cents','unit_price_cents'] as $k) {
            if (!array_key_exists($k, $it)) continue;
            $v = $it[$k];
            if ($v === null || $v === '') continue;
            $unit = str_ends_with($k,'_cents') ? ((float)$v / 100.0) : (float)$v;
            if ($unit > 0) break;
        }
        if ($qty > 0 && $unit > 0) $sumFromItems += $qty * $unit;
    }
    $sumFromItems = round($sumFromItems, 2);

    // Pull header values
    $dbSubtotal = (float)($order['subtotal_rm'] ?? 0.00);
    $grand      = (float)($order['total_rm']     ?? 0.00);

    // Fees/rounding (best-effort across schemas)
    $pack = 0.00;
    foreach (['packaging_fee_rm','pack_fee_rm','pack_rm'] as $k) {
        if ($hasField('orders',$k)) { $pack = (float)($order[$k] ?? 0.00); break; }
    }
    $delivery = 0.00;
    foreach (['delivery_fee_rm','delivery_rm'] as $k) {
        if ($hasField('orders',$k)) { $delivery = (float)($order[$k] ?? 0.00); break; }
    }
    $rounding = 0.00;
    foreach (['rounding_rm','cash_round_rm','cash_rounding_rm','rounding'] as $k) {
        if ($hasField('orders',$k)) { $rounding = (float)($order[$k] ?? 0.00); break; }
    }

    // Use subtotal from items if header looks wrong
    $subtotal = $dbSubtotal;
    if (abs($sumFromItems - $dbSubtotal) > 0.009) {
        $subtotal = $sumFromItems;
    }

    // Discount: prefer stored, else derive from the identity:
    // grand = subtotal - discount + pack + delivery + rounding
    $discount = (float)($order['discount_rm'] ?? 0.00);
    if ($discount <= 0.0001) {
        $derived = round(max(0.0, $subtotal + $pack + $delivery + $rounding - $grand), 2);
        if ($derived >= 0.00 && $derived <= $subtotal + 0.01) $discount = $derived;
    }

    // status grouping, points visibility (unchanged)
    $statusGroup = $this->groupOf((string)$order['status']);
    $showPts = in_array($statusGroup, ['completed','cancelled'], true);
    $order['points_spent_visible']   = $showPts ? (int)($order['points_spent_total'] ?? ($order['points_spent'] ?? 0)) : null;
    $order['points_awarded_visible'] = $showPts ? (int)($order['points_awarded'] ?? 0) : null;

    // logs
    $logs = [];
    if ($this->hasTable('order_status_logs')) {
        $logs = $db->table('order_status_logs')
            ->where('order_id', $id)
            ->orderBy('created_at', 'ASC')
            ->get()->getResultArray();
    }

    // voucher (optional)
    $voucher = null;
    if (!empty($order['voucher_id']) && $this->hasTable('vouchers')) {
        $voucher = $db->table('vouchers')->where('id', (int)$order['voucher_id'])->get()->getRowArray();
    }

    // wallet tx (optional)
    $walletTx = null;
    if ($this->hasTable('wallet_transactions')) {
        $b = $db->table('wallet_transactions')->where('user_id', $uid);
        if ($this->hasField('wallet_transactions','reference_type')) $b->where('reference_type', 'order');
        if ($this->hasField('wallet_transactions','reference_id'))   $b->where('reference_id', $id);
        if ($this->hasField('wallet_transactions','status'))         $b->where('status', 'success');
        if ($this->hasField('wallet_transactions','type'))           $b->where('type', 'spend');
        $walletTx = $b->orderBy('id','DESC')->get()->getRowArray();
    }

    // display prefix
    $order['queue_prefix_disp'] = $this->displayQueuePrefix($order['queue_prefix'] ?? '');

    return view('customer/order_show', [
        'order'       => $order,
        'statusGroup' => $statusGroup,
        'items'       => $items,
        'logs'        => $logs,
        'voucher'     => $voucher,
        'walletTx'    => $walletTx,
        'calc'        => [
            'items'    => $subtotal,
            'pack'     => $pack,
            'delivery' => $delivery,
            'discount' => $discount,
            'grand'    => $grand,
        ],
    ]);
}

    
    
}
