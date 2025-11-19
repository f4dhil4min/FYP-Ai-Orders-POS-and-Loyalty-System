<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<style>
.menu-img{max-height:80px;height:auto;width:auto;object-fit:contain;border-radius:8px;background:#fff;border:1px solid #eee;padding:2px}
.menu-modal .modal-dialog{max-width:min(90vw,1000px)}
.menu-modal img{width:100%;height:auto;object-fit:contain}
</style>

<div class="main-content">
  <div class="container-fluid mt-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h3 class="fw-semibold mb-2 mb-sm-0">Menu Management</h3>
      <a href="<?= site_url('admin/menus/create') ?>" class="btn btn-brand">
        <i class="bi bi-plus-circle me-1"></i> Add New Menu
      </a>
    </div>

    <div class="filter-bar mb-3 d-flex flex-wrap align-items-center gap-2">
      <input type="text" id="customSearch" class="form-control form-control-sm search-box" placeholder="Search menu (name, category)…">
      <select id="categoryFilter" class="form-select form-select-sm filter-select">
        <option value="">All Categories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= esc($c['name']) ?>"><?= esc($c['name']) ?></option>
        <?php endforeach; ?>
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
      <table id="menuTable" class="table table-hover align-middle w-100">
        <thead>
          <tr>
            <th style="width:35px;"><input type="checkbox" id="selectAll"></th>
            <th style="width:60px;">#</th>
            <th>Image</th>
            <th>Name</th>
            <th>Category</th>
            <th>Price</th>
            <th>Branches</th>
            <th>Status</th>
            <th class="text-center" style="width:140px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($menus as $m): ?>
          <tr>
            <td><input type="checkbox" class="row-check" value="<?= $m['id'] ?>"></td>
            <td></td>
            <td>
              <?php if (!empty($m['image_path'])): ?>
                <a href="<?= base_url($m['image_path']) ?>" class="menu-img-link" data-src="<?= base_url($m['image_path']) ?>">
                  <img src="<?= base_url($m['image_path']) ?>" class="menu-img" alt="<?= esc($m['name']) ?>">
                </a>
              <?php else: ?><span class="text-muted">No image</span><?php endif; ?>
            </td>
            <td><?= esc($m['name']) ?></td>
            <td><?= esc($m['category_name'] ?? '-') ?></td>

            <!-- Price: show size range if exists; use data-order for numeric sort -->
            <td data-order="<?= number_format((float)($m['price_order'] ?? 0), 2, '.', '') ?>">
              <?= esc($m['price_label'] ?? ('RM ' . number_format((float)$m['price'],2))) ?>
            </td>

            <td><?= (int)$m['branches_count'] ?> branch(es)</td>
            <td>
              <?php if ((int)($m['status'] ?? 1) === 1): ?>
                <span class="badge bg-success">Active</span>
              <?php else: ?>
                <span class="badge bg-secondary">Inactive</span>
              <?php endif; ?>
            </td>
            <td class="text-center">
              <div class="btn-group">
                <a href="<?= site_url('admin/menus/edit/' . $m['id']) ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                  <i class="bi bi-pencil"></i></a>
                <a href="<?= site_url('admin/menus/delete/' . $m['id']) ?>"
                   onclick="return confirm('Delete this menu item?')"
                   class="btn btn-sm btn-outline-danger" title="Delete">
                  <i class="bi bi-trash"></i></a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <form id="bulkDeleteForm" method="post" action="<?= site_url('admin/menus/bulk-delete') ?>" class="d-none">
      <?= csrf_field() ?>
    </form>

  </div>
</div>

<!-- Full-size image modal -->
<div class="modal fade menu-modal" id="imgModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content p-0 bg-transparent border-0 shadow-none">
      <img id="imgModalSrc" src="" alt="">
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
$(function () {
  function findColIndex(title) {
    const wanted = String(title).toLowerCase();
    const ths = $('#menuTable thead th');
    for (let i = 0; i < ths.length; i++) {
      const txt = $(ths[i]).text().trim().toLowerCase();
      if (txt === wanted) return i;
    }
    return null;
  }

  const FALLBACKS = { Name: 3, Category: 4, Status: 7, Price: 5 };
  const idxName     = findColIndex('Name')     ?? FALLBACKS.Name;
  const idxCategory = findColIndex('Category') ?? FALLBACKS.Category;
  const idxStatus   = findColIndex('Status')   ?? FALLBACKS.Status;
  const idxPrice    = findColIndex('Price')    ?? FALLBACKS.Price;

  const table = $('#menuTable').DataTable({
    pageLength: 10,
    ordering: true,
    order: [[ idxName, 'asc' ]],
    responsive: true,
    dom: "<'top' t><'bottom d-flex justify-content-center' ip>",
    language: { lengthMenu: "Show _MENU_ entries", paginate: { previous: "‹", next: "›" } },
    columnDefs: [
      { targets: [0,2,8], orderable: false } // checkbox, image, actions
    ]
  });

  // allow sorting by numeric min price using data-order on Price td
  $('#statusFilter').on('change', function () {
    const v = this.value;
    const pattern = v ? '^' + $.fn.dataTable.util.escapeRegex(v) + '$' : '';
    table.column(idxStatus).search(pattern, true, false).draw();
  });

  $('#categoryFilter').on('change', function () {
    table.column(idxCategory).search(this.value, false, true).draw();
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
         .each(function (cell, i) { cell.innerHTML = info.start + i + 1; });
  };
  table.on('draw.dt order.dt search.dt page.dt', renumber);
  renumber();

  table.on('draw.dt', function () { $('#selectAll').prop('checked', false); });

  $('#selectAll').on('click', function () {
    $('#menuTable tbody input.row-check').prop('checked', this.checked);
  });

  $('#bulkDeleteBtn').on('click', function () {
    const ids = $('#menuTable tbody input.row-check:checked').map((_, el) => el.value).get();
    if (!ids.length) { alert('No menus selected.'); return; }
    if (!confirm('Delete selected menu items?')) return;

    const form = document.getElementById('bulkDeleteForm');
    form.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());
    ids.forEach(id => {
      const input = document.createElement('input');
      input.type = 'hidden'; input.name = 'ids[]'; input.value = id;
      form.appendChild(input);
    });
    form.submit();
  });

  $(document).on('click', '.menu-img-link', function (e) {
    e.preventDefault();
    $('#imgModalSrc').attr('src', $(this).data('src'));
    new bootstrap.Modal(document.getElementById('imgModal')).show();
  });
});
</script>

<?= $this->include('layouts/footer') ?>
