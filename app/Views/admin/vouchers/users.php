<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h3 class="fw-semibold mb-2 mb-sm-0">User Voucher Claims</h3>
      <a class="btn btn-outline-secondary" href="<?= site_url('admin/vouchers/claims-all') ?>"><i class="bi bi-list-check"></i> All Claims</a>
    </div>

    <div class="filter-bar mb-3 d-flex flex-wrap align-items-center gap-2">
      <input type="text" id="customSearch" class="form-control form-control-sm search-box" placeholder="Search (name, email)…">
    </div>

    <div class="table-responsive">
      <table id="tbl" class="table table-hover align-middle w-100">
        <thead>
          <tr>
            <th style="width:60px;">#</th>
            <th>User</th>
            <th>Total Claims</th>
            <th>Used</th>
            <th>Last Used</th>
            <th class="text-center" style="width:120px;">Actions</th>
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
            <td><?= (int)$r['total_claims'] ?></td>
            <td><?= (int)$r['used_count'] ?></td>
            <td><?= esc($r['last_used_at'] ?? '-') ?></td>
            <td class="text-center">
              <a href="<?= site_url('admin/vouchers/user/'.(int)$r['user_id']) ?>" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-eye"></i> View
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
  const t = $('#tbl').DataTable({
    pageLength: 10,
    order: [[2,'desc']],
    dom: "<'top' t><'bottom d-flex justify-content-center' ip>"
  });

  $('#customSearch').on('keyup', function(){ t.search(this.value).draw(); });

  const renumber = () => {
    const info = t.page.info();
    t.column(0,{page:'current'}).nodes().each((c,i)=>c.innerHTML=info.start+i+1);
  };
  t.on('draw.dt order.dt search.dt', renumber); renumber();
});
</script>

<?= $this->include('layouts/footer') ?>
