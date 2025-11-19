<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<style>
.menu-img{max-height:80px;height:auto;width:auto;object-fit:contain;border-radius:8px;background:#fff;border:1px solid #eee;padding:2px}
.menu-modal .modal-dialog{max-width:min(90vw,1000px)}
.menu-modal img{width:100%;height:auto;object-fit:contain}
.badge-soft-green{background:#e8f7ee;color:#147d3f}
.badge-soft-gray{background:#eff1f3;color:#5b6670}
</style>

<div class="main-content">
  <div class="container-fluid mt-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h3 class="fw-semibold mb-2 mb-sm-0">Branch Menus</h3>
      <div class="d-flex gap-2">
        <a href="<?= current_url() ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i> Refresh</a>
      </div>
    </div>

    <!-- Filter Bar (admin-like) -->
    <div class="filter-bar mb-3 d-flex flex-wrap align-items-center gap-2">
      <input type="text" id="customSearch" class="form-control form-control-sm search-box" placeholder="Search menu (name, category)…">
      <select id="categoryFilter" class="form-select form-select-sm filter-select">
        <option value="">All Categories</option>
        <?php foreach (($categories ?? []) as $c): ?>
          <option value="<?= esc($c['name']) ?>"><?= esc($c['name']) ?></option>
        <?php endforeach; ?>
      </select>

      <div class="ms-auto d-flex flex-wrap align-items-center gap-2">
        <!-- Availability filter replaces Status -->
        <select id="availabilityFilter" class="form-select form-select-sm filter-select">
          <option value="">All Availability</option>
          <option value="Available">Available</option>
          <option value="Not available">Not available</option>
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

        <!-- Bulk actions -->
        <button id="bulkEnableBtn" class="btn btn-outline-success btn-sm">
          <i class="bi bi-check-circle"></i> Enable Selected
        </button>
        <button id="bulkDisableBtn" class="btn btn-outline-warning btn-sm">
          <i class="bi bi-slash-circle"></i> Disable Selected
        </button>

        <!-- Save grid (for price overrides) -->
        <button form="branchMenusForm" class="btn btn-brand btn-sm">
          <i class="bi bi-check2-circle"></i> Save Changes
        </button>
      </div>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
      <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
    <?php elseif (session()->getFlashdata('error')): ?>
      <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <form action="<?= site_url('branch/menus/save') ?>" method="post" id="branchMenusForm">
      <?= csrf_field() ?>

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
              <th>Available</th>
              <th style="width:220px">Branch Price Override (RM)</th>
              <th class="text-center" style="width:220px;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($menus)): ?>
              <tr><td colspan="9" class="text-center text-muted py-5">No menus found.</td></tr>
            <?php else: foreach ($menus as $m): ?>
              <?php
                $avail = (int)($m['is_available'] ?? 0) === 1;
                $priceOverride = $m['branch_price'] !== null ? number_format((float)$m['branch_price'], 2, '.', '') : '';
                $availText = $avail ? 'Available' : 'Not available';
                $availClass = $avail ? 'badge-soft-green' : 'badge-soft-gray';
              ?>
              <tr data-menu-id="<?= (int)$m['id'] ?>">
                <td><input type="checkbox" class="row-check" value="<?= (int)$m['id'] ?>"></td>
                <td></td>

                <td style="width:84px">
                  <?php if (!empty($m['image_path'])): ?>
                    <a href="<?= base_url($m['image_path']) ?>" class="menu-img-link" data-src="<?= base_url($m['image_path']) ?>">
                      <img src="<?= base_url($m['image_path']) ?>" class="menu-img" alt="<?= esc($m['name']) ?>">
                    </a>
                  <?php else: ?>
                    <span class="text-muted">No image</span>
                  <?php endif; ?>
                </td>

                <td class="fw-semibold">
                  <?= esc($m['name']) ?>
                  <div class="small text-muted">/<?= esc($m['slug']) ?></div>
                </td>

                <td><?= esc($m['category_name'] ?? '-') ?></td>

                <td data-order="<?= number_format((float)($m['price_order'] ?? 0), 2, '.', '') ?>">
                  <?= esc($m['price_label'] ?? ('RM ' . number_format((float)$m['price'],2))) ?>
                </td>

                <!-- Availability text badge -->
                <td class="avail-cell">
                  <span class="badge <?= $availClass ?> avail-label"><?= $availText ?></span>
                </td>

                <td>
                  <div class="input-group input-group-sm">
                    <span class="input-group-text">RM</span>
                    <input type="number" step="0.01" min="0"
                           class="form-control"
                           name="menu[<?= (int)$m['id'] ?>][branch_price]"
                           value="<?= esc($priceOverride) ?>"
                           placeholder="(use base/range)">
                    <?php if ($priceOverride !== ''): ?>
                      <a class="btn btn-outline-secondary"
                         href="<?= site_url('branch/menus/clear-override/' . (int)$m['id']) ?>"
                         onclick="return confirm('Clear override for this item?')"
                         title="Clear">
                        <i class="bi bi-eraser"></i>
                      </a>
                    <?php endif; ?>
                  </div>
                  <div class="form-text">Leave empty to use base or size prices.</div>
                </td>

                
                <td class="text-center">
                  <div class="btn-group">
                    <button type="submit"
                            class="btn btn-sm btn-outline-success js-enable"
                            formaction="<?= site_url('branch/menus/enable/' . (int)$m['id']) ?>"
                            formmethod="post" formnovalidate>
                      <i class="bi bi-check-circle"></i> Enable
                    </button>
                    <button type="submit"
                            class="btn btn-sm btn-outline-warning js-disable ms-1"
                            formaction="<?= site_url('branch/menus/disable/' . (int)$m['id']) ?>"
                            formmethod="post" formnovalidate>
                      <i class="bi bi-slash-circle"></i> Disable
                    </button>
                  </div>
                </td>

                
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </form>

    <!-- bulk forms -->
    <form id="bulkEnableForm" class="d-none" method="post" action="<?= site_url('branch/menus/bulk-enable') ?>">
      <?= csrf_field() ?>
    </form>
    <form id="bulkDisableForm" class="d-none" method="post" action="<?= site_url('branch/menus/bulk-disable') ?>">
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

  const FALLBACKS = { Name: 3, Category: 4, Price: 5, Available: 6 };
  const idxName       = findColIndex('Name')       ?? FALLBACKS.Name;
  const idxCategory   = findColIndex('Category')   ?? FALLBACKS.Category;
  const idxPrice      = findColIndex('Price')      ?? FALLBACKS.Price;
  const idxAvailable  = findColIndex('Available')  ?? FALLBACKS.Available;

  const table = $('#menuTable').DataTable({
    pageLength: 10,
    ordering: true,
    order: [[ idxName, 'asc' ]],
    responsive: true,
    dom: "<'top' t><'bottom d-flex justify-content-center' ip>",
    language: { lengthMenu: "Show _MENU_ entries", paginate: { previous: "‹", next: "›" } },
    columnDefs: [
      { targets: [0,2,7,8], orderable: false } // checkbox, image, price override, actions
    ]
  });

  // Availability filter (reads the text of the badge in the visible column)
  $('#availabilityFilter').on('change', function () {
    const v = this.value; // "", "Available", "Not available"
    const pattern = v ? '^' + $.fn.dataTable.util.escapeRegex(v) + '$' : '';
    table.column(idxAvailable).search(pattern, true, false).draw();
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

  // Bulk helpers (standard form submit)
  function submitBulk(toFormId) {
    const ids = $('#menuTable tbody input.row-check:checked').map((_, el) => el.value).get();
    if (!ids.length) { alert('No menus selected.'); return; }
    const form = document.getElementById(toFormId);
    form.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());
    ids.forEach(id => {
      const input = document.createElement('input');
      input.type = 'hidden'; input.name = 'ids[]'; input.value = id;
      form.appendChild(input);
    });
    form.submit();
  }
  $('#bulkEnableBtn').on('click', () => submitBulk('bulkEnableForm'));
  $('#bulkDisableBtn').on('click', () => submitBulk('bulkDisableForm'));

  // Image modal
  $(document).on('click', '.menu-img-link', function (e) {
    e.preventDefault();
    $('#imgModalSrc').attr('src', $(this).data('src'));
    new bootstrap.Modal(document.getElementById('imgModal')).show();
  });

  // Row actions: optimistically update the availability text before POST submit
  $(document).on('submit', '.js-row-enable', function () {
    const $row = $(this).closest('tr');
    $row.find('.avail-label').text('Available')
        .removeClass('badge-soft-gray').addClass('badge-soft-green');
  });
  $(document).on('submit', '.js-row-disable', function () {
    const $row = $(this).closest('tr');
    $row.find('.avail-label').text('Not available')
        .removeClass('badge-soft-green').addClass('badge-soft-gray');
  });
  
  $(document).on('click', '.js-enable', function () {
  const $row = $(this).closest('tr');
  $row.find('.avail-label').text('Available')
      .removeClass('badge-soft-gray').addClass('badge-soft-green');
    });
    $(document).on('click', '.js-disable', function () {
      const $row = $(this).closest('tr');
      $row.find('.avail-label').text('Not available')
          .removeClass('badge-soft-green').addClass('badge-soft-gray');
    });

  
  
});
</script>

<?= $this->include('layouts/footer') ?>
