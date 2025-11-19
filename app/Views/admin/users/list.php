<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">

    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h3 class="fw-semibold mb-2 mb-sm-0">User Management</h3>
      <a href="<?= site_url('admin/users/create') ?>" class="btn btn-brand">
        <i class="bi bi-plus-circle me-1"></i> Add New User
      </a>
    </div>

    <!-- Filter & Actions -->
    <div class="filter-bar mb-3 d-flex flex-wrap align-items-center gap-2">
      <!-- LEFT: Search + Role -->
      <input type="text" id="customSearch" class="form-control form-control-sm search-box"
             placeholder="Search user (name, email, branch)…">

      <select id="roleFilter" class="form-select form-select-sm filter-select">
        <option value="">All Roles</option>
        <option value="administrator">administrator</option>
        <option value="branch">branch</option>
        <option value="counter">counter</option>
        <option value="kitchen">kitchen</option>
        <option value="customer">customer</option>
      </select>

      <!-- RIGHT: Status + Show entries + Bulk Delete -->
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
              <option>10</option>
              <option>25</option>
              <option>50</option>
              <option>100</option>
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

    <!-- Flash -->
    <?php if (session()->getFlashdata('success')): ?>
      <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
    <?php elseif (session()->getFlashdata('error')): ?>
      <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <!-- Table -->
    <div class="table-responsive">
      <table id="userTable" class="table table-hover align-middle w-100">
        <thead>
          <tr>
            <th style="width:35px;"><input type="checkbox" id="selectAll"></th>
            <th style="width:60px;">#</th>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Role</th>
            <th>Branch</th>
            <th>Status</th>
            <th class="text-center" style="width:160px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
          <tr>
            <td><input type="checkbox" class="row-check" value="<?= (int)$u['id'] ?>"></td>
            <td></td><!-- numbering filled by JS -->
            <td><?= esc($u['name']) ?></td>
            <td><?= esc($u['email']) ?></td>
            <td><?= esc($u['phone']) ?></td>
            <td><?= ucfirst($u['role']) ?></td>
            <td><?= esc($u['branch_name'] ?? '-') ?></td>
            <td>
              <?php if (($u['status'] ?? 1) == 1): ?>
                <span class="badge bg-success">Active</span>
              <?php else: ?>
                <span class="badge bg-secondary">Inactive</span>
              <?php endif; ?>
            </td>
            <td class="text-center">
              <div class="d-inline-flex gap-1">
                <a href="<?= site_url('admin/users/edit/' . (int)$u['id']) ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                  <i class="bi bi-pencil"></i>
                </a>

                <!-- POST delete with CSRF -->
                <form action="<?= site_url('admin/users/delete/' . (int)$u['id']) ?>"
                      method="post"
                      class="d-inline delete-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="_method" value="DELETE">
                  <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>


                <!--<a href="<?= site_url('admin/users/login-as/' . (int)$u['id']) ?>" class="btn btn-sm btn-outline-dark" title="Login As">
                  <i class="bi bi-person-bounding-box"></i>
                </a>-->
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Bulk delete hidden form (CSRF-safe POST) -->
    <form id="bulkDeleteForm" method="post" action="<?= site_url('admin/users/bulk-delete') ?>" class="d-none">
      <?= csrf_field() ?>
    </form>

  </div>
</div>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<!-- DataTables (Bootstrap 5) -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
$(function () {
  const table = $('#userTable').DataTable({
    pageLength: 10,
    ordering: true,
    order: [[2, 'asc']],
    responsive: true,
    dom: "<'top' t><'bottom d-flex justify-content-center' ip>",
    language: {
      lengthMenu: "Show _MENU_ entries",
      paginate: { previous: "‹", next: "›" }
    }
  });

  $('#statusFilter').on('change', function () {
    const v = this.value; // '', 'Active', 'Inactive'
    const pattern = v ? '^' + v + '$' : '';
    table.column(7).search(pattern, true, false).draw();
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
         .nodes()
         .each((cell, i) => { cell.innerHTML = info.start + i + 1; });
  };
  table.on('draw.dt order.dt search.dt', renumber);
  renumber();

  $('#selectAll').on('click', function () {
    $('#userTable tbody input.row-check').prop('checked', this.checked);
  });

  $('#bulkDeleteBtn').on('click', function () {
    const ids = $('#userTable tbody input.row-check:checked')
      .map((_, el) => el.value).get();

    if (!ids.length) {
      alert('No users selected.');
      return;
    }
    if (!confirm('Delete selected users?')) return;

    const form = document.getElementById('bulkDeleteForm');
    form.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());
    ids.forEach(id => {
      const input = document.createElement('input');
      input.type = 'hidden';
      input.name = 'ids[]';
      input.value = id;
      form.appendChild(input);
    });

    form.submit();
  });
  
  $(document).on('submit', '.delete-form', function (e) {
    if (!confirm('Delete this user?')) e.preventDefault();
  });
  
});
</script>

<?= $this->include('layouts/footer') ?>
