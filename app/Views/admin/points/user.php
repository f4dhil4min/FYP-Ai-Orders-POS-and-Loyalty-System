<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<style>
.stat-card{border:1px solid #eee;border-radius:14px;padding:14px;background:#fff}
.stat-title{font-size:.9rem;color:#6c757d}
.stat-value{font-size:1.3rem;font-weight:700}
.pt-type.badge{font-weight:600}
.pt-type.award{background:#d1e7dd;color:#0f5132}
.pt-type.redeem{background:#f8d7da;color:#842029}
.pt-type.adjust{background:#e2e3e5;color:#41464b}
.pt-type.expire{background:#fff3cd;color:#664d03}
</style>

<div class="main-content">
  <div class="container-fluid mt-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <div>
        <h3 class="fw-semibold mb-0">User Points</h3>
        <div class="text-muted small">
          <?= esc($user['name']) ?> · <?= esc($user['email'] ?? '—') ?> · ID: <?= (int)$user['id'] ?>
        </div>
      </div>
      <a href="<?= site_url('admin/points/balances') ?>" class="btn btn-outline-secondary btn-sm">Back to Balances</a>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-md-3"><div class="stat-card">
        <div class="stat-title">Current Balance</div>
        <div class="stat-value"><?= (int)$balance ?> pts</div>
        <div class="text-muted small">Updated <?= esc($updated_at ?? '-') ?></div>
      </div></div>
      <div class="col-md-3"><div class="stat-card">
        <div class="stat-title">Total Awarded</div>
        <div class="stat-value"><?= (int)($totals['award'] ?? 0) ?> pts</div>
      </div></div>
      <div class="col-md-3"><div class="stat-card">
        <div class="stat-title">Total Redeemed</div>
        <div class="stat-value"><?= (int)($totals['redeem'] ?? 0) ?> pts</div>
      </div></div>
      <div class="col-md-3"><div class="stat-card">
        <div class="stat-title">Expired / Adjusted</div>
        <div class="stat-value">
          <?= (int)($totals['expire'] ?? 0) ?> / <?= (int)($totals['adjust'] ?? 0) ?> pts
        </div>
      </div></div>
    </div>

    <div class="card p-3">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h5 class="mb-0">Transactions</h5>
        <div class="d-flex gap-2">
          <input type="text" id="customSearch" class="form-control form-control-sm" placeholder="Search (type, ref)…" />
          <select id="typeFilter" class="form-select form-select-sm">
            <option value="">All types</option>
            <option value="award">award</option>
            <option value="redeem">redeem</option>
            <option value="adjust">adjust</option>
            <option value="expire">expire</option>
          </select>
        </div>
      </div>

      <div class="table-responsive">
        <table id="tblTx" class="table table-hover align-middle w-100">
          <thead>
            <tr>
              <th style="width:60px;">#</th>
              <th>Type</th>
              <th>Points</th>
              <th>Amount (RM)</th>
              <th>Reference</th>
              <th>Expires At</th>
              <th>Created At</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($transactions as $r): ?>
              <tr>
                <td></td>
                <td>
                  <?php $type = strtolower($r['type']); ?>
                  <span class="badge pt-type <?= esc($type) ?>"><?= esc($type) ?></span>
                </td>
                <td><?= (int)$r['points'] ?></td>
                <td><?= is_null($r['amount']) ? '-' : 'RM '.number_format((float)$r['amount'], 2) ?></td>
                <td>
                  <?php if (!empty($r['reference_type'])): ?>
                    <span class="text-muted small"><?= esc($r['reference_type']) ?>#<?= esc($r['reference_id'] ?? '-') ?></span>
                  <?php else: ?><span class="text-muted">-</span><?php endif; ?>
                </td>
                <td><?= esc($r['expires_at'] ?? '-') ?></td>
                <td><?= esc($r['created_at'] ?? '-') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
$(function(){
  const t = $('#tblTx').DataTable({
    pageLength: 10,
    order: [[6,'desc']],
    dom: "<'top' t><'bottom d-flex justify-content-center' ip>",
    language: { paginate: { previous: "‹", next: "›" } }
  });

  $('#customSearch').on('keyup', function(){ t.search(this.value).draw(); });
  $('#typeFilter').on('change', function(){
    const v = this.value;
    const pattern = v ? '^' + v + '$' : '';
    t.column(1).search(pattern, true, false).draw();
  });

  const renumber = () => {
    const info = t.page.info();
    t.column(0, {page:'current'}).nodes().each((cell, i) => { cell.innerHTML = info.start + i + 1; });
  };
  t.on('draw.dt order.dt search.dt', renumber); renumber();
});
</script>

<?= $this->include('layouts/footer') ?>
