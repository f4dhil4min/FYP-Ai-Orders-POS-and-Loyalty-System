<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

use App\Models\OrderModel;
use App\Models\OrderItemModel;
use App\Models\BranchModel;
use CodeIgniter\Database\BaseConnection;

class OrderController extends BaseController
{
    protected OrderModel $orders;
    protected OrderItemModel $items;
    protected BaseConnection $db;

    public function __construct()
    {
        $this->orders = new OrderModel();
        $this->items  = new OrderItemModel();
        $this->db     = \Config\Database::connect();
    }

    /** GET /admin/orders (active across ALL stores) */
    public function index()
    {
        $branchId = (int) ($this->request->getGet('branch_id') ?? 0);
        $q        = trim((string) ($this->request->getGet('q') ?? ''));

        $b = $this->orders
            ->select('orders.*, u.name AS customer_name, b.name AS branch_name')
            ->join('users u', 'u.id = orders.user_id', 'left')
            ->join('branches b', 'b.id = orders.branch_id', 'left')
            ->whereIn('orders.status', ['pending','confirmed','preparing','ready'])
            ->orderBy('orders.id','DESC');

        if ($branchId > 0) $b->where('orders.branch_id', $branchId);

        if ($q !== '') {
            $b->groupStart()
                  ->like('orders.order_no', $q)
                  ->orLike('u.name', $q)
                  ->orLike('b.name', $q)
               ->groupEnd();
        }

        $rows = $b->findAll();

        // Branch dropdown (active)
        $branches = model(BranchModel::class)
            ->select('id,name')
            ->where('status', 1)->orderBy('name','ASC')->findAll();

        $badge = [
            'pending'   => ['label'=>'Pending',   'class'=>'secondary'],
            'confirmed' => ['label'=>'Confirmed', 'class'=>'primary'],
            'preparing' => ['label'=>'Preparing', 'class'=>'warning'],
            'ready'     => ['label'=>'Ready',     'class'=>'info'],
            'completed' => ['label'=>'Completed', 'class'=>'success'],
            'cancelled' => ['label'=>'Cancelled', 'class'=>'danger'],
        ];

        return view('admin/orders/index', [
            'title'     => 'Active Orders (All Stores)',
            'rows'      => $rows,
            'badge'     => $badge,
            'branches'  => $branches,
            'branch_id' => $branchId,
            'q'         => $q,
        ]);
    }

