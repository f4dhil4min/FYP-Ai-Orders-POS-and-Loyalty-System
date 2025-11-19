<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h3 class="fw-semibold mb-2 mb-sm-0">
        Staff Management (<?= esc($branch['name'] ?? 'My Branch') ?>)
      </h3>
      <a href="<?= site_url('branch/staff/create') ?>" class="btn btn-brand">
        <i class="bi bi-plus-circle me-1"></i> Add Staff
      </a>
    </div>

    <div class="filter-bar mb-3 d-flex flex-wrap align-items-center gap-2">
      <input type="text" id="customSearch" class="form-control form-control-sm search-box"
             placeholder="Search staff (name, email)…">

      <select id="roleFilter" class="form-select form-select-sm filter-select">
        <option value="">All Roles</option>
        <option value="Counter">Counter</option>
        <option value="Kitchen">Kitchen</option>
      </select>

      <div class="ms-auto d-flex flex-wrap align-items-center gap-2">
        <select id="statusFilter" class="form-select form-select-sm filter-select">
          <option value="">All Status</option>
          <option value="Active">Active</option>
          <option value="Inactive">Inactive</option>
        </select>

        <label class="d-flex align-items-center gap-2 show-entries mb-0">
          <span class="text-muted small">Show</span>
          <div class="custom-select">
            <select id="pageSize" class="form-select form-select-sm">
              <option>10</option><option>25</option><option>50</option><option>100</option>
            </select>
            <svg class="chev" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
              <path d="M7 10l5 5 5-5"></path>
            </svg>
          </div>
          <span class="text-muted small">entries</span>
        </label>

        <button id="bulkDeleteBtn" class="btn btn-outline-danger btn-sm">
          <i class="bi bi-trash"></i> Delete Selected
        </button>
      </div>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
      <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
    <?php elseif (session()->getFlashdata('error')): ?>
      <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <div class="table-responsive">
      <table id="staffTable" class="table table-hover align-middle w-100">
        <thead>
          <tr>
            <th style="width:35px;"><input type="checkbox" id="selectAll"></th>
            <th style="width:60px;">#</th>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Role</th>
            <th>Status</th>
            <th class="text-center" style="width:120px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
          <tr>
            <td><input type="checkbox" class="row-check" value="<?= $u['id'] ?>"></td>
            <td></td>
            <td><?= esc($u['name']) ?></td>
            <td><?= esc($u['email']) ?></td>
            <td><?= esc($u['phone']) ?></td>
            <td><?= ucfirst($u['role']) ?></td>
            <td>
              <?php if (($u['status'] ?? 1) == 1): ?>
                <span class="badge bg-success">Active</span>
              <?php else: ?>
                <span class="badge bg-secondary">Inactive</span>
              <?php endif; ?>
            </td>
            <td class="text-center">
              <div class="btn-group">
                <a href="<?= site_url('branch/staff/edit/' . $u['id']) ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                  <i class="bi bi-pencil"></i></a>
                <a href="<?= site_url('branch/staff/delete/' . $u['id']) ?>"
                   onclick="return confirm('Delete this user?')"
                   class="btn btn-sm btn-outline-danger" title="Delete">
                  <i class="bi bi-trash"></i></a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <form id="bulkDeleteForm" method="post" action="<?= site_url('branch/staff/bulk-delete') ?>" class="d-none">
      <?= csrf_field() ?>
    </form>

  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>

<script>
$(function () {
  const table = $('#staffTable').DataTable({
    pageLength: 10,
    ordering: true,
    order: [[2, 'asc']],
    responsive: true,
    dom: "<'top' t><'bottom d-flex justify-content-center' ip>",
    language: { lengthMenu: "Show _MENU_ entries", paginate: { previous: "‹", next: "›" } }
  });

  $('#statusFilter').on('change', function () {
    const v = this.value;
    const pattern = v ? '^' + v + '$' : '';
    table.column(6).search(pattern, true, false).draw();
  });
  $('#roleFilter').on('change', function () {
    table.column(5).search(this.value).draw();
  });
  $('#customSearch').on('keyup', function () {
    table.search(this.value).draw();
  });
  $('#pageSize').on('change', function () {
    table.page.len(parseInt(this.value, 10)).draw();
  });

  const renumber = () => {
    const info = table.page.info();
    table.column(1, { search: 'applied', order: 'applied', page: 'current' })
         .nodes().each((cell, i) => { cell.innerHTML = info.start + i + 1; });
  };
  table.on('draw.dt order.dt search.dt', renumber);
  renumber();

  $('#selectAll').on('click', function () {
    $('#staffTable tbody input.row-check').prop('checked', this.checked);
  });

  $('#bulkDeleteBtn').on('click', function () {
    const ids = $('#staffTable tbody input.row-check:checked').map((_, el) => el.value).get();
    if (!ids.length) { alert('No users selected.'); return; }
    if (!confirm('Delete selected users?')) return;

    const form = document.getElementById('bulkDeleteForm');
    form.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());
    ids.forEach(id => {
      const input = document.createElement('input');
      input.type = 'hidden'; input.name = 'ids[]'; input.value = id;
      form.appendChild(input);
    });
    form.submit();
  });

  $('.dataTables_paginate').addClass('pagination-centered');
});
</script>

<?= $this->include('layouts/footer') ?>
