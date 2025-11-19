<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>

<?php
$branchId        = (int)($branchId        ?? 0);
$branchName      = $branchName ?? null;
$activeOrders    = (int)($activeOrders    ?? 0);
$branchMenus     = (int)($branchMenus     ?? 0);
$hasIsEnabled    = (bool)($hasIsEnabled   ?? false);
$enabledMenus    = isset($enabledMenus)  ? (int)$enabledMenus  : null;
$disabledMenus   = isset($disabledMenus) ? (int)$disabledMenus : null;
$revenueToday    = (float)($revenueToday  ?? 0);
$ordersPaidToday = (int)  ($ordersPaidToday ?? 0);
$pendingPayToday = (int)  ($pendingPayToday ?? 0);
$statusCounts    = is_array($statusCounts ?? null) ? $statusCounts : [];
$recent          = is_array($recent ?? null) ? $recent : [];
$todayStart      = $todayStart ?? '';
$todayEnd        = $todayEnd   ?? '';

$labelMap = [
  'pending'   => ['Pending',   'bg-secondary-subtle text-secondary'],
  'confirmed' => ['Confirmed', 'bg-primary-subtle text-primary'],
  'preparing' => ['Preparing', 'bg-warning-subtle text-warning'],
  'ready'     => ['Ready',     'bg-info-subtle text-info'],
  'completed' => ['Completed', 'bg-success-subtle text-success'],
  'cancelled' => ['Cancelled', 'bg-danger-subtle text-danger'],
];
?>

<link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css') ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<div class="main-content">
  <!-- full-width container on all breakpoints -->
  <div class="container-fluid px-3 px-sm-4 py-4">

    <?php if (session()->getFlashdata('info')): ?>
      <div class="alert alert-info"><?= session()->getFlashdata('info') ?></div>
    <?php endif; ?>

    <!-- Page Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
      <div>
        <h3 class="fw-semibold mb-1">Branch Dashboard</h3>
        <div class="text-muted">
          <?= $branchName ? 'Branch: '.esc($branchName) : 'Branch ID: '.(int)$branchId ?> • Today <?= esc($todayStart) ?> – <?= esc($todayEnd) ?>
        </div>
      </div>
      <div class="d-flex gap-2">
        <a href="<?= site_url('branch/orders') ?>" class="btn btn-primary btn-sm">
          <i class="bi bi-receipt me-1"></i> Orders
        </a>
        <a href="<?= site_url('branch/menus') ?>" class="btn btn-outline-secondary btn-sm">
          <i class="bi bi-list-ul me-1"></i> Menus
        </a>
      </div>
    </div>

    <!-- KPI Cards -->
    <div class="dash-cards mb-4">
      <div class="dash-card">
        <div class="dc-icon bg-primary-subtle text-primary"><i class="bi bi-receipt"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Active Orders</div>
          <div class="dc-value"><?= $activeOrders ?></div>
        </div>
        <a class="dc-link" href="<?= site_url('branch/orders') ?>">View Orders <i class="bi bi-arrow-right-short"></i></a>
      </div>

      <div class="dash-card">
        <div class="dc-icon bg-success-subtle text-success"><i class="bi bi-cash-coin"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Revenue Today</div>
          <div class="dc-value">RM <?= number_format($revenueToday, 2) ?></div>
          <div class="text-muted" style="font-size:.85rem"><?= $ordersPaidToday ?> paid orders</div>
        </div>
        <span class="dc-link">&nbsp;</span>
      </div>

      <div class="dash-card">
        <div class="dc-icon bg-warning-subtle text-warning"><i class="bi bi-hourglass-split"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Pending Payments (Today)</div>
          <div class="dc-value"><?= $pendingPayToday ?></div>
        </div>
        <span class="dc-link">&nbsp;</span>
      </div>

      <div class="dash-card">
        <div class="dc-icon bg-info-subtle text-info"><i class="bi bi-list-ul"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Menus Linked</div>
          <div class="dc-value"><?= $branchMenus ?></div>
          <?php if ($hasIsEnabled): ?>
            <div class="text-muted" style="font-size:.85rem">
              <span class="text-success"><?= $enabledMenus ?> enabled</span> ·
              <span class="text-secondary"><?= $disabledMenus ?> disabled</span>
            </div>
          <?php endif; ?>
        </div>
        <a class="dc-link" href="<?= site_url('branch/menus') ?>">Manage Menus <i class="bi bi-arrow-right-short"></i></a>
      </div>
    </div>

    <!-- Panels -->
    <div class="row g-4">
      <!-- Status Breakdown (Today) -->
      <div class="col-12 col-xl-6">
        <div class="dash-panel">
          <div class="dp-head">
            <div class="dp-title"><i class="bi bi-pie-chart me-2"></i>Status Breakdown (Today)</div>
            <span class="text-muted small"><?= esc($todayStart) ?> – <?= esc($todayEnd) ?></span>
          </div>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 w-100">
              <thead>
                <tr>
                  <th>Status</th>
                  <th class="text-end" style="width:140px;">Count</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($labelMap as $key => [$label, $cls]): ?>
                  <tr>
                    <td><span class="badge rounded-pill <?= $cls ?>"><?= $label ?></span></td>
                    <td class="text-end"><?= (int)($statusCounts[$key] ?? 0) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Recent Orders -->
      <div class="col-12 col-xl-6">
        <div class="dash-panel">
          <div class="dp-head">
            <div class="dp-title"><i class="bi bi-clock-history me-2"></i>Recent Orders</div>
            <a href="<?= site_url('branch/orders') ?>" class="btn btn-sm btn-outline-secondary">See all</a>
          </div>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 w-100">
              <thead>
                <tr>
                  <th style="width:110px;">Order</th>
                  <th>Status</th>
                  <th class="text-end" style="width:130px;">Total (RM)</th>
                  <th style="width:170px;">Created</th>
                  <th class="text-center" style="width:140px;">Receipt</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$recent): ?>
                  <tr><td colspan="5" class="text-muted text-center py-3">No recent orders.</td></tr>
                <?php else: ?>
                  <?php foreach ($recent as $r):
                    $st  = strtolower($r['status'] ?? '');
                    $cls = $labelMap[$st][1] ?? 'bg-secondary-subtle text-secondary';
                  ?>
                    <tr>
                      <td class="fw-semibold"><?= esc($r['order_no'] ?: ('#'.$r['id'])) ?></td>
                      <td><span class="badge rounded-pill <?= $cls ?>"><?= ucfirst($st ?: '-') ?></span></td>
                      <td class="text-end"><?= number_format((float)($r['total_rm'] ?? 0), 2) ?></td>
                      <td class="text-muted small"><?= esc($r['created_at'] ?? '-') ?></td>
                      <td class="text-center">
                        <div class="btn-group btn-group-sm">
                          <a class="btn btn-outline-dark"
                             href="<?= site_url('branch/orders/print/kitchen/'.(int)$r['id']) ?>"
                             target="_blank" rel="noopener">
                            <i class="bi bi-printer"></i> Kitchen
                          </a>
                          <a class="btn btn-outline-dark"
                             href="<?= site_url('branch/orders/print/customer/'.(int)$r['id']) ?>"
                             target="_blank" rel="noopener">
                            <i class="bi bi-printer"></i> Customer
                          </a>
                        </div>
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