    /** GET /admin/orders/history (completed+cancelled, across ALL stores) */
    public function history()
    {
        $branchId       = (int) ($this->request->getGet('branch_id') ?? 0);
        $from           = (string) ($this->request->getGet('from') ?? date('Y-m-d'));
        $to             = (string) ($this->request->getGet('to')   ?? date('Y-m-d'));
        $status         = trim((string) ($this->request->getGet('status') ?? ''));
        $paymentStatus  = trim((string) ($this->request->getGet('payment_status') ?? ''));
        $method         = trim((string) ($this->request->getGet('method') ?? ''));
        $q              = trim((string) ($this->request->getGet('q') ?? ''));

        $fromDt = $from.' 00:00:00';
        $toDt   = $to.' 23:59:59';

        // Fallback points summary (if orders.points_* are not present)
        $ptSub = "
          (
            SELECT reference_id,
                   SUM(CASE WHEN type IN ('award','earn')   THEN points ELSE 0 END) AS pts_awarded,
                   SUM(CASE WHEN type IN ('redeem')         THEN points ELSE 0 END) AS pts_spent
            FROM point_transactions
            WHERE reference_type = 'order'
            GROUP BY reference_id
          ) pt
        ";

        $b = $this->db->table('orders o')
            ->select("
                o.*,
                u.name AS customer_name,
                b.name AS branch_name,
                v.name AS voucher_name,
                COALESCE(vc.claim_code, v.code) AS voucher_code,
                pt.pts_awarded AS pts_awarded_fallback,
                pt.pts_spent   AS pts_spent_fallback
            ")
            ->join('users u', 'u.id = o.user_id', 'left')
            ->join('branches b', 'b.id = o.branch_id', 'left')
            ->join('voucher_claims vc', 'vc.id = o.voucher_claim_id', 'left')
            ->join('vouchers v', 'v.id = COALESCE(o.voucher_id, vc.voucher_id)', 'left')
            ->join($ptSub, 'pt.reference_id = o.id', 'left')
            ->where('o.created_at >=', $fromDt)
            ->where('o.created_at <=', $toDt)
            ->whereIn('o.status', ['completed','cancelled']);

        if ($branchId > 0)       $b->where('o.branch_id', $branchId);
        if ($status !== '')      $b->where('o.status', $status);
        if ($paymentStatus !== '') $b->where('o.payment_status', $paymentStatus);
        if ($method !== '')      $b->where('o.payment_method', $method);

        if ($q !== '') {
            $b->groupStart()
                  ->like('o.order_no', $q)
                  ->orLike('u.name', $q)
                  ->orLike('v.name', $q)
                  ->orLike('v.code', $q)
                  ->orLike('vc.claim_code', $q)
                  ->orLike('b.name', $q)
              ->groupEnd();
        }

        $b->orderBy('o.id', 'DESC');

        $rows = $b->get()->getResultArray();

        foreach ($rows as &$r) {
            $r['points_awarded'] = (int) ($r['points_awarded'] ?? ($r['pts_awarded_fallback'] ?? 0));
            $r['points_spent']   = (int) ($r['points_spent']   ?? ($r['pts_spent_fallback']   ?? 0));
        }

        // Filters
        $branches = model(BranchModel::class)
            ->select('id,name')->where('status',1)->orderBy('name','ASC')->findAll();

        $statusOptions     = ['completed'=>'Completed','cancelled'=>'Cancelled'];
        $payStatusOptions  = ['paid'=>'paid','pending'=>'pending','unpaid'=>'unpaid','failed'=>'failed','refunded'=>'refunded','void'=>'void'];
        $methodOptions     = ['cash'=>'Cash','ewallet'=>'eWallet','toyyibpay'=>'ToyyibPay','card'=>'Card','online'=>'Online'];

        return view('admin/orders/history', [
            'rows'             => $rows,
            'from'             => $from,
            'to'               => $to,
            'branch_id'        => $branchId,
            'branches'         => $branches,
            'status'           => $status,
            'payment_status'   => $paymentStatus,
            'method'           => $method,
            'q'                => $q,
            'statusOptions'    => $statusOptions,
            'payStatusOptions' => $payStatusOptions,
            'methodOptions'    => $methodOptions,
        ]);
    }

    /** Printing: customer */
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

        if (!$order) return redirect()->to(site_url('admin/orders'))->with('error','Order not found');

        $items = $this->items
            ->select('order_items.*, m.name AS menu_name')
            ->join('menus m','m.id = order_items.menu_id','left')
            ->where('order_id', $id)
            ->findAll();

        $isRefund = ($order['status']==='cancelled' || ($order['payment_status'] ?? '')==='refunded');

        // Reuse counter views for printing
        return view('counter/orders/print_customer', [
            'order'    => $order,
            'items'    => $items,
            'isRefund' => $isRefund,
        ]);
    }

    /** Printing: kitchen */
    public function printKitchen($id)
    {
        $order = $this->orders
            ->select('orders.*, b.name AS branch_name')
            ->join('branches b','b.id=orders.branch_id','left')
            ->find((int)$id);

        if (!$order) return redirect()->to(site_url('admin/orders'))->with('error','Order not found');

        $items = $this->items->where('order_id',$id)->findAll();

        // Reuse counter view
        return view('counter/orders/print_kitchen', [
            'order' => $order,
            'items' => $items,
        ]);
    }
}
