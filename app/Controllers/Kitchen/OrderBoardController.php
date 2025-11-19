<?php
declare(strict_types=1);

namespace App\Controllers\Kitchen;

use App\Controllers\BaseController;
use App\Models\OrderModel;
use App\Models\OrderItemModel;
use App\Models\VoucherClaimModel;
use App\Models\UserPointModel;
use App\Models\PointTransactionModel;
use App\Models\PointsPolicyModel;
use App\Models\VoucherModel;
use Config\Database;

class OrderBoardController extends BaseController
{
    protected OrderModel $orders;
    protected OrderItemModel $items;

    // optional models (guarded by tableExists)
    protected ?VoucherClaimModel $voucherClaims = null;
    protected ?UserPointModel $userPoints = null;
    protected ?PointTransactionModel $ptx = null;
    protected ?PointsPolicyModel $policies = null;

    /** Kitchen can move forward only to these */
    private array $kitchenAllowed = ['preparing','ready','completed'];

    public function __construct()
    {
        $this->orders = new OrderModel();
        $this->items  = new OrderItemModel();

        $db = Database::connect();
        try {
            if ($db->tableExists('voucher_claims'))     $this->voucherClaims = new VoucherClaimModel();
            if ($db->tableExists('user_points'))        $this->userPoints    = new UserPointModel();
            if ($db->tableExists('point_transactions')) $this->ptx           = new PointTransactionModel();
            if ($db->tableExists('points_policies'))    $this->policies      = new PointsPolicyModel();
        } catch (\Throwable $e) { /* ignore */ }
    }

    /* ---------------- helpers ---------------- */

    private function db() { return Database::connect(); }

    private function branchId(): ?int
    {
        $bid = (int) (session('user.branch_id') ?? 0);
        return $bid > 0 ? $bid : null;
    }

    private function csrfPack(): array
    {
        return ['name' => csrf_token(), 'hash' => csrf_hash()];
    }

    private function hasTable(string $table): bool
    {
        try { return $this->db()->tableExists($table); }
        catch (\Throwable $e) { return false; }
    }

    private function hasField(string $table, string $field): bool
    {
        try {
            $fields = array_map('strtolower', $this->db()->getFieldNames($table) ?: []);
            return in_array(strtolower($field), $fields, true);
        } catch (\Throwable $e) { return false; }
    }

    private function insertStatusLog(int $orderId, string $status, string $note = ''): void
    {
        if (!$this->hasTable('order_status_logs')) return;
        $row = ['order_id' => $orderId, 'status' => $status];
        if ($this->hasField('order_status_logs','note'))       $row['note']       = $note;
        if ($this->hasField('order_status_logs','staff_id'))   $row['staff_id']   = (int)(session('user.id') ?? 0) ?: null;
        if ($this->hasField('order_status_logs','created_at')) $row['created_at'] = date('Y-m-d H:i:s');
        if ($this->hasField('order_status_logs','updated_at')) $row['updated_at'] = date('Y-m-d H:i:s');
        $this->db()->table('order_status_logs')->insert($row);
    }

    /** Clean up item names for kitchen display (strip codes/IDs) */
    private function tidyItemName(string $s): string
    {
        $s = trim($s);
        if ($s === '') return '';
        // strip leading code like "[ABC]" or "ABC-123 - "
        $s = preg_replace('~^\s*(?:\[[^\]]+\]|[A-Z0-9]{1,6}(?:-[A-Z0-9]{1,6})?)\s*(?:[-:–]\s*|\]\s*)~u', '', $s, 1);
        // strip trailing "(ID: 123)"
        $s = preg_replace('~\s*\(ID[:#]?\s*\d+\)\s*$~i', '', $s);
        return trim($s);
    }

