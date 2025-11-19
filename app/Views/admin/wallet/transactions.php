<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h3 class="fw-semibold mb-2 mb-sm-0">Wallet Transactions</h3>
    </div>

    <div class="filter-bar mb-3 d-flex flex-wrap align-items-center gap-2">
      <input type="text" id="customSearch" class="form-control form-control-sm search-box" placeholder="Search (name, email, ref)…">
      <select id="typeFilter" class="form-select form-select-sm filter-select">
        <option value="">All types</option>
        <option value="topup">topup</option>
        <option value="spend">spend</option>
        <option value="refund">refund</option>
        <option value="adjust">adjust</option>
      </select>
      <select id="statusFilter" class="form-select form-select-sm filter-select">
        <option value="">All status</option>
        <option value="pending">pending</option>
        <option value="success">success</option>
        <option value="failed">failed</option>
        <option value="void">void</option>
      </select>
    </div>

    <div class="table-responsive">
      <table id="tblTx" class="table table-hover align-middle w-100">
        <thead>
          <tr>
            <th style="width:60px;">#</th>
            <th>User</th>
            <th>Type</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Gateway</th>
            <th>Ref</th>
            <th>Created At</th>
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
            <td><?= esc($r['type']) ?></td>
            <td>RM <?= number_format((float)$r['amount'],2) ?></td>
            <td><?= esc($r['status']) ?></td>
            <td><?= esc($r['gateway'] ?? '-') ?></td>
            <td><code><?= esc($r['gateway_ref'] ?? '-') ?></code></td>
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
    order: [[7,'desc']],
    dom: "<'top' t><'bottom d-flex justify-content-center' ip>"
  });
  $('#customSearch').on('keyup', function(){ t.search(this.value).draw(); });
  $('#typeFilter').on('change', function(){ const v=this.value; t.column(2).search(v? '^'+v+'$':'', true, false).draw(); });
  $('#statusFilter').on('change', function(){ const v=this.value; t.column(4).search(v? '^'+v+'$':'', true, false).draw(); });
  const renumber = () => { const info=t.page.info(); t.column(0,{page:'current'}).nodes().each((c,i)=>c.innerHTML=info.start+i+1); };
  t.on('draw.dt order.dt search.dt', renumber); renumber();
});
</script>

<?= $this->include('layouts/footer') ?>
