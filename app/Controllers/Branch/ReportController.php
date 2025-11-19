<?php
declare(strict_types=1);

namespace App\Controllers\Branch;

use App\Controllers\BaseController;
use CodeIgniter\I18n\Time;
use Config\Database;

class ReportController extends BaseController
{
    private function branchId(): int
    {
        return (int) (session('user.branch_id')
            ?? session('branch_id')
            ?? session('branch.id')
            ?? 0);
    }

    /** Normalize ?from=YYYY-MM-DD&to=YYYY-MM-DD; default: today in MYT */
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

        // Optional guard: limit to 92 days
        $fromT = Time::parse($from, $tz)->toDateTimeString();
        $toT   = Time::parse($to,   $tz)->setTime(23,59,59)->toDateTimeString();

        return [$from, $to, $fromT, $toT, $tz];
    }

    public function sales()
    {
        $branchId = $this->branchId();
        if ($branchId <= 0) {
            return redirect()->to(site_url('branch/dashboard'))->with('info', 'Select a branch first.');
        }

        [$from, $to, $fromDT, $toDT, $tz] = $this->parseRange();

        $db = Database::connect();

        // Branch name
        $bn = $db->table('branches')->select('name')->where('id', $branchId)->get()->getFirstRow('array');
        $branchName = $bn['name'] ?? null;

        // KPIs (paid + completed)
        $kpis = (array) $db->table('orders')
            ->select("
                COUNT(*)                     AS cnt,
                COALESCE(SUM(total_rm), 0)   AS sum_total,
                COALESCE(AVG(total_rm), 0)   AS avg_total
            ", false)
            ->where('branch_id', $branchId)
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->where('paid_at >=', $fromDT)
            ->where('paid_at <=', $toDT)
            ->get()->getFirstRow('array');

        // By day
        $byDay = $db->table('orders')
            ->select("DATE(paid_at) AS d, COUNT(*) AS c, COALESCE(SUM(total_rm),0) AS s", false)
            ->where('branch_id', $branchId)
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
            ->where('branch_id', $branchId)
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->where('paid_at >=', $fromDT)
            ->where('paid_at <=', $toDT)
            ->groupBy('payment_method')
            ->orderBy('s', 'DESC')
            ->get()->getResultArray();

        // Orders list (latest first)
        $orders = $db->table('orders o')
            ->select('o.id, o.order_no, o.total_rm, o.payment_method, o.paid_at, u.name AS customer_name')
            ->join('users u', 'u.id = o.user_id', 'left')
            ->where('o.branch_id', $branchId)
            ->where('o.status', 'completed')
            ->where('o.payment_status', 'paid')
            ->where('o.paid_at >=', $fromDT)
            ->where('o.paid_at <=', $toDT)
            ->orderBy('o.paid_at', 'DESC')
            ->limit(200)
            ->get()->getResultArray();

        $todayLabel = Time::now($tz)->toLocalizedString('MMM d, yyyy');

        return view('branch/reports/sales', [
            'branchId'    => $branchId,
            'branchName'  => $branchName,
            'from'        => $from,
            'to'          => $to,
            'fromDT'      => $fromDT,
            'toDT'        => $toDT,
            'kpis'        => $kpis,
            'byDay'       => $byDay,
            'byMethod'    => $byMethod,
            'orders'      => $orders,
            'todayLabel'  => $todayLabel,
        ]);
    }

    public function salesPrint()
    {
        $branchId = $this->branchId();
        if ($branchId <= 0) {
            return redirect()->to(site_url('branch/reports/sales'));
        }

        [$from, $to, $fromDT, $toDT, $tz] = $this->parseRange();
        $db = Database::connect();

        $bn = $db->table('branches')->select('name')->where('id', $branchId)->get()->getFirstRow('array');
        $branchName = $bn['name'] ?? null;

        $kpis = (array) $db->table('orders')
            ->select("COUNT(*) AS cnt, COALESCE(SUM(total_rm),0) AS sum_total, COALESCE(AVG(total_rm),0) AS avg_total", false)
            ->where('branch_id', $branchId)
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->where('paid_at >=', $fromDT)
            ->where('paid_at <=', $toDT)
            ->get()->getFirstRow('array');

        $byDay = $db->table('orders')
            ->select("DATE(paid_at) AS d, COUNT(*) AS c, COALESCE(SUM(total_rm),0) AS s", false)
            ->where('branch_id', $branchId)
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->where('paid_at >=', $fromDT)
            ->where('paid_at <=', $toDT)
            ->groupBy('DATE(paid_at)')
            ->orderBy('d', 'ASC')
            ->get()->getResultArray();

        $byMethod = $db->table('orders')
            ->select("payment_method, COUNT(*) AS c, COALESCE(SUM(total_rm),0) AS s", false)
            ->where('branch_id', $branchId)
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->where('paid_at >=', $fromDT)
            ->where('paid_at <=', $toDT)
            ->groupBy('payment_method')
            ->orderBy('s', 'DESC')
            ->get()->getResultArray();

        $orders = $db->table('orders o')
            ->select('o.id, o.order_no, o.total_rm, o.payment_method, o.paid_at, u.name AS customer_name')
            ->join('users u', 'u.id = o.user_id', 'left')
            ->where('o.branch_id', $branchId)
            ->where('o.status', 'completed')
            ->where('o.payment_status', 'paid')
            ->where('o.paid_at >=', $fromDT)
            ->where('o.paid_at <=', $toDT)
            ->orderBy('o.paid_at', 'DESC')
            ->limit(500)
            ->get()->getResultArray();

        return view('branch/reports/sales_print', [
            'branchId'   => $branchId,
            'branchName' => $branchName,
            'from'       => $from,
            'to'         => $to,
            'kpis'       => $kpis,
            'byDay'      => $byDay,
            'byMethod'   => $byMethod,
            'orders'     => $orders,
        ]);
    }
}