    /** Load order items with robust fallbacks across schema variants */
    private function loadItemsForOrder(int $orderId): array
    {
        $db = $this->db();
        $t  = 'order_items';
        $q  = $db->table($t . ' i')->where('i.order_id', $orderId);

        $sel = ['i.id','i.order_id'];
        $sel[] = $this->hasField($t,'qty') ? 'i.qty' : '1 AS qty';

        if ($this->hasField($t,'item_name'))    $sel[] = 'i.item_name';
        if ($this->hasField($t,'display_name')) $sel[] = 'i.display_name';
        if ($this->hasField($t,'name'))         $sel[] = 'i.name AS legacy_name';
        if ($this->hasField($t,'name_snap'))    $sel[] = 'i.name_snap';

        $joinedMenus = false;
        if ($this->hasField($t,'menu_id') && $this->hasTable('menus')) {
            $q->join('menus m', 'm.id = i.menu_id', 'left');
            $sel[] = 'm.name AS menu_name2';
            $joinedMenus = true;
        }
        if ($this->hasField($t,'menu_name')) $sel[] = 'i.menu_name';

        if ($this->hasField($t,'size_label'))  $sel[] = 'i.size_label';
        if ($this->hasField($t,'sugar_label')) $sel[] = 'i.sugar_label';

        if     ($this->hasField($t,'unit_price_rm')) $sel[] = 'i.unit_price_rm AS unit_price';
        elseif ($this->hasField($t,'unit_price'))    $sel[] = 'i.unit_price';
        elseif ($this->hasField($t,'price_snap'))    $sel[] = 'i.price_snap AS unit_price';
        elseif ($this->hasField($t,'price'))         $sel[] = 'i.price AS unit_price';

        if ($this->hasField($t,'line_total_rm'))     $sel[] = 'i.line_total_rm';
        if ($this->hasField($t,'line_subtotal_rm'))  $sel[] = 'i.line_subtotal_rm';
        if ($this->hasField($t,'toppings_total_rm')) $sel[] = 'i.toppings_total_rm';

        if ($this->hasField($t,'note')) $sel[] = 'i.note';

        $rows = $q->select(implode(',', $sel))->get()->getResultArray();

        $items = [];
        foreach ($rows as $r) {
            $raw = '';
            if      (isset($r['item_name'])    && $r['item_name']    !== '') $raw = (string)$r['item_name'];
            elseif  (isset($r['display_name']) && $r['display_name'] !== '') $raw = (string)$r['display_name'];
            elseif  (isset($r['legacy_name'])  && $r['legacy_name']  !== '') $raw = (string)$r['legacy_name'];
            elseif  (isset($r['name_snap'])    && $r['name_snap']    !== '') $raw = (string)$r['name_snap'];
            elseif  (isset($r['menu_name'])    && $r['menu_name']    !== '') $raw = (string)$r['menu_name'];
            elseif  ($joinedMenus && isset($r['menu_name2']) && $r['menu_name2'] !== '') $raw = (string)$r['menu_name2'];

            $name = $this->tidyItemName($raw);
            if ($name === '') $name = 'Item';

            $size  = isset($r['size_label'])  ? (string)$r['size_label']  : null;
            $sugar = isset($r['sugar_label']) ? (string)$r['sugar_label'] : null;
            $qty   = (int)($r['qty'] ?? 1);
            $unit  = (float)($r['unit_price'] ?? 0.0);

            if (isset($r['line_total_rm'])) {
                $line = (float)$r['line_total_rm'];
            } elseif (isset($r['line_subtotal_rm'])) {
                $line = (float)$r['line_subtotal_rm'];
            } else {
                $tprice = (float)($r['toppings_total_rm'] ?? 0.0);
                $line = ($unit + $tprice) * $qty;
            }

            $items[] = [
                'id'         => (int)$r['id'],
                'name'       => $name,
                'qty'        => $qty,
                'unit_price' => round($unit, 2),
                'line_total' => round($line, 2),
                'size'       => $size ?: null,
                'sugar'      => $sugar ?: null,
                'toppings'   => [],
                'note'       => isset($r['note']) ? (string)$r['note'] : null,
            ];
        }

        return $items;
    }

    /** Did we already write a REDEEM tx for this order? (via meta->order_id) */
    private function hasRedeemTx(int $userId, int $orderId): bool
    {
        if (!$this->ptx || !$this->hasTable('point_transactions')) return false;
        $db = $this->db();
        $like = '%"order_id":'.(int)$orderId.'%';
        $row = $db->table('point_transactions')
            ->select('COUNT(*) AS c')
            ->where('user_id', $userId)
            ->where('type', 'redeem')
            ->groupStart()
                ->like('meta', $like, 'both', null, true)
                ->orGroupStart()
                    ->where('meta', null)
                ->groupEnd()
            ->groupEnd()
            ->get()->getRowArray();
        return ((int)($row['c'] ?? 0)) > 0;
    }

