<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h3 class="fw-semibold mb-2 mb-sm-0">Feedback Management</h3>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
      <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
    <?php elseif (session()->getFlashdata('error')): ?>
      <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="filter-bar mb-3 d-flex flex-wrap align-items-center gap-2">
      <input type="text" id="customSearch" class="form-control form-control-sm search-box" placeholder="Search (user, email, comment)…">
      <select id="statusFilter" class="form-select form-select-sm filter-select">
        <option value="">All Status</option>
        <option value="published">published</option>
        <option value="pending">pending</option>
        <option value="hidden">hidden</option>
        <option value="flagged">flagged</option>
      </select>
      <select id="ratingFilter" class="form-select form-select-sm filter-select">
        <option value="">All ratings</option>
        <option value="5">5★</option>
        <option value="4">4★</option>
        <option value="3">3★</option>
        <option value="2">2★</option>
        <option value="1">1★</option>
      </select>
      <div class="ms-auto d-flex flex-wrap align-items-center gap-2">
        <button id="bulkDeleteBtn" class="btn btn-outline-danger btn-sm">
          <i class="bi bi-trash"></i> Delete Selected
        </button>
      </div>
    </div>

    <div class="table-responsive">
      <table id="tbl" class="table table-hover align-middle w-100">
        <thead>
          <tr>
            <th style="width:35px;"><input type="checkbox" id="selectAll"></th>
            <th style="width:60px;">#</th>
            <th>User</th>
            <th>Order #</th>
            <th>Branch</th>
            <th>Rating</th>
            <th>Comment</th>
            <th>Status</th>
            <th>Created</th>
            <th class="text-center" style="width:140px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><input type="checkbox" class="row-check" value="<?= $r['id'] ?>"></td>
              <td></td>
              <td>
                <div><?= esc($r['user_name'] ?? ('User #'.$r['user_id'])) ?></div>
                <div class="text-muted small"><?= esc($r['user_email'] ?? '') ?></div>
              </td>
              <td>#<?= (int)$r['order_id'] ?></td>
              <td><?= esc($r['branch_name'] ?? '-') ?></td>
              <td><?= (int)$r['rating'] ?>★</td>
              <td><?= esc(mb_strimwidth((string)($r['comment'] ?? ''), 0, 60, '…')) ?></td>
              <td><span class="badge text-bg-<?= [
                    'published'=>'success','pending'=>'warning','hidden'=>'secondary','flagged'=>'danger'
                  ][$r['status']] ?? 'secondary' ?>"><?= esc($r['status']) ?></span></td>
              <td><?= esc($r['created_at']) ?></td>
              <td class="text-center">
                <div class="btn-group">
                  <a href="<?= site_url('admin/feedback/view/'.$r['id']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                  <a href="<?= site_url('admin/feedback/delete/'.$r['id']) ?>" onclick="return confirm('Delete this feedback?')" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Bulk delete form -->
    <form id="bulkDeleteForm" method="post" action="<?= site_url('admin/feedback/bulk-delete') ?>" class="d-none">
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
    pageLength: 10,
    order: [[9,'desc']],
    dom: "<'top' t><'bottom d-flex justify-content-center' ip>"
  });

  $('#customSearch').on('keyup', function(){ t.search(this.value).draw(); });
  $('#statusFilter').on('change', function(){ t.column(7).search(this.value).draw(); });
  $('#ratingFilter').on('change', function(){ const v=this.value; t.column(5).search(v? '^'+v+'$':'' , true, false).draw(); });

  const renumber = () => { const info=t.page.info(); t.column(1,{page:'current'}).nodes().each((c,i)=>c.innerHTML=info.start+i+1); };
  t.on('draw.dt order.dt search.dt', renumber); renumber();

  $('#selectAll').on('click', function(){ $('#tbl tbody .row-check').prop('checked', this.checked); });
  $('#bulkDeleteBtn').on('click', function(){
    const ids = $('#tbl tbody .row-check:checked').map((_,el)=>el.value).get();
    if(!ids.length){ alert('No feedback selected.'); return; }
    if(!confirm('Delete selected feedback?')) return;
    const f=document.getElementById('bulkDeleteForm');
    f.querySelectorAll('input[name="ids[]"]').forEach(el=>el.remove());
    ids.forEach(id=>{ const i=document.createElement('input'); i.type='hidden'; i.name='ids[]'; i.value=id; f.appendChild(i); });
    f.submit();
  });
});
</script>

<?= $this->include('layouts/footer') ?>
