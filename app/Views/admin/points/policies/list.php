<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h3 class="fw-semibold mb-2 mb-sm-0">Global Points Policies</h3>
      <a href="<?= site_url('admin/points/policies/create') ?>" class="btn btn-brand">
        <i class="bi bi-plus-circle me-1"></i> Add Policy
      </a>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
      <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
    <?php elseif (session()->getFlashdata('error')): ?>
      <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <div class="filter-bar mb-3 d-flex flex-wrap align-items-center gap-2">
      <input type="text" id="customSearch" class="form-control form-control-sm search-box" placeholder="Search policy (name, code)…">
      <div class="ms-auto d-flex gap-2">
        <select id="statusFilter" class="form-select form-select-sm filter-select">
          <option value="">All Status</option>
          <option value="Enabled">Enabled</option>
          <option value="Disabled">Disabled</option>
        </select>
        <button id="bulkDeleteBtn" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Delete Selected</button>
      </div>
    </div>

    <div class="table-responsive">
      <table id="tbl" class="table table-hover align-middle w-100">
        <thead>
          <tr>
            <th style="width:35px;"><input type="checkbox" id="selectAll"></th>
            <th style="width:60px;">#</th>
            <th>Code</th>
            <th>Name</th>
            <th>Earn Rate</th>
            <th>Redeem Value</th>
            <th>Expiry (days)</th>
            <th>Status</th>
            <th class="text-center" style="width:140px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><input type="checkbox" class="row-check" value="<?= $r['id'] ?>"></td>
              <td></td>
              <td><code><?= esc($r['code']) ?></code></td>
              <td><?= esc($r['name']) ?></td>
              <td><?= number_format((float)$r['earn_rate'],4) ?> pts / RM 1</td>
              <td>RM <?= number_format((float)$r['redeem_value'],4) ?> / pt</td>
              <td><?= (int)$r['expiry_days'] ?></td>
              <td>
                <?= (int)$r['status'] ? '<span class="badge bg-success">Enabled</span>' : '<span class="badge bg-secondary">Disabled</span>' ?>
              </td>
              <td class="text-center">
                <div class="btn-group">
                  <a href="<?= site_url('admin/points/policies/edit/'.$r['id']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                  <a href="<?= site_url('admin/points/policies/delete/'.$r['id']) ?>"
                     onclick="return confirm('Delete this policy?')"
                     class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <form id="bulkDeleteForm" method="post" action="<?= site_url('admin/points/policies/bulk-delete') ?>" class="d-none">
      <?= csrf_field() ?>
    </form>

  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
$(function(){
  const t = $('#tbl').DataTable({
    pageLength:10,
    order:[[3,'asc']],
    dom:"<'top' t><'bottom d-flex justify-content-center' ip>",
    language:{ lengthMenu: "Show _MENU_ entries", paginate: { previous:"‹", next:"›" } },
    columnDefs: [{ targets:[0,8], orderable:false }]
  });

  $('#customSearch').on('keyup', function(){ t.search(this.value).draw(); });

  $('#statusFilter').on('change', function(){
    const v = this.value;
    t.column(7).search(v ? '^'+v+'$' : '', true, false).draw();
  });

  const renumber = () => {
    const info = t.page.info();
    t.column(1,{page:'current'}).nodes().each((c,i)=>c.innerHTML=info.start+i+1);
  };
  t.on('draw.dt order.dt search.dt', renumber); renumber();

  $('#selectAll').on('click', function(){
    $('#tbl tbody .row-check').prop('checked', this.checked);
  });

  $('#bulkDeleteBtn').on('click', function(){
    const ids = $('#tbl tbody .row-check:checked').map((_,el)=>el.value).get();
    if(!ids.length){ alert('No policies selected.'); return; }
    if(!confirm('Delete selected policies?')) return;

    const f=document.getElementById('bulkDeleteForm');
    f.querySelectorAll('input[name="ids[]"]').forEach(el=>el.remove());
    ids.forEach(id=>{
      const i=document.createElement('input');
      i.type='hidden'; i.name='ids[]'; i.value=id;
      f.appendChild(i);
    });
    f.submit();
  });
});
</script>

<?= $this->include('layouts/footer') ?>
