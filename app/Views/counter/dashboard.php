<?php
declare(strict_types=1);
/**
 * View: Counter Dashboard
 *
 * Expects:
 * - $title (string)
 * - $userName (string)
 * - $branchName (string|null)
 * - $kpis (array): active, pending, confirmed, preparing, ready, completed_today, sales_today_rm, avg_prep_min
 * - $activeMini (array): recent active orders
 * - $receiptsToday (array): recent paid/completed today
 */

helper(['url','html']);

$title      = $title      ?? 'Counter Dashboard';
$userName   = $userName   ?? (string) (session('user.name') ?? 'Counter');
$branchName = $branchName ?? null;

$k = is_array($kpis ?? null) ? $kpis : [];
$int  = fn($key, $d=0) => (int)   ($k[$key] ?? $d);
$dec2 = fn($key, $d=0) => number_format((float)($k[$key] ?? $d), 2);

// Greeting (Malaysia time)
date_default_timezone_set('Asia/Kuala_Lumpur');
$h = (int) date('G');
$greet = ($h < 12) ? 'Good Morning' : (($h < 18) ? 'Good Afternoon' : 'Good Evening');
$today = date('l, d M Y • h:i A');
?>
<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css') ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
  :root{ --brand:#E84B5F; --brand2:#FF9F6E; --muted:#6b7280; }
  .m-hero{
    background:linear-gradient(135deg,var(--brand),var(--brand2));
    color:#fff;border-radius:18px;padding:18px;
    box-shadow:0 10px 24px rgba(0,0,0,.08);
    display:flex;align-items:center;justify-content:space-between;gap:12px;
  }
  .m-hero h1{font-size:20px;margin:0 0 6px}
  .m-hero p{margin:0;opacity:.95}
  .badge-role{display:inline-block;padding:.25rem .6rem;border-radius:999px;background:#fff;color:#c7253e;font-weight:700;font-size:.8rem}
  .quick-actions{display:flex;flex-wrap:wrap;gap:10px}
  .qa-btn{
    display:inline-flex;align-items:center;gap:.45rem;padding:.55rem .9rem;border-radius:10px;
    border:1px solid #eee;background:#fff;color:#111;text-decoration:none;
    transition:transform .08s, box-shadow .2s, border-color .2s;
  }
  .qa-btn:hover{border-color:#f2b1b9;box-shadow:0 6px 18px rgba(232,75,95,.18)}
  .qa-btn.primary{background:#E84B5F;border-color:#E84B5F;color:#fff;box-shadow:0 6px 18px rgba(232,75,95,.28)}
  .qa-btn.primary:hover{transform:translateY(1px)}
</style>

<div class="main-content">
  <!-- full-width container on all breakpoints -->
  <div class="container-fluid px-3 px-sm-4 py-4">

    <!-- Page Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
      <div>
        <h3 class="fw-semibold mb-1"><?= esc($title) ?></h3>
        <div class="text-muted">Fast overview for counter operations</div>
      </div>
      <div class="d-flex gap-2">
        <a href="<?= site_url('counter/orders/create') ?>" class="btn btn-primary btn-sm">
          <i class="bi bi-plus-circle me-1"></i> New Order
        </a>
        <a href="<?= site_url('counter/orders') ?>" class="btn btn-outline-secondary btn-sm">
          <i class="bi bi-kanban me-1"></i> Active Orders
        </a>
      </div>
    </div>

    <!-- Hero -->
    <div class="m-hero mb-3">
      <div>
        <div class="badge-role">Counter</div>
        <h1><?= esc($greet) ?>, <?= esc($userName) ?>!</h1>
        <p><?= esc($today) ?><?= $branchName ? ' • Branch: '.esc($branchName) : '' ?></p>
      </div>
      <div class="quick-actions">
        <a class="qa-btn primary" href="<?= site_url('counter/orders/create') ?>"><i class="bi bi-plus-circle"></i> New Order</a>
        <a class="qa-btn" href="<?= site_url('counter/orders') ?>"><i class="bi bi-list-task"></i> Active</a>
        <a class="qa-btn" href="<?= site_url('counter/orders/history') ?>"><i class="bi bi-clock-history"></i> History</a>
      </div>
    </div>

    <!-- KPI Cards -->
    <div class="dash-cards mb-4">
      <div class="dash-card">
        <div class="dc-icon bg-info-subtle text-info"><i class="bi bi-list-task"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Active Orders</div>
          <div class="dc-value"><?= $int('active') ?></div>
        </div>
        <a href="<?= site_url('counter/orders') ?>" class="dc-link">Go to Active <i class="bi bi-arrow-right-short"></i></a>
      </div>

      <div class="dash-card">
        <div class="dc-icon bg-warning-subtle text-warning"><i class="bi bi-hourglass-split"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Pending</div>
          <div class="dc-value"><?= $int('pending') ?></div>
        </div>
        <span class="dc-link">&nbsp;</span>
      </div>

      <div class="dash-card">
        <div class="dc-icon bg-primary-subtle text-primary"><i class="bi bi-check2-square"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Confirmed</div>
          <div class="dc-value"><?= $int('confirmed') ?></div>
        </div>
        <span class="dc-link">&nbsp;</span>
      </div>

      <div class="dash-card">
        <div class="dc-icon bg-secondary-subtle text-secondary"><i class="bi bi-tools"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Preparing</div>
          <div class="dc-value"><?= $int('preparing') ?></div>
        </div>
        <span class="dc-link">&nbsp;</span>
      </div>

      <div class="dash-card">
        <div class="dc-icon bg-success-subtle text-success"><i class="bi bi-bag-check"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Ready</div>
          <div class="dc-value"><?= $int('ready') ?></div>
        </div>
        <span class="dc-link">&nbsp;</span>
      </div>

      <div class="dash-card">
        <div class="dc-icon bg-dark-subtle text-dark"><i class="bi bi-calendar2-day"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Completed Today</div>
          <div class="dc-value"><?= $int('completed_today') ?></div>
        </div>
        <span class="dc-link">&nbsp;</span>
      </div>

      <div class="dash-card">
        <div class="dc-icon bg-success-subtle text-success"><i class="bi bi-cash-coin"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Sales Today</div>
          <div class="dc-value">RM <?= $dec2('sales_today_rm') ?></div>
        </div>
        <a href="<?= site_url('counter/orders/history') ?>" class="dc-link">View History <i class="bi bi-arrow-right-short"></i></a>
      </div>

      <div class="dash-card">
        <div class="dc-icon bg-info-subtle text-info"><i class="bi bi-stopwatch"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Avg Prep Time</div>
          <div class="dc-value"><?= number_format((float)($k['avg_prep_min'] ?? 0), 1) ?> min</div>
        </div>
        <span class="dc-link">&nbsp;</span>
      </div>
    </div>

    <!-- Responsive panels: two columns on xl+, single column below -->
    <div class="row g-4">
      <!-- Active (compact) -->
      <div class="col-12 col-xl-6">
        <div class="dash-panel">
          <div class="dp-head">
            <div class="dp-title"><i class="bi bi-receipt me-2"></i>Active Orders</div>
            <a href="<?= site_url('counter/orders') ?>" class="btn btn-sm btn-outline-secondary">Open board</a>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 w-100">
              <thead>
                <tr>
                  <th>Order</th>
                  <th>Queue</th>
                  <th>Status</th>
                  <th>Created</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($activeMini ?? [])): ?>
                  <tr><td colspan="4" class="text-muted text-center py-3">No active orders</td></tr>
                <?php else: ?>
                  <?php foreach ($activeMini as $o): ?>
                    <tr>
                      <td>
                        <div class="fw-semibold"><?= esc($o['order_no'] ?: ('#'.$o['id'])) ?></div>
                        <div class="small text-muted"><?= esc($o['customer_name'] ?? '') ?></div>
                      </td>
                      <td><?= $o['queue_no'] !== null ? (int)$o['queue_no'] : '-' ?></td>
                      <td>
                        <?php
                          $s = (string)($o['status'] ?? '');
                          $map = [
                            'pending'   => 'text-warning bg-warning-subtle',
                            'confirmed' => 'text-primary bg-primary-subtle',
                            'preparing' => 'text-secondary bg-secondary-subtle',
                            'ready'     => 'text-success bg-success-subtle',
                          ];
                          $cls = 'badge rounded-pill '.($map[$s] ?? 'text-dark bg-dark-subtle');
                        ?>
                        <span class="<?= $cls ?>"><?= esc(ucfirst($s)) ?></span>
                      </td>
                      <td class="text-nowrap"><?= esc(substr((string)$o['created_at'], 0, 16)) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Today receipts -->
      <div class="col-12 col-xl-6">
        <div class="dash-panel">
          <div class="dp-head">
            <div class="dp-title"><i class="bi bi-cash-coin me-2"></i>Today’s Receipts</div>
            <a href="<?= site_url('counter/orders/history') ?>" class="btn btn-sm btn-outline-secondary">View all</a>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 w-100">
              <thead>
                <tr>
                  <th>Order</th>
                  <th>Amount</th>
                  <th>Paid At</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($receiptsToday ?? [])): ?>
                  <tr><td colspan="4" class="text-muted text-center py-3">No paid orders yet</td></tr>
                <?php else: ?>
                  <?php foreach ($receiptsToday as $r): ?>
                    <tr>
                      <td>
                        <div class="fw-semibold"><?= esc($r['order_no'] ?: ('#'.$r['id'])) ?></div>
                        <div class="small text-muted"><?= esc($r['customer_name'] ?? '') ?></div>
                      </td>
                      <td>RM <?= number_format((float)($r['total_rm'] ?? 0), 2) ?></td>
                      <td class="text-nowrap"><?= esc(substr((string)($r['paid_at'] ?? $r['updated_at'] ?? $r['created_at']), 0, 16)) ?></td>
                      <td>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('counter/orders/view/'.(int)$r['id']) ?>">
                          <i class="bi bi-receipt"></i>
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div><!-- /row -->

  </div>
</div>

<?= $this->include('layouts/footer') ?>
