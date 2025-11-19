<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h3 class="fw-semibold mb-2 mb-sm-0">All Voucher Claims</h3>
      <a class="btn btn-outline-secondary" href="<?= site_url('admin/vouchers/users') ?>"><i class="bi bi-people"></i> User Claims</a>
    </div>

    <div class="filter-bar mb-3 d-flex flex-wrap align-items-center gap-2">
      <input type="text" id="customSearch" class="form-control form-control-sm search-box" placeholder="Search (user, email, voucher)…">
      <select id="statusFilter" class="form-select form-select-sm filter-select">
        <option value="">All Status</option>
        <option value="claimed">claimed</option>
        <option value="used">used</option>
        <option value="cancelled">cancelled</option>
      </select>
    </div>

    <div class="table-responsive">
      <table id="tbl" class="table table-hover align-middle w-100">
        <thead>
          <tr>
            <th style="width:60px;">#</th>
            <th>User</th>
            <th>Voucher</th>
            <th>Claim Code</th>
            <th>Status</th>
            <th>Claimed At</th>
            <th>Used At</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
          <tr>
            <td></td>
            <td>
              <div>
                <a href="<?= site_url('admin/vouchers/user/'.(int)$r['user_id']) ?>">
                  <?= esc($r['user_name'] ?? ('User #'.$r['user_id'])) ?>
                </a>
              </div>
              <div class="text-muted small"><?= esc($r['user_email'] ?? '') ?></div>
            </td>
            <td>
              <div><?= esc($r['voucher_name'] ?? '-') ?></div>
              <div class="text-muted small"><code><?= esc($r['voucher_code'] ?? '-') ?></code></div>
            </td>
            <td><code><?= esc($r['claim_code']) ?></code></td>
            <td><?= esc($r['status']) ?></td>
            <td><?= esc($r['created_at'] ?? '-') ?></td>
            <td><?= esc($r['used_at'] ?? '-') ?></td>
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
  const t = $('#tbl').DataTable({
    pageLength: 10,
    order: [[5,'desc']],
    dom: "<'top' t><'bottom d-flex justify-content-center' ip>"
  });

  $('#customSearch').on('keyup', function(){ t.search(this.value).draw(); });

  $('#statusFilter').on('change', function(){
    const v = this.value;
    const pattern = v ? '^' + v + '$' : '';
    t.column(4).search(pattern, true, false).draw();
  });

  const renumber = () => {
    const info = t.page.info();
    t.column(0,{page:'current'}).nodes().each((c,i)=>c.innerHTML=info.start+i+1);
  };
  t.on('draw.dt order.dt search.dt', renumber); renumber();
});
</script>

<?= $this->include('layouts/footer') ?>
