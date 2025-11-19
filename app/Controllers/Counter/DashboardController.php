<?php
declare(strict_types=1);

namespace App\Controllers\Counter;

use App\Controllers\BaseController;
use App\Models\BranchModel;
use Config\Database;

class DashboardController extends BaseController
{
    public function index()
    {
        // Basic context (filters should already enforce role:counter)
        $userName   = (string) (session('user.name') ?? 'Counter');
        $branchId   = (int)   (session('user.branch_id') ?? 0);
        $branchName = null;

        if ($branchId > 0) {
            $b = (new BranchModel())->find($branchId);
            $branchName = $b['name'] ?? null;
        }

        $db = Database::connect();

        // ---------- KPI Aggregates ----------
        $aggQb = $db->table('orders');
        if ($branchId > 0) $aggQb->where('branch_id', $branchId);

        $aggQb->select("
            SUM(CASE WHEN status IN ('pending','confirmed','preparing','ready') THEN 1 ELSE 0 END) AS active,
            SUM(CASE WHEN status = 'pending'   THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed,
            SUM(CASE WHEN status = 'preparing' THEN 1 ELSE 0 END) AS preparing,
            SUM(CASE WHEN status = 'ready'     THEN 1 ELSE 0 END) AS ready
        ", false);
        $agg = (array) ($aggQb->get()->getFirstRow('array') ?? []);

        // Completed + Sales today (paid/completed)
        $salesQb = $db->table('orders');
        if ($branchId > 0) $salesQb->where('branch_id', $branchId);
        $salesQb->select("
            SUM(CASE WHEN status='completed' AND DATE(COALESCE(paid_at, updated_at, created_at)) = CURDATE() THEN 1 ELSE 0 END) AS completed_today,
            SUM(CASE WHEN status='completed' AND payment_status='paid' AND DATE(COALESCE(paid_at, updated_at, created_at)) = CURDATE()
                     THEN total_rm ELSE 0 END) AS sales_today_rm
        ", false);
        $sales = (array) ($salesQb->get()->getFirstRow('array') ?? []);

        // Avg prep time today (approx: created_at -> updated_at on completed today)
        $avgQb = $db->table('orders');
        if ($branchId > 0) $avgQb->where('branch_id', $branchId);
        $avgQb->select("
            AVG(
              CASE
                WHEN status='completed' AND updated_at IS NOT NULL
                THEN TIMESTAMPDIFF(MINUTE, created_at, updated_at)
                ELSE NULL
              END
            ) AS avg_prep_min
        ", false)
        ->where("DATE(COALESCE(updated_at, created_at)) = CURDATE()", null, false);
        $avg = (array) ($avgQb->get()->getFirstRow('array') ?? []);

        $kpis = array_merge(
            [
                'active' => 0, 'pending' => 0, 'confirmed' => 0,
                'preparing' => 0, 'ready' => 0,
                'completed_today' => 0, 'sales_today_rm' => 0.0, 'avg_prep_min' => 0.0,
            ],
            $agg, $sales, $avg
        );

        // ---------- Mini Active list ----------
        $activeQb = $db->table('orders o')
            ->select('o.id, o.order_no, o.queue_no, o.status, o.created_at, u.name AS customer_name')
            ->join('users u', 'u.id = o.user_id', 'left')
            ->whereIn('o.status', ['pending','confirmed','preparing','ready']);
        if ($branchId > 0) $activeQb->where('o.branch_id', $branchId);
        $activeMini = $activeQb
            ->orderBy("
                CASE o.status
                    WHEN 'pending'   THEN 1
                    WHEN 'confirmed' THEN 2
                    WHEN 'preparing' THEN 3
                    WHEN 'ready'     THEN 4
                    ELSE 5
                END
            ", 'ASC', false)
            ->orderBy('o.queue_no', 'ASC')
            ->orderBy('o.created_at', 'ASC')
            ->limit(8)
            ->get()
            ->getResultArray();

        // ---------- Today’s Receipts ----------
        $recQb = $db->table('orders o')
            ->select('o.id, o.order_no, o.total_rm, o.paid_at, o.updated_at, o.created_at, u.name AS customer_name')
            ->join('users u', 'u.id = o.user_id', 'left')
            ->where('o.payment_status', 'paid')
            ->where("DATE(COALESCE(o.paid_at, o.updated_at, o.created_at)) = CURDATE()", null, false);
        if ($branchId > 0) $recQb->where('o.branch_id', $branchId);
        $receiptsToday = $recQb
            ->orderBy('o.paid_at', 'DESC')
            ->orderBy('o.updated_at', 'DESC')
            ->orderBy('o.created_at', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();

        return view('counter/dashboard', [
            'title'         => 'Counter Dashboard',
            'userName'      => $userName,
            'branchName'    => $branchName,
            'kpis'          => $kpis,
            'activeMini'    => $activeMini,
            'receiptsToday' => $receiptsToday,
        ]);
    }
}
