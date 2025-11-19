<?php
declare(strict_types=1);

namespace App\Controllers\Kitchen;

use App\Controllers\BaseController;
use CodeIgniter\I18n\Time;
use Config\Database;

class DashboardController extends BaseController
{
    /** Kitchen users are branch-scoped; fall back to all branches if missing. */
    private function currentBranchId(): int
    {
        return (int) (session('user.branch_id') ?? session('branch_id') ?? 0);
    }

    public function index()
    {
        $branchId = $this->currentBranchId();
        $db = Database::connect();

        // ---------- Branch name (for header) ----------
        $branchName = null;
        if ($branchId > 0) {
            $row = $db->table('branches')->select('name')->where('id', $branchId)->get()->getFirstRow('array');
            $branchName = $row['name'] ?? null;
        }

        // ---------- Aggregates (single query) ----------
        $aggQb = $db->table('orders');
        if ($branchId > 0) {
            $aggQb->where('branch_id', $branchId);
        }

        $aggQb->select("
            SUM(CASE WHEN status IN ('pending','confirmed','preparing','ready') THEN 1 ELSE 0 END) AS active_count,
            SUM(CASE WHEN status = 'pending'   THEN 1 ELSE 0 END) AS pending_count,
            SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed_count,
            SUM(CASE WHEN status = 'preparing' THEN 1 ELSE 0 END) AS preparing_count,
            SUM(CASE WHEN status = 'ready'     THEN 1 ELSE 0 END) AS ready_count,
            SUM(CASE WHEN status = 'completed'
                     AND DATE(COALESCE(updated_at, created_at)) = CURDATE() THEN 1 ELSE 0 END) AS completed_today,
            SUM(CASE WHEN status = 'cancelled'
                     AND DATE(COALESCE(updated_at, created_at)) = CURDATE() THEN 1 ELSE 0 END) AS cancelled_today
        ", false);

        $agg = (array) ($aggQb->get()->getFirstRow('array') ?? []);

        // ---------- Active tickets (ordered for grouping) ----------
        $listQb = $db->table('orders')
            ->select('id, order_no, queue_no, status, created_at, pickup_time_label, note')
            ->whereIn('status', ['pending','confirmed','preparing','ready']);

        if ($branchId > 0) {
            $listQb->where('branch_id', $branchId);
        }

        // MariaDB-safe status ordering
        $listQb
            ->orderBy("
                CASE status
                    WHEN 'pending'   THEN 1
                    WHEN 'confirmed' THEN 2
                    WHEN 'preparing' THEN 3
                    WHEN 'ready'     THEN 4
                    ELSE 5
                END
            ", 'ASC', false)
            ->orderBy('queue_no', 'ASC')
            ->orderBy('created_at', 'ASC')
            ->limit(40);

        $activeTickets = $listQb->get()->getResultArray();

        $todayLabel = Time::now('Asia/Kuala_Lumpur')->toLocalizedString('MMM d, yyyy');

        return view('kitchen/dashboard', [
            'branchId'        => $branchId,
            'branchName'      => $branchName,   // ← pass to view
            'activeCount'     => (int)($agg['active_count'] ?? 0),
            'pendingCount'    => (int)($agg['pending_count'] ?? 0),
            'confirmedCount'  => (int)($agg['confirmed_count'] ?? 0),
            'preparingCount'  => (int)($agg['preparing_count'] ?? 0),
            'readyCount'      => (int)($agg['ready_count'] ?? 0),
            'completedToday'  => (int)($agg['completed_today'] ?? 0),
            'cancelledToday'  => (int)($agg['cancelled_today'] ?? 0),
            'activeTickets'   => $activeTickets,
            'todayLabel'      => $todayLabel,
        ]);
    }
}
