<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h3 class="fw-semibold mb-2 mb-sm-0">Memberships</h3>
      <a href="<?= site_url('admin/memberships/create') ?>" class="btn btn-brand">
        <i class="bi bi-plus-circle me-1"></i> Create Membership
      </a>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
      <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
    <?php elseif (session()->getFlashdata('error')): ?>
      <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <div class="filter-bar mb-3 d-flex flex-wrap align-items-center gap-2">
      <input type="text" id="customSearch" class="form-control form-control-sm search-box" placeholder="Search (name, email, code)…">
      <select id="statusFilter" class="form-select form-select-sm filter-select">
        <option value="">All Status</option>
        <option value="Active">Active</option>
        <option value="Disabled">Disabled</option>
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
            <th>Member</th>
            <th>Card No</th>
            <th>Display Code</th>
            <th>Status</th>
            <th>Last Used</th>
            <th style="width:90px;">QR</th>
            <th class="text-center" style="width:160px;">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <?php
            $uid = (int)($r['user_id'] ?? 0);
            $qrPath = 'storage/uploads/memberships/'.$uid.'.png';
          ?>
          <tr>
            <td><input type="checkbox" class="row-check" value="<?= (int)$r['id'] ?>"></td>
            <td></td>
            <td>
              <div><?= esc($r['user_name'] ?? ('User #'.$r['user_id'])) ?></div>
              <div class="text-muted small"><?= esc($r['user_email'] ?? '') ?></div>
            </td>
            <td><?= esc($r['card_no'] ?? '-') ?></td>
            <td><code><?= esc($r['display_code']) ?></code></td>
            <td>
              <?= (int)$r['status']
                ? '<span class="badge bg-success">Active</span>'
                : '<span class="badge bg-secondary">Disabled</span>' ?>
            </td>
            <td><?= esc($r['last_used_at'] ?? '-') ?></td>
            <td>
              <a class="btn btn-sm btn-outline-secondary" href="<?= base_url($qrPath) ?>?v=<?= urlencode($r['updated_at'] ?? time()) ?>" target="_blank">
                <i class="bi bi-image"></i> PNG
              </a>
            </td>
            <td class="text-center">
              <div class="d-inline-flex gap-1">
                <a href="<?= site_url('admin/memberships/edit/'.$r['id']) ?>" class="btn btn-sm btn-outline-primary">
                  <i class="bi bi-pencil"></i> Edit
                </a>

                <form action="<?= site_url('admin/memberships/delete/'.$r['id']) ?>" method="post" onsubmit="return confirm('Delete this membership?');" class="d-inline">
                  <?= csrf_field() ?>
                  <button class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-trash"></i> Delete
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <form id="bulkDeleteForm" method="post" action="<?= site_url('admin/memberships/bulk-delete') ?>" class="d-none">
      <?= csrf_field() ?>
    </form>

  </div>
</div>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
$(function(){
  const t = $('#tbl').DataTable({
    pageLength: 10,
    order: [[2, 'asc']],
    dom: "<'top' t><'bottom d-flex justify-content-center align-items-center gap-3 mt-3' ip>",
    columnDefs: [
      { orderable: false, targets: [0,7,8] }
    ]
  });

  $('#customSearch').on('keyup', function(){
    t.search(this.value).draw();
  });

  $('#statusFilter').on('change', function(){
    const v = this.value;
    // Status column index = 5
    t.column(5).search(v ? '^' + v + '$' : '', true, false).draw();
  });

  const renumber = () => {
    const info = t.page.info();
    t.column(1, { page: 'current' }).nodes().each((cell, i) => {
      cell.innerHTML = info.start + i + 1;
    });
  };
  t.on('draw.dt order.dt search.dt', renumber); renumber();

  $('#selectAll').on('click', () => {
    $('#tbl tbody .row-check').prop('checked', $('#selectAll').prop('checked'));
  });

  $('#bulkDeleteBtn').on('click', function(){
    const ids = $('#tbl tbody .row-check:checked').map((_, el) => el.value).get();
    if (!ids.length) { alert('No memberships selected.'); return; }
    if (!confirm('Delete selected memberships?')) return;

    const f = document.getElementById('bulkDeleteForm');
    f.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());
    ids.forEach(id => {
      const i = document.createElement('input');
      i.type = 'hidden'; i.name = 'ids[]'; i.value = id;
      f.appendChild(i);
    });
    f.submit();
  });
});
</script>

<?= $this->include('layouts/footer') ?>