    /**
     * Insert redeem (-) and award (+) once per order when kitchen marks COMPLETED.
     * Robust: fallback PTX type to 'earn' if 'award' enum isn't allowed and only
     * includes columns that exist to avoid NOT NULL / unknown column issues.
     */
    private function finalizeCustomerCompletion(?array $order): void
    {
        if (!$order) return;
        if (!$this->userPoints || !$this->ptx) return;

        // Require a known customer
        $uid = (int)($order['user_id'] ?? 0);
        if ($uid <= 0) return;

        // If schema has payment_status, require PAID (same guard as counter)
        if ($this->hasField('orders','payment_status')) {
            if (strtolower((string)($order['payment_status'] ?? '')) !== 'paid') return;
        }
        if (strtolower((string)($order['status'] ?? '')) === 'cancelled') return;

        $db        = $this->db();
        $orderId   = (int)$order['id'];
        $voucherId = (int)($order['voucher_id'] ?? 0);
        $now       = date('Y-m-d H:i:s');

        // Active policy (for award)
        $rate = 1.0; $expiryDays = 365; $policyId = null;
        if ($this->policies) {
            $pol = method_exists($this->policies,'activePolicy')
                ? $this->policies->activePolicy()
                : $this->policies->where('status',1)->orderBy('id','DESC')->first();
            if ($pol) {
                $rate       = (float)($pol['earn_rate'] ?? 1.0);
                $expiryDays = (int)($pol['expiry_days'] ?? 365);
                $policyId   = $pol['id'] ?? null;
            }
        }

        // Existing columns (lowercased) for point_transactions
        $ptCols = [];
        try { $ptCols = array_map('strtolower', $db->getFieldNames('point_transactions') ?: []); } catch (\Throwable) {}

        // safe insert with fallback to 'earn'
        $insertPtx = function(array $baseRow) use ($db, $ptCols) {
            $row = [];
            foreach ($baseRow as $k => $v) {
                if (in_array(strtolower($k), $ptCols, true)) $row[$k] = $v;
            }
            $tryTypes = [];
            $prefType = (string)($row['type'] ?? '');
            if ($prefType !== '') $tryTypes[] = $prefType;
            if (!in_array('earn', $tryTypes, true)) $tryTypes[] = 'earn';

            foreach ($tryTypes as $t) {
                $row['type'] = $t;
                $ok = $db->table('point_transactions')->insert($row);
                $err = $db->error();
                if ($ok && (($err['code'] ?? 0) === 0)) return true;
            }
            $err = $db->error();
            throw new \RuntimeException('Failed to write point transaction ('.$err['code'].'): '.$err['message']);
        };

        $db->transException(true);
        $db->transBegin();

        /* -------------------- REDEEM (once) -------------------- */
        if ($voucherId > 0 && !$this->hasRedeemTx($uid, $orderId)) {
            // Determine points cost in this order (order->claim->voucher)
            $pointsCost = (int)($order['points_spent'] ?? 0);

            $claimRow = null;
            $claimId  = (int)($order['voucher_claim_id'] ?? 0);
            if ($this->voucherClaims && $claimId) {
                $claimRow = $this->voucherClaims->find($claimId);
            } elseif ($this->voucherClaims) {
                $claimRow = $db->table('voucher_claims')
                    ->where('user_id', $uid)
                    ->where('voucher_id', $voucherId)
                    ->orderBy('id','DESC')
                    ->get()->getFirstRow('array');
            }
            if ($pointsCost <= 0 && $claimRow) {
                $pointsCost = (int)($claimRow['points_spent'] ?? 0);
                if ($pointsCost <= 0) $pointsCost = (int)($claimRow['points_cost'] ?? 0);
            }
            if ($pointsCost <= 0 && class_exists(VoucherModel::class)) {
                $v = model(VoucherModel::class)->find($voucherId);
                $pointsCost = (int)($v['points_cost'] ?? 0);
            }

            if ($pointsCost > 0) {
                // Ensure user has points (safe guard)
                $rowBal = $this->userPoints->select('balance')->where('user_id',$uid)->first();
                $bal    = (int)($rowBal['balance'] ?? 0);
                if ($bal >= $pointsCost) {
                    // Deduct
                    $db->query(
                        "INSERT INTO user_points (user_id, balance, updated_at)
                         VALUES (?, ?, NOW())
                         ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance), updated_at = NOW()",
                        [$uid, 0 - $pointsCost]
                    );

                    // PTX redeem
                    $insertPtx([
                        'user_id'        => $uid,
                        'policy_id'      => null,
                        'type'           => 'redeem',
                        'points'         => 0 - $pointsCost,
                        'amount'         => (float)($order['total_rm'] ?? 0),
                        'reference_type' => 'voucher',
                        'reference_id'   => $voucherId,
                        'expires_at'     => null,
                        'meta'           => json_encode(['order_id'=>$orderId,'reason'=>'kitchen_complete']),
                        'created_at'     => $now,
                    ]);

                    // Mark/ensure claim as USED and linked
                    if ($this->voucherClaims) {
                        if ($claimRow) {
                            $this->voucherClaims->update((int)$claimRow['id'], [
                                'status'       => 'used',
                                'order_id'     => $orderId,
                                'points_spent' => $pointsCost,
                                'used_at'      => $now,
                                'updated_at'   => $now,
                            ]);
                            if ($this->hasField('orders','voucher_claim_id') && empty($order['voucher_claim_id'])) {
                                $this->orders->update($orderId, ['voucher_claim_id' => (int)$claimRow['id']]);
                            }
                        } else {
                            $newClaimId = (int)$this->voucherClaims->insert([
                                'voucher_id'   => $voucherId,
                                'user_id'      => $uid,
                                'status'       => 'used',
                                'order_id'     => $orderId,
                                'points_spent' => $pointsCost,
                                'claimed_at'   => $now,
                                'used_at'      => $now,
                                'created_at'   => $now,
                                'updated_at'   => $now,
                            ], true);
                            if ($newClaimId && $this->hasField('orders','voucher_claim_id')) {
                                $this->orders->update($orderId, ['voucher_claim_id' => $newClaimId]);
                            }
                        }
                    }

                    if ($this->hasField('orders','points_spent')) {
                        $this->orders->update($orderId, ['points_spent' => $pointsCost, 'updated_at' => $now]);
                    }
                }
            }
        }

