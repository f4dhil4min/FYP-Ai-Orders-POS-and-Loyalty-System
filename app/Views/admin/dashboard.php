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
        <h3 class="fw-semibold mb-1">Admin Dashboard</h3>
        <div class="text-muted">Quick overview of your business performance</div>
      </div>
      <div class="d-flex gap-2">
        <a href="<?= site_url('admin/menus/create') ?>" class="btn btn-primary btn-sm">
          <i class="bi bi-plus-circle me-1"></i> New Menu
        </a>
        <a href="<?= site_url('admin/users/create') ?>" class="btn btn-outline-secondary btn-sm">
          <i class="bi bi-person-plus me-1"></i> New User
        </a>
      </div>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
      <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
    <?php elseif (session()->getFlashdata('error')): ?>
      <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <?php
      $stats = $stats ?? [];
      $n = fn($k, $d=0) => (float)($stats[$k] ?? $d);
      $i = fn($k, $d=0) => (int)($stats[$k] ?? $d);

      $recentTopups   = $recentTopups   ?? [];
      $recentFeedback = $recentFeedback ?? [];
      $recentUsers    = $recentUsers    ?? [];
      $byBranchToday  = $byBranchToday  ?? [];
      $recentOrders   = $recentOrders   ?? [];
    ?>

    <!-- KPI Cards -->
    <div class="dash-cards mb-4">
      <!-- Sales Today -->
      <div class="dash-card">
        <div class="dc-icon bg-success-subtle text-success"><i class="bi bi-cash-coin"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Sales Today</div>
          <div class="dc-value">RM <?= number_format($n('sales_today_rm'), 2) ?></div>
        </div>
        <span class="dc-link">&nbsp;</span>
      </div>

      <!-- Paid Orders Today -->
      <div class="dash-card">
        <div class="dc-icon bg-dark-subtle text-dark"><i class="bi bi-receipt"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Paid Orders Today</div>
          <div class="dc-value"><?= number_format($i('orders_paid_today')) ?></div>
        </div>
        <span class="dc-link">&nbsp;</span>
      </div>

      <!-- Active Orders Now -->
      <div class="dash-card">
        <div class="dc-icon bg-info-subtle text-info"><i class="bi bi-kanban"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Active Orders (Live)</div>
          <div class="dc-value"><?= number_format($i('active_orders_now')) ?></div>
        </div>
        <a href="<?= site_url('admin/orders') ?>" class="dc-link">View Board <i class="bi bi-arrow-right-short"></i></a>
      </div>

      <!-- Cancelled Today -->
      <div class="dash-card">
        <div class="dc-icon bg-danger-subtle text-danger"><i class="bi bi-x-octagon"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Cancelled Today</div>
          <div class="dc-value"><?= number_format($i('cancelled_today')) ?></div>
        </div>
        <span class="dc-link">&nbsp;</span>
      </div>

      <!-- Users -->
      <div class="dash-card">
        <div class="dc-icon bg-primary-subtle text-primary"><i class="bi bi-people"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Users</div>
          <div class="dc-value"><?= number_format($i('users_total')) ?></div>
        </div>
        <a href="<?= site_url('admin/users') ?>" class="dc-link">Manage <i class="bi bi-arrow-right-short"></i></a>
      </div>

      <!-- Branches -->
      <div class="dash-card">
        <div class="dc-icon bg-success-subtle text-success"><i class="bi bi-shop"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Branches</div>
          <div class="dc-value"><?= number_format($i('branches_total')) ?></div>
        </div>
        <a href="<?= site_url('admin/branches') ?>" class="dc-link">Manage <i class="bi bi-arrow-right-short"></i></a>
      </div>

      <!-- Menus -->
      <div class="dash-card">
        <div class="dc-icon bg-warning-subtle text-warning"><i class="bi bi-menu-button-wide"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Menus</div>
          <div class="dc-value"><?= number_format($i('menus_total')) ?></div>
        </div>
        <a href="<?= site_url('admin/menus') ?>" class="dc-link">Manage <i class="bi bi-arrow-right-short"></i></a>
      </div>

      <!-- Categories -->
      <div class="dash-card">
        <div class="dc-icon bg-info-subtle text-info"><i class="bi bi-tags"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Categories</div>
          <div class="dc-value"><?= number_format($i('categories_total')) ?></div>
        </div>
        <a href="<?= site_url('admin/categories') ?>" class="dc-link">Manage <i class="bi bi-arrow-right-short"></i></a>
      </div>

      <!-- Pending Feedback -->
      <div class="dash-card">
        <div class="dc-icon bg-secondary-subtle text-secondary"><i class="bi bi-chat-dots"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Pending Feedback</div>
          <div class="dc-value"><?= number_format($i('feedback_pending')) ?></div>
        </div>
        <a href="<?= site_url('admin/feedback') ?>" class="dc-link">Moderate <i class="bi bi-arrow-right-short"></i></a>
      </div>

      <!-- Points Issued Today -->
      <div class="dash-card">
        <div class="dc-icon bg-success-subtle text-success"><i class="bi bi-coin"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Points Issued</div>
          <div class="dc-value"><?= number_format($i('points_issued_today')) ?></div>
        </div>
        <a href="<?= site_url('admin/points/transactions') ?>" class="dc-link">Details <i class="bi bi-arrow-right-short"></i></a>
      </div>

      <!-- Active Vouchers -->
      <div class="dash-card">
        <div class="dc-icon bg-dark-subtle text-dark"><i class="bi bi-ticket-perforated"></i></div>
        <div class="dc-meta">
          <div class="dc-title">Active Vouchers</div>
          <div class="dc-value"><?= number_format($i('vouchers_active')) ?></div>
        </div>
        <a href="<?= site_url('admin/vouchers') ?>" class="dc-link">Manage <i class="bi bi-arrow-right-short"></i></a>
      </div>
    </div>

    <!-- Responsive panels -->
    <div class="row g-4">
      <div class="col-12 col-xl-6">
        <div class="dash-panel">
          <div class="dp-head">
            <div class="dp-title"><i class="bi bi-wallet2 me-2"></i>Recent Wallet Top-ups</div>
            <a href="<?= site_url('admin/payments/topups') ?>" class="btn btn-sm btn-outline-secondary">View all</a>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 w-100">
              <thead>
                <tr>
                  <th>#</th>
                  <th>User</th>
                  <th>Amount</th>
                  <th>Status</th>
                  <th>Created</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$recentTopups): ?>
                  <tr><td colspan="5" class="text-muted text-center py-3">No data</td></tr>
                <?php endif; ?>
                <?php foreach ($recentTopups as $t): ?>
                  <tr>
                    <td><?= (int)($t['id'] ?? 0) ?></td>
                    <td>
                      <div><?= esc($t['user_name'] ?? 'User #'.($t['user_id'] ?? '')) ?></div>
                      <div class="small text-muted"><?= esc($t['user_email'] ?? '') ?></div>
                    </td>
                    <td>RM <?= number_format((float)($t['amount'] ?? 0), 2) ?></td>
                    <td>
                      <?php
                        $status = $t['status'] ?? 'pending';
                        $badge = ['pending'=>'warning','paid'=>'success','failed'=>'danger','cancelled'=>'secondary'][$status] ?? 'secondary';
                      ?>
                      <span class="badge text-bg-<?= $badge ?>"><?= esc($status) ?></span>
                    </td>
                    <td class="text-nowrap"><?= esc($t['created_at'] ?? '') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-12 col-xl-6">
        <div class="dash-panel">
          <div class="dp-head">
            <div class="dp-title"><i class="bi bi-chat-dots me-2"></i>Latest Feedback</div>
            <a href="<?= site_url('admin/feedback') ?>" class="btn btn-sm btn-outline-secondary">Moderate</a>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 w-100">
              <thead>
                <tr>
                  <th>#</th>
                  <th>User</th>
                  <th>Rating</th>
                  <th>Status</th>
                  <th>Created</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$recentFeedback): ?>
                  <tr><td colspan="5" class="text-muted text-center py-3">No data</td></tr>
                <?php endif; ?>
                <?php foreach ($recentFeedback as $f): ?>
                  <tr>
                    <td><?= (int)($f['id'] ?? 0) ?></td>
                    <td>
                      <div><?= esc($f['user_name'] ?? 'User #'.($f['user_id'] ?? '')) ?></div>
                      <div class="small text-muted"><?= esc($f['user_email'] ?? '') ?></div>
                    </td>
                    <td><?= (int)($f['rating'] ?? 0) ?>★</td>
                    <td>
                      <?php
                        $st = $f['status'] ?? 'published';
                        $badge = ['published'=>'success','pending'=>'warning','hidden'=>'secondary','flagged'=>'danger'][$st] ?? 'secondary';
                      ?>
                      <span class="badge text-bg-<?= $badge ?>"><?= esc($st) ?></span>
                    </td>
                    <td class="text-nowrap"><?= esc($f['created_at'] ?? '') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- By Branch (Today) -->
      <div class="col-12 col-xl-6">
        <div class="dash-panel">
          <div class="dp-head">
            <div class="dp-title"><i class="bi bi-graph-up-arrow me-2"></i>By Branch (Today — Paid & Completed)</div>
          </div>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 w-100">
              <thead>
                <tr>
                  <th>Branch</th>
                  <th class="text-end" style="width:120px;">Orders</th>
                  <th class="text-end" style="width:160px;">Sales (RM)</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$byBranchToday): ?>
                  <tr><td colspan="3" class="text-muted text-center py-3">No data</td></tr>
                <?php endif; ?>
                <?php foreach ($byBranchToday as $b): ?>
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

      <!-- Recent Paid Orders -->
      <div class="col-12 col-xl-6">
        <div class="dash-panel">
          <div class="dp-head">
            <div class="dp-title"><i class="bi bi-clock-history me-2"></i>Recent Paid Orders</div>
            <a href="<?= site_url('admin/orders') ?>" class="btn btn-sm btn-outline-secondary">View all</a>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 w-100">
              <thead>
                <tr>
                  <th>Order</th>
                  <th>Branch</th>
                  <th class="text-end" style="width:140px;">Total (RM)</th>
                  <th class="text-nowrap" style="width:170px;">Paid At</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$recentOrders): ?>
                  <tr><td colspan="4" class="text-muted text-center py-3">No data</td></tr>
                <?php endif; ?>
                <?php foreach ($recentOrders as $o): ?>
                  <tr>
                    <td class="fw-semibold"><?= esc($o['order_no'] ?: ('#'.$o['id'])) ?></td>
                    <td><?= esc($o['branch_name'] ?? '—') ?></td>
                    <td class="text-end"><?= number_format((float)($o['total_rm'] ?? 0), 2) ?></td>
                    <td class="text-nowrap"><?= esc(substr((string)($o['paid_at'] ?? ''), 0, 19)) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- New Users -->
      <div class="col-12">
        <div class="dash-panel">
          <div class="dp-head">
            <div class="dp-title"><i class="bi bi-person-plus me-2"></i>New Users</div>
            <a href="<?= site_url('admin/users') ?>" class="btn btn-sm btn-outline-secondary">Manage users</a>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 w-100">
              <thead>
                <tr>
                  <th>#</th>
                  <th>User</th>
                  <th>Role</th>
                  <th>Joined</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$recentUsers): ?>
                  <tr><td colspan="4" class="text-muted text-center py-3">No data</td></tr>
                <?php endif; ?>
                <?php foreach ($recentUsers as $u): ?>
                  <tr>
                    <td><?= (int)($u['id'] ?? 0) ?></td>
                    <td>
                      <div><?= esc($u['name'] ?? '—') ?></div>
                      <div class="small text-muted"><?= esc($u['email'] ?? '') ?></div>
                    </td>
                    <td><span class="badge bg-light text-dark"><?= esc($u['role'] ?? 'user') ?></span></td>
                    <td class="text-nowrap"><?= esc($u['created_at'] ?? '') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>

  </div>
</div>

<?= $this->include('layouts/footer') ?>
