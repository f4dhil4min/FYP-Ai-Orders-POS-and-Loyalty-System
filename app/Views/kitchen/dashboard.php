<?php
declare(strict_types=1);
/** @var int $branchId */
/** @var string|null $branchName */
/** @var int $activeCount $pendingCount $confirmedCount $preparingCount $readyCount $completedToday $cancelledToday */
/** @var array $activeTickets $recentToday */
/** @var string $todayLabel */

helper(['url','html']);

/** Group tickets by status for a tidy layout */
$grouped = [
  'pending'   => [],
  'confirmed' => [],
  'preparing' => [],
  'ready'     => [],
];
foreach (($activeTickets ?? []) as $t) {
  $s = (string)($t['status'] ?? '');
  if (isset($grouped[$s])) $grouped[$s][] = $t;
}
?>
<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css') ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<div class="main-content">
  <!-- full-width container on all breakpoints -->
  <div class="container-fluid px-3 px-sm-4 py-4">

    <!-- Page Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
      <div>
        <h3 class="fw-semibold mb-1">Kitchen Dashboard</h3>
        <div class="text-muted">
          <?= $branchName ? 'Branch: ' . esc($branchName) : 'All Branches' ?> • Live overview for kitchen operations
        </div>
      </div>
      <div class="d-flex gap-2">
        <a href="<?= site_url('kitchen/orders') ?>" class="btn btn-primary btn-sm">
          <i class="bi bi-kanban me-1"></i> Open Active Board
        </a>
        <button class="btn btn-outline-secondary btn-sm" onclick="location.reload()">
          <i class="bi bi-arrow-repeat me-1"></i> Refresh
        </button>
      </div>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
      <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
    <?php elseif (session()->getFlashdata('error')): ?>
      <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <!-- KPI Cards -->
    <div class="dash-cards mb-4">
      <div class="dash-card">
        <div class="dc-icon bg-info-subtle text-info"><i class="bi bi-list-task"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Active Orders</div>
          <div class="dc-value"><?= (int)($activeCount ?? 0) ?></div>
        </div>
        <a href="<?= site_url('kitchen/orders') ?>" class="dc-link">Go to Active Board <i class="bi bi-arrow-right-short"></i></a>
      </div>

      <div class="dash-card">
        <div class="dc-icon bg-warning-subtle text-warning"><i class="bi bi-hourglass-split"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Pending</div>
          <div class="dc-value"><?= (int)($pendingCount ?? 0) ?></div>
        </div>
        <span class="dc-link">&nbsp;</span>
      </div>

      <div class="dash-card">
        <div class="dc-icon bg-primary-subtle text-primary"><i class="bi bi-check2-square"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Confirmed</div>
          <div class="dc-value"><?= (int)($confirmedCount ?? 0) ?></div>
        </div>
        <span class="dc-link">&nbsp;</span>
      </div>

      <div class="dash-card">
        <div class="dc-icon bg-secondary-subtle text-secondary"><i class="bi bi-tools"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Preparing</div>
          <div class="dc-value"><?= (int)($preparingCount ?? 0) ?></div>
        </div>
        <span class="dc-link">&nbsp;</span>
      </div>

      <div class="dash-card">
        <div class="dc-icon bg-success-subtle text-success"><i class="bi bi-bag-check"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Ready</div>
          <div class="dc-value"><?= (int)($readyCount ?? 0) ?></div>
        </div>
        <span class="dc-link">&nbsp;</span>
      </div>

      <div class="dash-card">
        <div class="dc-icon bg-dark-subtle text-dark"><i class="bi bi-calendar2-day"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Today (Done / Cancel)</div>
          <div class="dc-value"><?= (int)($completedToday ?? 0) ?> / <?= (int)($cancelledToday ?? 0) ?></div>
        </div>
        <span class="dc-link">&nbsp;</span>
      </div>
    </div>

    <!-- Responsive panels: two columns on xl+, single column below -->
    <div class="row g-4">
      <div class="col-12 col-xl-6">
        <div class="dash-panel">
          <div class="dp-head">
            <div class="dp-title"><i class="bi bi-receipt-cutoff me-2"></i>Active Tickets</div>
            <span class="text-muted small">Grouped by status • Latest 40</span>
          </div>

          <div class="p-3">
            <?php
              $statusOrder = [
                'pending'   => ['label' => 'Pending',   'cls' => 'text-warning bg-warning-subtle',   'count' => (int)($pendingCount ?? 0)],
                'confirmed' => ['label' => 'Confirmed', 'cls' => 'text-primary bg-primary-subtle',   'count' => (int)($confirmedCount ?? 0)],
                'preparing' => ['label' => 'Preparing', 'cls' => 'text-secondary bg-secondary-subtle','count' => (int)($preparingCount ?? 0)],
                'ready'     => ['label' => 'Ready',     'cls' => 'text-success bg-success-subtle',   'count' => (int)($readyCount ?? 0)],
              ];
              $hasAny = !empty($grouped['pending']) || !empty($grouped['confirmed']) || !empty($grouped['preparing']) || !empty($grouped['ready']);
            ?>

            <?php if ($hasAny): ?>
              <?php foreach ($statusOrder as $code => $meta): ?>
                <?php if (empty($grouped[$code])) continue; ?>
                <div class="d-flex justify-content-between align-items-center mb-2 mt-2">
                  <div class="fw-semibold">
                    <span class="badge rounded-pill <?= esc($meta['cls']) ?>"><?= esc($meta['label']) ?></span>
                  </div>
                  <div class="text-muted small"><?= (int)$meta['count'] ?> ticket(s)</div>
                </div>

                <div class="table-responsive mb-3">
                  <table class="table table-sm table-hover align-middle mb-0 w-100">
                    <thead>
                      <tr>
                        <th>Order</th>
                        <th>Queue</th>
                        <th>Created</th>
                        <th>Pickup</th>
                        <th>Note</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($grouped[$code] as $t): ?>
                        <tr>
                          <td>
                            <div class="fw-semibold"><?= esc($t['order_no'] ?: ('#'.$t['id'])) ?></div>
                            <div class="small text-muted">ID: <?= (int)$t['id'] ?></div>
                          </td>
                          <td><?= $t['queue_no'] !== null ? (int)$t['queue_no'] : '-' ?></td>
                          <td class="text-nowrap"><?= esc(substr((string)$t['created_at'], 0, 16)) ?></td>
                          <td class="text-nowrap"><?= esc((string)($t['pickup_time_label'] ?? '')) ?: '-' ?></td>
                          <td><?= esc((string)($t['note'] ?? '')) ?: '-' ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endforeach; ?>
            <?php else: ?>
              <div class="text-muted">No active tickets right now.</div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="col-12 col-xl-6">
        <div class="dash-panel">
          <div class="dp-head">
            <div class="dp-title"><i class="bi bi-calendar-check me-2"></i>Today’s Orders</div>
            <span class="text-muted small"><?= esc($todayLabel) ?></span>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 w-100">
              <thead>
                <tr>
                  <th>Order</th>
                  <th>Queue</th>
                  <th>Status</th>
                  <th>Updated</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($recentToday ?? [])): ?>
                  <tr><td colspan="4" class="text-muted text-center py-3">No orders today</td></tr>
                <?php else: ?>
                  <?php foreach ($recentToday as $o): ?>
                    <tr>
                      <td>
                        <div class="fw-semibold"><?= esc($o['order_no'] ?: ('#'.$o['id'])) ?></div>
                        <div class="small text-muted"><?= esc($o['customer_name'] ?? '') ?></div>
                      </td>
                      <td><?= $o['queue_no'] !== null ? (int)$o['queue_no'] : '-' ?></td>
                      <td>
                        <?php
                          $s = (string)($o['status'] ?? '');
                          $cls = 'badge rounded-pill ';
                          $map = [
                            'pending'   => 'text-warning bg-warning-subtle',
                            'confirmed' => 'text-primary bg-primary-subtle',
                            'preparing' => 'text-secondary bg-secondary-subtle',
                            'ready'     => 'text-success bg-success-subtle',
                            'completed' => 'text-success bg-success-subtle',
                            'cancelled' => 'text-dark bg-dark-subtle',
                          ];
                          $cls .= $map[$s] ?? 'text-dark bg-dark-subtle';
                        ?>
                        <span class="<?= $cls ?>"><?= esc(ucfirst($s)) ?></span>
                      </td>
                      <td class="text-nowrap"><?= esc(substr((string)($o['updated_at'] ?? $o['created_at']), 0, 16)) ?></td>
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
