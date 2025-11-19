<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h3 class="fw-semibold mb-2 mb-sm-0">Point Balances</h3>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
      <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
    <?php elseif (session()->getFlashdata('error')): ?>
      <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="filter-bar mb-3 d-flex flex-wrap align-items-center gap-2">
      <input type="text" id="customSearch" class="form-control form-control-sm search-box" placeholder="Search (name, email)…">
      <div class="ms-auto d-flex flex-wrap align-items-center gap-2">
        <select id="balanceFilter" class="form-select form-select-sm filter-select">
          <option value="">All balances</option>
          <option value="positive">&gt; 0 only</option>
          <option value="zero">= 0 only</option>
        </select>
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
      <table id="tblBalances" class="table table-hover align-middle w-100">
        <thead>
          <tr>
            <th style="width:60px;">#</th>
            <th>User</th>
            <th>Points</th>
            <th>Updated At</th>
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
              <td><?= (int)($r['balance'] ?? 0) ?></td>
              <td><?= esc($r['updated_at'] ?? '-') ?></td>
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
  const t = $('#tblBalances').DataTable({
    pageLength: 10,
    order: [[2,'desc']], // sort by points desc
    dom: "<'top' t><'bottom d-flex justify-content-center' ip>",
    language: { lengthMenu: "Show _MENU_ entries", paginate: { previous: "‹", next: "›" } }
  });

  $('#customSearch').on('keyup', function(){ t.search(this.value).draw(); });

  // Points filter
  $('#balanceFilter').on('change', function(){
    const v = this.value;
    if (v === 'positive') {
      t.column(2).search('^(?!0$).*', true, false).draw(); // > 0
    } else if (v === 'zero') {
      t.column(2).search('^0$', true, false).draw(); // = 0
    } else {
      t.column(2).search('').draw();
    }
  });

  // Page size
  $('#pageSize').on('change', function(){ t.page.len(parseInt(this.value,10)).draw(); });

  // Row numbering
  const renumber = () => {
    const info = t.page.info();
    t.column(0, {page:'current'}).nodes().each((cell, i) => { cell.innerHTML = info.start + i + 1; });
  };
  t.on('draw.dt order.dt search.dt', renumber); renumber();
});
</script>

<?= $this->include('layouts/footer') ?>