        /* -------------------- AWARD (once) -------------------- */
        $alreadyAwarded = (int)($order['points_awarded'] ?? 0);
        if ($alreadyAwarded <= 0) {
            $total   = (float)($order['total_rm'] ?? 0);
            $awarded = (int) floor($total * $rate);
            if ($awarded > 0) {
                // credit
                $db->query(
                    "INSERT INTO user_points (user_id, balance, updated_at)
                     VALUES (?, ?, NOW())
                     ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance), updated_at = NOW()",
                    [$uid, $awarded]
                );

                // PTX award (fallback to 'earn' if needed)
                $insertPtx([
                    'user_id'        => $uid,
                    'policy_id'      => $policyId,
                    'type'           => 'award', // may fallback to 'earn'
                    'points'         => $awarded,
                    'amount'         => $total,
                    'reference_type' => 'order',
                    'reference_id'   => $orderId,
                    'expires_at'     => date('Y-m-d H:i:s', strtotime("+{$expiryDays} days")),
                    'meta'           => json_encode([
                        'order_id'  => $orderId,
                        'order_no'  => $order['order_no'] ?? null,
                        'branch_id' => $order['branch_id'] ?? null,
                    ]),
                    'created_at'     => $now,
                ]);

                if ($this->hasField('orders','points_awarded')) {
                    $this->orders->update($orderId, ['points_awarded' => $awarded]);
                }
            }
        }

        $db->transCommit();
    }

    /* ---------------- pages ---------------- */

    /** GET /kitchen/orders */
    public function index()
    {
        $badge = [
            'pending'   => ['label'=>'Pending',   'class'=>'secondary'],
            'confirmed' => ['label'=>'Confirmed', 'class'=>'primary'],
            'preparing' => ['label'=>'Preparing', 'class'=>'warning'],
            'ready'     => ['label'=>'Ready',     'class'=>'info'],
            'completed' => ['label'=>'Completed', 'class'=>'success'],
            'cancelled' => ['label'=>'Cancelled', 'class'=>'danger'],
        ];
        return view('kitchen/orders/board', ['badge' => $badge]);
    }

    /** GET /kitchen/orders/list (AJAX) */
    public function list()
    {
        $branchId = $this->branchId();

        $b = $this->orders
            ->select('orders.*, u.name AS customer_name, b.name AS branch_name')
            ->join('users u',    'u.id = orders.user_id',   'left')
            ->join('branches b', 'b.id = orders.branch_id', 'left')
            ->whereIn('orders.status', ['pending','confirmed','preparing','ready'])
            ->orderBy('orders.id','DESC');

        if ($branchId) $b->where('orders.branch_id', $branchId);

        $rows = $b->findAll();

        $out = [];
        foreach ($rows as $r) {
            $queue   = trim(($r['queue_prefix'] ?? 'C') . (string)($r['queue_no'] ?? ''));
            $created = $r['created_at'] ?? null;
            $out[] = [
                'id'            => (int)$r['id'],
                'order_no'      => (string)$r['order_no'],
                'queue'         => $queue,
                'status'        => (string)$r['status'],
                'total_rm'      => number_format((float)($r['total_rm'] ?? 0), 2, '.', ''),
                'created_at'    => $created,
                'created_ts'    => $created ? (strtotime($created) ?: 0) : 0,
                'branch_name'   => (string)($r['branch_name'] ?? '-'),
                'customer_name' => (string)($r['customer_name'] ?? 'Walk-in'),
                'payment'       => (string)($r['payment_status'] ?? '-'),
                'method'        => (string)($r['payment_method'] ?? '-'),
                'source'        => (string)($r['source'] ?? '-'),
            ];
        }

        return $this->response->setJSON([
            'ok'   => true,
            'rows' => $out,
            'csrf' => $this->csrfPack(),
        ]);
    }

    /** GET /kitchen/orders/detail/{id} (AJAX) */
    public function detail($id)
    {
        try {
            $id    = (int)$id;
            $order = $this->orders->find($id);
            if (!$order) {
                return $this->response->setJSON(['ok'=>false,'error'=>'Order not found','csrf'=>$this->csrfPack()])
                                      ->setStatusCode(404);
            }

            $branchId = $this->branchId();
            if ($branchId && (int)$order['branch_id'] !== $branchId) {
                return $this->response->setJSON(['ok'=>false,'error'=>'Forbidden for this branch','csrf'=>$this->csrfPack()])
                                      ->setStatusCode(403);
            }

            $items = $this->loadItemsForOrder($id);

            $queue = trim(($order['queue_prefix'] ?? 'C') . (string)($order['queue_no'] ?? ''));
            $payload = [
                'ok'            => true,
                'id'            => (int)$order['id'],
                'order_no'      => (string)($order['order_no'] ?? ''),
                'queue'         => $queue,
                'status'        => (string)($order['status'] ?? ''),
                'created_at'    => (string)($order['created_at'] ?? ''),
                'pickup_at'     => (string)($order['pickup_at'] ?? ''),
                'pickup_label'  => (string)($order['pickup_time_label'] ?? ''),
                'pickup_name'   => (string)($order['pickup_name'] ?? ''),
                'pickup_phone'  => (string)($order['pickup_phone'] ?? ''),
                'customer_name' => '',
                'branch_name'   => '',
                'payment_method'=> (string)($order['payment_method'] ?? ''),
                'payment_status'=> (string)($order['payment_status'] ?? ''),
                'source'        => (string)($order['source'] ?? ''),
                'note'          => (string)($order['note'] ?? ''),
                'voucher_code'  => (string)($order['voucher_code'] ?? ''),
                'points_spent'  => isset($order['points_spent'])   ? (int)$order['points_spent']   : null,
                'points_awarded'=> isset($order['points_awarded']) ? (int)$order['points_awarded'] : null,
                'subtotal_rm'   => (float)($order['subtotal_rm']      ?? 0),
                'packaging_fee_rm'=> (float)($order['packaging_fee_rm'] ?? 0),
                'discount_rm'   => (float)($order['discount_rm']      ?? 0),
                'rounding_rm'   => isset($order['rounding_rm']) ? (float)$order['rounding_rm'] : 0,
                'total_rm'      => (float)($order['total_rm']         ?? 0),
                'amount_paid_rm'=> isset($order['amount_paid_rm']) ? (float)$order['amount_paid_rm'] : null,
                'change_rm'     => isset($order['change_rm']) ? (float)$order['change_rm'] : null,
                'items'         => $items,
                'csrf'          => $this->csrfPack(),
            ];

            $db = $this->db();
            if ($this->hasTable('users')) {
                $u = $db->table('users')->select('name')->where('id', (int)($order['user_id'] ?? 0))->get()->getFirstRow();
                if ($u) $payload['customer_name'] = (string)$u->name;
            }
            if ($this->hasTable('branches')) {
                $b = $db->table('branches')->select('name')->where('id', (int)($order['branch_id'] ?? 0))->get()->getFirstRow();
                if ($b) $payload['branch_name'] = (string)$b->name;
            }

            return $this->response->setJSON($payload);
        } catch (\Throwable $e) {
            log_message('error', 'Kitchen detail error: {msg}', ['msg'=>$e->getMessage()]);
            return $this->response->setJSON(['ok'=>false,'error'=>$e->getMessage(),'csrf'=>$this->csrfPack()])
                                  ->setStatusCode(500);
        }
    }

    /** POST /kitchen/orders/update-status/{id} */
    public function updateStatus($id)
    {
        try {
            $id    = (int)$id;
            $order = $this->orders->find($id);
            if (!$order) {
                return $this->response->setJSON(['ok'=>false,'error'=>'Order not found','csrf'=>$this->csrfPack()])
                                      ->setStatusCode(404);
            }

            $branchId = $this->branchId();
            if ($branchId && (int)$order['branch_id'] !== $branchId) {
                return $this->response->setJSON(['ok'=>false,'error'=>'Forbidden for this branch','csrf'=>$this->csrfPack()])
                                      ->setStatusCode(403);
            }

            if (!in_array($order['status'], ['pending','confirmed','preparing','ready'], true)) {
                return $this->response->setJSON(['ok'=>false,'error'=>'Order is not active','csrf'=>$this->csrfPack()])
                                      ->setStatusCode(400);
            }

            $target = strtolower((string)$this->request->getPost('status'));
            if (!in_array($target, $this->kitchenAllowed, true)) {
                return $this->response->setJSON(['ok'=>false,'error'=>'Status not allowed','csrf'=>$this->csrfPack()])
                                      ->setStatusCode(400);
            }

            $rank = ['pending'=>0,'confirmed'=>1,'preparing'=>2,'ready'=>3,'completed'=>4,'cancelled'=>-1];
            if (($rank[$target] ?? 0) < ($rank[$order['status']] ?? 0)) {
                return $this->response->setJSON(['ok'=>false,'error'=>'Cannot move backward','csrf'=>$this->csrfPack()])
                                      ->setStatusCode(400);
            }

            // Prepare updates; if completing and payment_status exists but is empty/pending, set to paid
            $updates = [
                'status'     => $target,
                'updated_at' => date('Y-m-d H:i:s'),
                'paid_at'    => $order['paid_at'] ?: ($target === 'completed' ? date('Y-m-d H:i:s') : $order['paid_at']),
            ];
            if ($target === 'completed' && $this->hasField('orders','payment_status')) {
                $curPay = strtolower((string)($order['payment_status'] ?? ''));
                if ($curPay === '' || $curPay === 'pending') $updates['payment_status'] = 'paid';
            }

            $this->orders->update($id, $updates);
            $this->insertStatusLog($id, $target, 'Changed by kitchen');

            if ($target === 'completed') {
                $fresh = $this->orders->find($id);
                $this->finalizeCustomerCompletion($fresh);
            }

            return $this->response->setJSON(['ok'=>true,'status'=>$target,'csrf'=>$this->csrfPack()]);
        } catch (\Throwable $e) {
            log_message('error', 'Kitchen updateStatus error: {msg}', ['msg'=>$e->getMessage()]);
            return $this->response->setJSON(['ok'=>false,'error'=>$e->getMessage(),'csrf'=>$this->csrfPack()])
                                  ->setStatusCode(500);
        }
    }
}
