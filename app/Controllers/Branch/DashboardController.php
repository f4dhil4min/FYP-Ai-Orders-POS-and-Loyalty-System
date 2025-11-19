<?php
declare(strict_types=1);

namespace App\Controllers\Branch;

use App\Controllers\BaseController;
use CodeIgniter\I18n\Time;
use Config\Database;

class DashboardController extends BaseController
{
    /** Resolve branch id (impersonation-safe) */
    private function branchId(): int
    {
        return (int) (session('user.branch_id')
            ?? session('branch_id')
            ?? session('branch.id')
            ?? 0);
    }

    public function index()
    {
        $branchId = $this->branchId();
        if ($branchId <= 0) {
            return redirect()->to(site_url('branch/menus'))
                ->with('info', 'Please select a branch first.');
        }

        $db = Database::connect();
        $tz = 'Asia/Kuala_Lumpur';

        // Branch name for header
        $b = $db->table('branches')->select('name')->where('id', $branchId)->get()->getFirstRow('array');
        $branchName = $b['name'] ?? null;

        // Today range [00:00:00, 23:59:59] in Asia/Kuala_Lumpur
        $todayStart = Time::today($tz)->toDateTimeString();                 // YYYY-MM-DD 00:00:00
        $todayEnd   = Time::tomorrow($tz)->subSeconds(1)->toDateTimeString(); // YYYY-MM-DD 23:59:59

        // ---------- Active orders count (pending/confirmed/preparing/ready)
        $activeStatuses = ['pending','confirmed','preparing','ready'];
        $row = $db->table('orders')
            ->selectCount('*', 'cnt')
            ->where('branch_id', $branchId)
            ->whereIn('status', $activeStatuses)
            ->get()
            ->getFirstRow('array');
        $activeOrders = (int)($row['cnt'] ?? 0);

        // ---------- Menus (linked rows in menu_branches)
        $mb = $db->table('menu_branches')
            ->selectCount('*','cnt')
            ->where('branch_id', $branchId)
            ->get()
            ->getFirstRow('array');
        $branchMenus = (int)($mb['cnt'] ?? 0);

        // Safe column check without touching information_schema (cPanel friendly)
        $hasIsEnabled = (bool) $db->query("SHOW COLUMNS FROM `menu_branches` LIKE 'is_enabled'")->getFirstRow();

        $enabledMenus = null;
        $disabledMenus = null;
        if ($hasIsEnabled) {
            $en = $db->table('menu_branches')
                ->selectCount('*','cnt')
                ->where('branch_id', $branchId)
                ->where('is_enabled', 1)
                ->get()->getFirstRow('array');
            $dis = $db->table('menu_branches')
                ->selectCount('*','cnt')
                ->where('branch_id', $branchId)
                ->where('is_enabled', 0)
                ->get()->getFirstRow('array');

            $enabledMenus  = (int)($en['cnt'] ?? 0);
            $disabledMenus = (int)($dis['cnt'] ?? 0);
        }

        // ---------- Today revenue (completed & paid)
        $rev = $db->table('orders')
            ->selectSum('total_rm', 'sum_total')
            ->selectCount('*', 'cnt')
            ->where('branch_id', $branchId)
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->where('paid_at >=', $todayStart)
            ->where('paid_at <=', $todayEnd)
            ->get()
            ->getFirstRow('array');
        $revenueToday     = (float)($rev['sum_total'] ?? 0.0);
        $ordersPaidToday  = (int)  ($rev['cnt']       ?? 0);

        // ---------- Pending/unpaid orders today
        $pp = $db->table('orders')
            ->selectCount('*','cnt')
            ->where('branch_id', $branchId)
            ->whereIn('payment_status', ['pending','unpaid'])
            ->where('status !=', 'cancelled')
            ->where('created_at >=', $todayStart)
            ->where('created_at <=', $todayEnd)
            ->get()
            ->getFirstRow('array');
        $pendingPayToday = (int)($pp['cnt'] ?? 0);

        // ---------- Status breakdown (today)
        $statusCounts = [
            'pending'   => 0,
            'confirmed' => 0,
            'preparing' => 0,
            'ready'     => 0,
            'completed' => 0,
            'cancelled' => 0,
        ];
        $breakdown = $db->table('orders')
            ->select('status, COUNT(*) AS c')
            ->where('branch_id', $branchId)
            ->where('created_at >=', $todayStart)
            ->where('created_at <=', $todayEnd)
            ->groupBy('status')
            ->get()->getResultArray();
        foreach ($breakdown as $b) {
            $st = strtolower((string)($b['status'] ?? ''));
            if ($st !== '' && isset($statusCounts[$st])) {
                $statusCounts[$st] = (int) $b['c'];
            }
        }

        // ---------- Recent orders (latest 8 for this branch)
        $recent = $db->table('orders o')
            ->select('o.id, o.order_no, o.status, o.payment_status, o.total_rm, o.created_at')
            ->where('o.branch_id', $branchId)
            ->orderBy('o.id', 'DESC')
            ->limit(8)
            ->get()
            ->getResultArray();

        return view('branch/dashboard', [
            'branchId'        => $branchId,
            'branchName'      => $branchName,
            'activeOrders'    => $activeOrders,
            'branchMenus'     => $branchMenus,
            'hasIsEnabled'    => $hasIsEnabled,
            'enabledMenus'    => $enabledMenus,
            'disabledMenus'   => $disabledMenus,
            'revenueToday'    => $revenueToday,
            'ordersPaidToday' => $ordersPaidToday,
            'pendingPayToday' => $pendingPayToday,
            'statusCounts'    => $statusCounts,
            'recent'          => $recent,
            'todayStart'      => $todayStart,
            'todayEnd'        => $todayEnd,
        ]);
    }
}
