<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\I18n\Time;
use Config\Database;

class DashboardController extends BaseController
{
    public function index()
    {
        // Guard (optional, assuming route filter already enforces this)
        $user = session('user');
        if (!$user || ($user['role'] ?? '') !== 'administrator') {
            return redirect()->to('/login');
        }

        $db = Database::connect();
        $tz = 'Asia/Kuala_Lumpur';
        $todayStart = Time::today($tz)->toDateTimeString();                 // YYYY-MM-DD 00:00:00
        $todayEnd   = Time::tomorrow($tz)->subSeconds(1)->toDateTimeString(); // YYYY-MM-DD 23:59:59
        $now        = Time::now($tz)->toDateTimeString();

        // ---------- KPIs ----------
        $stats = [];

        $stats['users_total']      = (int)$db->table('users')->countAllResults();
        $stats['branches_total']   = (int)$db->table('branches')->countAllResults();
        $stats['menus_total']      = (int)$db->table('menus')->countAllResults();
        $stats['categories_total'] = (int)$db->table('categories')->countAllResults();

        // Top-ups today (paid only)
        $rowTopup = $db->table('wallet_topups')
            ->selectSum('amount', 'total')
            ->where('status', 'paid')
            ->where('paid_at >=', $todayStart)
            ->where('paid_at <=', $todayEnd)
            ->get()->getFirstRow('array');
        $stats['topups_today_rm'] = (float)($rowTopup['total'] ?? 0);

        // Pending feedback count
        $stats['feedback_pending'] = (int) $db->table('feedbacks')
            ->where('status', 'pending')
            ->countAllResults();

        // Points issued today (sum of earned points)
        $rowPts = $db->table('point_transactions')
            ->selectSum('points', 'pts')
            ->where('type', 'earn')
            ->where('created_at >=', $todayStart)
            ->where('created_at <=', $todayEnd)
            ->get()->getFirstRow('array');
        $stats['points_issued_today'] = (int)($rowPts['pts'] ?? 0);

        // Active vouchers (status=1 and window includes now)
        $stats['vouchers_active'] = (int)$db->table('vouchers')
            ->where('status', 1)
            ->groupStart()->where('start_at <=', $now)->orWhere('start_at', null)->groupEnd()
            ->groupStart()->where('end_at >=', $now)->orWhere('end_at', null)->groupEnd()
            ->countAllResults();

        // Sales today (completed & paid)
        $salesRow = $db->table('orders')
            ->select("COUNT(*) AS cnt, COALESCE(SUM(total_rm),0) AS s", false)
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->where('paid_at >=', $todayStart)
            ->where('paid_at <=', $todayEnd)
            ->get()->getFirstRow('array');
        $stats['orders_paid_today'] = (int)($salesRow['cnt'] ?? 0);
        $stats['sales_today_rm']    = (float)($salesRow['s']   ?? 0);

        // Active orders right now (across system)
        $activeStatuses = ['pending','confirmed','preparing','ready'];
        $rowActive = $db->table('orders')
            ->selectCount('*', 'cnt')
            ->whereIn('status', $activeStatuses)
            ->get()->getFirstRow('array');
        $stats['active_orders_now'] = (int)($rowActive['cnt'] ?? 0);

        // Cancelled today (based on created_at window; adjust if you track cancelled_at)
        $rowCancel = $db->table('orders')
            ->selectCount('*', 'cnt')
            ->where('status', 'cancelled')
            ->where('created_at >=', $todayStart)
            ->where('created_at <=', $todayEnd)
            ->get()->getFirstRow('array');
        $stats['cancelled_today'] = (int)($rowCancel['cnt'] ?? 0);

        // ---------- Tables (latest) ----------
        $recentTopups = $db->table('wallet_topups t')
            ->select('t.id,t.user_id,t.amount,t.status,t.created_at,u.name AS user_name,u.email AS user_email')
            ->join('users u', 'u.id = t.user_id', 'left')
            ->orderBy('t.id', 'DESC')->limit(8)->get()->getResultArray();

        $recentFeedback = $db->table('feedbacks f')
            ->select('f.id,f.user_id,f.rating,f.status,f.created_at,u.name AS user_name,u.email AS user_email')
            ->join('users u', 'u.id = f.user_id', 'left')
            ->orderBy('f.id', 'DESC')->limit(8)->get()->getResultArray();

        $recentUsers = $db->table('users')
            ->select('id,name,email,role,created_at')
            ->orderBy('id', 'DESC')->limit(8)->get()->getResultArray();

        // By Branch (today — completed & paid)
        $byBranchToday = $db->table('orders o')
            ->select('b.name AS branch_name, COUNT(*) AS c, COALESCE(SUM(o.total_rm),0) AS s', false)
            ->join('branches b', 'b.id = o.branch_id', 'left')
            ->where('o.status', 'completed')
            ->where('o.payment_status', 'paid')
            ->where('o.paid_at >=', $todayStart)
            ->where('o.paid_at <=', $todayEnd)
            ->groupBy('o.branch_id, b.name')
            ->orderBy('s', 'DESC')
            ->limit(12)
            ->get()->getResultArray();

        // Recent paid orders (latest system-wide)
        $recentOrders = $db->table('orders o')
            ->select('o.id, o.order_no, o.total_rm, o.paid_at, b.name AS branch_name')
            ->join('branches b', 'b.id = o.branch_id', 'left')
            ->where('o.status', 'completed')
            ->where('o.payment_status', 'paid')
            ->orderBy('o.paid_at', 'DESC')
            ->limit(10)
            ->get()->getResultArray();

        return view('admin/dashboard', [
            'stats'          => $stats,
            'recentTopups'   => $recentTopups,
            'recentFeedback' => $recentFeedback,
            'recentUsers'    => $recentUsers,
            'byBranchToday'  => $byBranchToday,
            'recentOrders'   => $recentOrders,
        ]);
    }
}
