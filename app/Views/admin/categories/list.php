<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">

    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h3 class="fw-semibold mb-2 mb-sm-0">Category Management</h3>
      <a href="<?= site_url('admin/categories/create') ?>" class="btn btn-brand">
        <i class="bi bi-plus-circle me-1"></i> Add New Category
      </a>
    </div>

    <!-- Filter & Actions -->
    <div class="filter-bar mb-3 d-flex flex-wrap align-items-center gap-2">
      <input type="text" id="customSearch" class="form-control form-control-sm search-box"
             placeholder="Search category (name)…">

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

    <!-- Flash -->
    <?php if (session()->getFlashdata('success')): ?>
      <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
    <?php elseif (session()->getFlashdata('error')): ?>
      <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <!-- Table -->
    <div class="table-responsive">
      <table id="catTable" class="table table-hover align-middle w-100">
        <thead>
          <tr>
            <th style="width:35px;"><input type="checkbox" id="selectAll"></th>
            <th style="width:60px;">#</th>
            <th>Name</th>
            <th>Status</th>
            <th class="text-center" style="width:120px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($categories as $c): ?>
          <tr>
            <td><input type="checkbox" class="row-check" value="<?= $c['id'] ?>"></td>
            <td></td><!-- numbering via JS -->
            <td><?= esc($c['name']) ?></td>
            <td>
              <?php if ((int)($c['status'] ?? 1) === 1): ?>
                <span class="badge bg-success">Active</span>
              <?php else: ?>
                <span class="badge bg-secondary">Inactive</span>
              <?php endif; ?>
            </td>
            <td class="text-center">
              <div class="btn-group">
                <a href="<?= site_url('admin/categories/edit/' . $c['id']) ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                  <i class="bi bi-pencil"></i></a>
                <a href="<?= site_url('admin/categories/delete/' . $c['id']) ?>"
                   onclick="return confirm('Delete this category?')"
                   class="btn btn-sm btn-outline-danger" title="Delete">
                  <i class="bi bi-trash"></i></a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Bulk delete hidden form -->
    <form id="bulkDeleteForm" method="post" action="<?= site_url('admin/categories/bulk-delete') ?>" class="d-none">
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
  const table = $('#catTable').DataTable({
    pageLength: 10,
    ordering: true,
    order: [[2, 'asc']], // Name
    responsive: true,
    dom: "<'top' t><'bottom d-flex justify-content-center' ip>",
    language: {
      lengthMenu: "Show _MENU_ entries",
      paginate: { previous: "‹", next: "›" }
    }
  });

  // Status filter (column 3)
  $('#statusFilter').on('change', function () {
    const v = this.value; // '', 'Active', 'Inactive'
    const pattern = v ? '^' + v + '$' : '';
    table.column(3).search(pattern, true, false).draw();
  });

  // Global search
  $('#customSearch').on('keyup', function () {
    table.search(this.value).draw();
  });

  // Show entries
  $('#pageSize').on('change', function () {
    table.page.len(parseInt(this.value, 10)).draw();
  });

  // Auto numbering
  const renumber = () => {
    const info = table.page.info();
    table.column(1, { search: 'applied', order: 'applied', page: 'current' })
         .nodes()
         .each((cell, i) => { cell.innerHTML = info.start + i + 1; });
  };
  table.on('draw.dt order.dt search.dt', renumber);
  renumber();

  // Select all
  $('#selectAll').on('click', function () {
    $('#catTable tbody input.row-check').prop('checked', this.checked);
  });

  // Bulk delete
  $('#bulkDeleteBtn').on('click', function () {
    const ids = $('#catTable tbody input.row-check:checked').map((_, el) => el.value).get();
    if (!ids.length) { alert('No categories selected.'); return; }
    if (!confirm('Delete selected categories?')) return;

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
});
</script>

<?= $this->include('layouts/footer') ?>
