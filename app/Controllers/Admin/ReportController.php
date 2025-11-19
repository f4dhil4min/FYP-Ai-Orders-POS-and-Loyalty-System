<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\I18n\Time;
use Config\Database;

class ReportController extends BaseController
{
    /** Normalize ?from=YYYY-MM-DD&to=YYYY-MM-DD; default: today (MYT) */
    private function parseRange(): array
    {
        $tz = 'Asia/Kuala_Lumpur';
        $from = (string) ($this->request->getGet('from') ?? '');
        $to   = (string) ($this->request->getGet('to')   ?? '');

        $isDate = static fn($s) => (bool) preg_match('~^\d{4}-\d{2}-\d{2}$~', $s);

        if (!$isDate($from) || !$isDate($to)) {
            $from = Time::today($tz)->toDateString();
            $to   = Time::today($tz)->toDateString();
        }
        if ($from > $to) { [$from, $to] = [$to, $from]; }

        $fromDT = Time::parse($from, $tz)->toDateTimeString();                         // 00:00:00
        $toDT   = Time::parse($to,   $tz)->setTime(23,59,59)->toDateTimeString();     // 23:59:59

        return [$from, $to, $fromDT, $toDT, $tz];
    }

    public function sales()
    {
        // Optional guard
        $user = session('user');
        if (!$user || ($user['role'] ?? '') !== 'administrator') {
            return redirect()->to('/login');
        }

        [$from, $to, $fromDT, $toDT] = $this->parseRange();
        $db = Database::connect();

        // KPIs (completed & paid across all branches)
        $kpis = (array) $db->table('orders')
            ->select("COUNT(*) AS cnt, COALESCE(SUM(total_rm),0) AS sum_total, COALESCE(AVG(total_rm),0) AS avg_total", false)
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->where('paid_at >=', $fromDT)
            ->where('paid_at <=', $toDT)
            ->get()->getFirstRow('array');

        // By day
        $byDay = $db->table('orders')
            ->select("DATE(paid_at) AS d, COUNT(*) AS c, COALESCE(SUM(total_rm),0) AS s", false)
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->where('paid_at >=', $fromDT)
            ->where('paid_at <=', $toDT)
            ->groupBy('DATE(paid_at)')
            ->orderBy('d', 'ASC')
            ->get()->getResultArray();

        // By payment method
        $byMethod = $db->table('orders')
            ->select("payment_method, COUNT(*) AS c, COALESCE(SUM(total_rm),0) AS s", false)
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->where('paid_at >=', $fromDT)
            ->where('paid_at <=', $toDT)
            ->groupBy('payment_method')
            ->orderBy('s', 'DESC')
            ->get()->getResultArray();

        // By branch
        $byBranch = $db->table('orders o')
            ->select("b.name AS branch_name, COUNT(*) AS c, COALESCE(SUM(o.total_rm),0) AS s", false)
            ->join('branches b', 'b.id = o.branch_id', 'left')
            ->where('o.status', 'completed')
            ->where('o.payment_status', 'paid')
            ->where('o.paid_at >=', $fromDT)
            ->where('o.paid_at <=', $toDT)
            ->groupBy('o.branch_id, b.name')
            ->orderBy('s', 'DESC')
            ->get()->getResultArray();

        // Orders list (latest paid, all branches)
        $orders = $db->table('orders o')
            ->select('o.id, o.order_no, o.total_rm, o.payment_method, o.paid_at, b.name AS branch_name, u.name AS customer_name')
            ->join('branches b', 'b.id = o.branch_id', 'left')
            ->join('users u',    'u.id = o.user_id',   'left')
            ->where('o.status', 'completed')
            ->where('o.payment_status', 'paid')
            ->where('o.paid_at >=', $fromDT)
            ->where('o.paid_at <=', $toDT)
            ->orderBy('o.paid_at', 'DESC')
            ->limit(400)
            ->get()->getResultArray();

        return view('admin/reports/sales', [
            'from'      => $from,
            'to'        => $to,
            'kpis'      => $kpis,
            'byDay'     => $byDay,
            'byMethod'  => $byMethod,
            'byBranch'  => $byBranch,
            'orders'    => $orders,
        ]);
    }

    public function salesPrint()
    {
        $user = session('user');
        if (!$user || ($user['role'] ?? '') !== 'administrator') {
            return redirect()->to('/login');
        }

        [$from, $to, $fromDT, $toDT] = $this->parseRange();
        $db = Database::connect();

        $kpis = (array) $db->table('orders')
            ->select("COUNT(*) AS cnt, COALESCE(SUM(total_rm),0) AS sum_total, COALESCE(AVG(total_rm),0) AS avg_total", false)
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->where('paid_at >=', $fromDT)
            ->where('paid_at <=', $toDT)
            ->get()->getFirstRow('array');

        $byDay = $db->table('orders')
            ->select("DATE(paid_at) AS d, COUNT(*) AS c, COALESCE(SUM(total_rm),0) AS s", false)
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->where('paid_at >=', $fromDT)
            ->where('paid_at <=', $toDT)
            ->groupBy('DATE(paid_at)')
            ->orderBy('d', 'ASC')
            ->get()->getResultArray();

        $byMethod = $db->table('orders')
            ->select("payment_method, COUNT(*) AS c, COALESCE(SUM(total_rm),0) AS s", false)
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->where('paid_at >=', $fromDT)
            ->where('paid_at <=', $toDT)
            ->groupBy('payment_method')
            ->orderBy('s', 'DESC')
            ->get()->getResultArray();

        $byBranch = $db->table('orders o')
            ->select("b.name AS branch_name, COUNT(*) AS c, COALESCE(SUM(o.total_rm),0) AS s", false)
            ->join('branches b', 'b.id = o.branch_id', 'left')
            ->where('o.status', 'completed')
            ->where('o.payment_status', 'paid')
            ->where('o.paid_at >=', $fromDT)
            ->where('o.paid_at <=', $toDT)
            ->groupBy('o.branch_id, b.name')
            ->orderBy('s', 'DESC')
            ->get()->getResultArray();

        $orders = $db->table('orders o')
            ->select('o.id, o.order_no, o.total_rm, o.payment_method, o.paid_at, b.name AS branch_name, u.name AS customer_name')
            ->join('branches b', 'b.id = o.branch_id', 'left')
            ->join('users u',    'u.id = o.user_id',   'left')
            ->where('o.status', 'completed')
            ->where('o.payment_status', 'paid')
            ->where('o.paid_at >=', $fromDT)
            ->where('o.paid_at <=', $toDT)
            ->orderBy('o.paid_at', 'DESC')
            ->limit(800)
            ->get()->getResultArray();

        return view('admin/reports/sales_print', [
            'from'      => $from,
            'to'        => $to,
            'kpis'      => $kpis,
            'byDay'     => $byDay,
            'byMethod'  => $byMethod,
            'byBranch'  => $byBranch,
            'orders'    => $orders,
        ]);
    }
}
