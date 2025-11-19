<?php
declare(strict_types=1);

helper(['url','html']);

$from     = $from     ?? date('Y-m-d');
$to       = $to       ?? date('Y-m-d');
$k        = $kpis     ?? ['cnt'=>0,'sum_total'=>0,'avg_total'=>0];
$byDay    = is_array($byDay    ?? null) ? $byDay    : [];
$byMethod = is_array($byMethod ?? null) ? $byMethod : [];
$byBranch = is_array($byBranch ?? null) ? $byBranch : [];
$orders   = is_array($orders   ?? null) ? $orders   : [];
?>
<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css') ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<div class="main-content">
  <div class="container-fluid px-3 px-sm-4 py-4">

    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
      <div>
        <h3 class="fw-semibold mb-1">Sales Report (All Branches)</h3>
        <div class="text-muted">Period: <?= esc($from) ?> – <?= esc($to) ?></div>
      </div>
      <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary btn-sm" href="<?= site_url('admin/reports/sales?from='.date('Y-m-d').'&to='.date('Y-m-d')) ?>">Today</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?= site_url('admin/reports/sales?from='.date('Y-m-d', strtotime('-1 day')).'&to='.date('Y-m-d', strtotime('-1 day'))) ?>">Yesterday</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?= site_url('admin/reports/sales?from='.date('Y-m-d', strtotime('-6 days')).'&to='.date('Y-m-d')) ?>">Last 7 days</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?= site_url('admin/reports/sales?from='.date('Y-m-01').'&to='.date('Y-m-t')) ?>">This Month</a>
        <a class="btn btn-primary btn-sm" target="_blank"
           href="<?= site_url('admin/reports/sales/print?from='.$from.'&to='.$to) ?>">
          <i class="bi bi-printer me-1"></i> Print
        </a>
      </div>
    </div>

    <!-- Filters -->
    <form class="row g-2 mb-3" method="get" action="<?= site_url('admin/reports/sales') ?>">
      <div class="col-auto">
        <input type="date" class="form-control form-control-sm" name="from" value="<?= esc($from) ?>">
      </div>
      <div class="col-auto">
        <input type="date" class="form-control form-control-sm" name="to" value="<?= esc($to) ?>">
      </div>
      <div class="col-auto">
        <button class="btn btn-dark btn-sm"><i class="bi bi-funnel me-1"></i> Apply</button>
      </div>
    </form>

    <!-- KPIs -->
    <div class="dash-cards mb-4">
      <div class="dash-card">
        <div class="dc-icon bg-success-subtle text-success"><i class="bi bi-cash-coin"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Gross Sales</div>
          <div class="dc-value">RM <?= number_format((float)$k['sum_total'], 2) ?></div>
        </div>
        <span class="dc-link">&nbsp;</span>
      </div>
      <div class="dash-card">
        <div class="dc-icon bg-dark-subtle text-dark"><i class="bi bi-receipt"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Paid Orders</div>
          <div class="dc-value"><?= (int)$k['cnt'] ?></div>
        </div>
        <span class="dc-link">&nbsp;</span>
      </div>
      <div class="dash-card">
        <div class="dc-icon bg-info-subtle text-info"><i class="bi bi-calculator"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Avg Ticket</div>
          <div class="dc-value">RM <?= number_format((float)$k['avg_total'], 2) ?></div>
        </div>
        <span class="dc-link">&nbsp;</span>
      </div>
    </div>

    <!-- Panels -->
    <div class="row g-4">
      <div class="col-12 col-xxl-6">
        <div class="dash-panel">
          <div class="dp-head"><div class="dp-title"><i class="bi bi-bar-chart-line me-2"></i>By Day</div></div>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 w-100">
              <thead><tr><th>Date</th><th class="text-end" style="width:120px;">Orders</th><th class="text-end" style="width:160px;">Sales (RM)</th></tr></thead>
              <tbody>
                <?php if (!$byDay): ?><tr><td colspan="3" class="text-muted text-center py-3">No data</td></tr><?php endif; ?>
                <?php foreach ($byDay as $row): ?>
                  <tr>
                    <td><?= esc($row['d']) ?></td>
                    <td class="text-end"><?= (int)$row['c'] ?></td>
                    <td class="text-end"><?= number_format((float)$row['s'], 2) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-12 col-xxl-6">
        <div class="dash-panel">
          <div class="dp-head"><div class="dp-title"><i class="bi bi-credit-card-2-front me-2"></i>By Payment Method</div></div>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 w-100">
              <thead><tr><th>Method</th><th class="text-end" style="width:120px;">Orders</th><th class="text-end" style="width:160px;">Sales (RM)</th></tr></thead>
              <tbody>
                <?php if (!$byMethod): ?><tr><td colspan="3" class="text-muted text-center py-3">No data</td></tr><?php endif; ?>
                <?php foreach ($byMethod as $row): ?>
                  <tr>
                    <td><?= esc(ucfirst($row['payment_method'] ?? '—')) ?></td>
                    <td class="text-end"><?= (int)$row['c'] ?></td>
                    <td class="text-end"><?= number_format((float)$row['s'], 2) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- By Branch -->
      <div class="col-12">
        <div class="dash-panel">
          <div class="dp-head"><div class="dp-title"><i class="bi bi-building me-2"></i>By Branch</div></div>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 w-100">
              <thead><tr><th>Branch</th><th class="text-end" style="width:140px;">Orders</th><th class="text-end" style="width:160px;">Sales (RM)</th></tr></thead>
              <tbody>
                <?php if (!$byBranch): ?><tr><td colspan="3" class="text-muted text-center py-3">No data</td></tr><?php endif; ?>
                <?php foreach ($byBranch as $b): ?>
                  <tr>
                    <td><?= esc($b['branch_name'] ?? '—') ?></td>
                    <td class="text-end"><?= (int)($b['c'] ?? 0) ?></td>
                    <td class="text-end"><?= number_format((float)($b['s'] ?? 0), 2) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Orders -->
      <div class="col-12">
        <div class="dash-panel">
          <div class="dp-head">
            <div class="dp-title"><i class="bi bi-list-ul me-2"></i>Orders (Paid & Completed)</div>
            <a class="btn btn-sm btn-outline-secondary" target="_blank"
               href="<?= site_url('admin/reports/sales/print?from='.$from.'&to='.$to) ?>">
              <i class="bi bi-printer"></i> Print
            </a>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 w-100">
              <thead>
                <tr>
                  <th>Order</th>
                  <th>Branch</th>
                  <th>Customer</th>
                  <th>Method</th>
                  <th class="text-end" style="width:160px;">Total (RM)</th>
                  <th class="text-nowrap" style="width:180px;">Paid At</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$orders): ?>
                  <tr><td colspan="6" class="text-muted text-center py-3">No orders in this range</td></tr>
                <?php else: ?>
                  <?php foreach ($orders as $o): ?>
                    <tr>
                      <td class="fw-semibold"><?= esc($o['order_no'] ?: ('#'.$o['id'])) ?></td>
                      <td><?= esc($o['branch_name'] ?? '—') ?></td>
                      <td><?= esc($o['customer_name'] ?? '—') ?></td>
                      <td><?= esc(ucfirst($o['payment_method'] ?? '—')) ?></td>
                      <td class="text-end"><?= number_format((float)$o['total_rm'], 2) ?></td>
                      <td class="text-nowrap"><?= esc(substr((string)$o['paid_at'], 0, 19)) ?></td>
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
