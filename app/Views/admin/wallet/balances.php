<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h3 class="fw-semibold mb-2 mb-sm-0">Wallet Balances</h3>
      <a href="<?= site_url('admin/wallet/adjust') ?>" class="btn btn-brand btn-sm">
        <i class="bi bi-wallet2 me-1"></i> Adjust Wallet
      </a>
    </div>

    <div class="filter-bar mb-3 d-flex flex-wrap align-items-center gap-2">
      <input type="text" id="customSearch" class="form-control form-control-sm search-box" placeholder="Search (name, email)…">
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
      <table id="tblBalances" class="table table-hover align-middle w-100">
        <thead>
          <tr>
            <th style="width:60px;">#</th>
            <th>User</th>
            <th>Balance (RM)</th>
            <th>Updated At</th>
            <th class="text-center" style="width:140px;">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td></td>
            <td>
              <div><?= esc($r['name'] ?? ('User #'.$r['user_id'])) ?></div>
              <div class="text-muted small"><?= esc($r['email'] ?? '') ?></div>
            </td>
            <td><?= number_format((float)($r['balance'] ?? 0),2) ?></td>
            <td><?= esc($r['updated_at'] ?? '-') ?></td>
            <td class="text-center">
              <a href="<?= site_url('admin/wallet/adjust') . '?user_id=' . (int)$r['user_id'] ?>"
                 class="btn btn-brand btn-sm">
                <i class="bi bi-pencil-square me-1"></i> Adjust
              </a>
            </td>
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
    order: [[2,'desc']], // sort by Balance
    dom: "<'top' t><'bottom d-flex justify-content-center' ip>",
    columnDefs: [
      { targets: [0, 4], orderable: false } // row#, Actions
    ]
  });

  $('#customSearch').on('keyup', function(){ t.search(this.value).draw(); });
  $('#pageSize').on('change', function(){ t.page.len(parseInt(this.value,10)).draw(); });

  const renumber = () => {
    const info = t.page.info();
    t.column(0, {page:'current'}).nodes().each((c,i)=>c.innerHTML = info.start + i + 1);
  };
  t.on('draw.dt order.dt search.dt page.dt', renumber);
  renumber();
});
</script>

<?= $this->include('layouts/footer') ?>
