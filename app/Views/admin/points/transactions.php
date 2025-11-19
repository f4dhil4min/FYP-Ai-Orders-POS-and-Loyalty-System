<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<style>
  .pt-type.badge{font-weight:600}
  .pt-type.award{background:#d1e7dd;color:#0f5132}
  .pt-type.redeem{background:#f8d7da;color:#842029}
  .pt-type.adjust{background:#e2e3e5;color:#41464b}
  .pt-type.expire{background:#fff3cd;color:#664d03}
</style>

<div class="main-content">
  <div class="container-fluid mt-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h3 class="fw-semibold mb-2 mb-sm-0">Point Transactions</h3>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
      <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
    <?php elseif (session()->getFlashdata('error')): ?>
      <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="filter-bar mb-3 d-flex flex-wrap align-items-center gap-2">
      <input type="text" id="customSearch" class="form-control form-control-sm search-box" placeholder="Search (name, email, ref)…">
      <select id="typeFilter" class="form-select form-select-sm filter-select">
        <option value="">All types</option>
        <option value="earn">earn</option>
        <option value="redeem">redeem</option>
        <option value="adjust">adjust</option>
        <option value="expire">expire</option>
      </select>

      <div class="ms-auto d-flex flex-wrap align-items-center gap-2">
        <label class="d-flex align-items-center gap-2 show-entries mb-0">
          <span class="text-muted small">Show</span>
          <div class="custom-select">
            <select id="pageSize" class="form-select form-select-sm">
              <option>10</option><option>25</option><option>50</option><option>100</option>
            </select>
            <svg class="chev" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M7 10l5 5 5-5"></path></svg>
          </div>
          <span class="text-muted small">entries</span>
        </label>
      </div>
    </div>

    <div class="table-responsive">
      <table id="tblTx" class="table table-hover align-middle w-100">
        <thead>
          <tr>
            <th style="width:60px;">#</th>
            <th>User</th>
            <th>Type</th>
            <th>Points</th>
            <th>Amount (RM)</th>
            <th>Reference</th>
            <th>Expires At</th>
            <th>Created At</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td></td>
              <td>
                <div>
                  <a href="<?= site_url('admin/points/user/' . (int)$r['user_id']) ?>">
                    <?= esc($r['name'] ?? ('User #'.$r['user_id'])) ?>
                  </a>
                </div>
                <div class="text-muted small"><?= esc($r['email'] ?? '') ?></div>
              </td>
              <td>
                <?php $type = strtolower($r['type']); ?>
                <span class="badge pt-type <?= esc($type) ?>"><?= esc($type) ?></span>
              </td>
              <td><?= (int)$r['points'] ?></td>
              <td><?= is_null($r['amount']) ? '-' : 'RM '.number_format((float)$r['amount'], 2) ?></td>
              <td>
                <?php if (!empty($r['reference_type'])): ?>
                  <span class="text-muted small"><?= esc($r['reference_type']) ?>#<?= esc($r['reference_id'] ?? '-') ?></span>
                <?php else: ?>
                  <span class="text-muted">-</span>
                <?php endif; ?>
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

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
$(function(){
  const t = $('#tblTx').DataTable({
    pageLength: 10,
    order: [[7,'desc']], // created_at desc
    dom: "<'top' t><'bottom d-flex justify-content-center' ip>",
    language: { lengthMenu: "Show _MENU_ entries", paginate: { previous: "‹", next: "›" } }
  });

  // global search
  $('#customSearch').on('keyup', function(){ t.search(this.value).draw(); });

  // type filter (exact)
  $('#typeFilter').on('change', function(){
    const v = this.value;
    const pattern = v ? '^' + v + '$' : '';
    t.column(2).search(pattern, true, false).draw();
  });

  // page size
  $('#pageSize').on('change', function(){ t.page.len(parseInt(this.value,10)).draw(); });

  // row numbers
  const renumber = () => {
    const info = t.page.info();
    t.column(0, {page:'current'}).nodes().each((cell, i) => { cell.innerHTML = info.start + i + 1; });
  };
  t.on('draw.dt order.dt search.dt', renumber); renumber();
});
</script>

<?= $this->include('layouts/footer') ?>
