<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<style>
  .branch-code{font-family:ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace}
  .coord{font-family:ui-monospace, Menlo, Consolas, monospace; font-size:12px}
</style>

<div class="main-content">
  <div class="container-fluid mt-4">

    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h3 class="fw-semibold mb-2 mb-sm-0">Branch Management</h3>
      <a href="<?= site_url('admin/branches/create') ?>" class="btn btn-brand">
        <i class="bi bi-plus-circle me-1"></i> Add New Branch
      </a>
    </div>

    <!-- Filter & Actions -->
    <div class="filter-bar mb-3 d-flex flex-wrap align-items-center gap-2">
      <!-- LEFT: Search + State -->
      <input type="text" id="customSearch" class="form-control form-control-sm search-box"
             placeholder="Search branch (code, name, state, phone)…">

      <?php
        $__states = [];
        foreach (($branches ?? []) as $__b) {
          $s = trim((string)($__b['state'] ?? ''));
          if ($s !== '' && !in_array($s, $__states, true)) $__states[] = $s;
        }
        sort($__states, SORT_NATURAL | SORT_FLAG_CASE);
      ?>
      <select id="stateFilter" class="form-select form-select-sm filter-select">
        <option value="">All States</option>
        <?php foreach ($__states as $s): ?>
          <option value="<?= esc($s) ?>"><?= esc($s) ?></option>
        <?php endforeach; ?>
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
      <table id="branchTable" class="table table-hover align-middle w-100">
        <thead>
          <tr>
            <th style="width:35px;"><input type="checkbox" id="selectAll"></th>
            <th style="width:60px;">#</th>
            <th style="width:120px;">Code</th>
            <th>Name</th>
            <th>State</th>
            <th>Phone</th>
            <th style="width:120px;">Lat</th>
            <th style="width:120px;">Lng</th>
            <th>Status</th>
            <th class="text-center" style="width:160px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($branches as $b): ?>
          <?php
            $lat = $b['lat'] ?? $b['latitude'] ?? null;
            $lng = $b['lng'] ?? $b['longitude'] ?? null;
            $hasCoord = $lat !== null && $lat !== '' && $lng !== null && $lng !== '';
            $mapUrl = $hasCoord
              ? 'https://www.google.com/maps?q=' . rawurlencode($lat . ',' . $lng)
              : 'https://www.google.com/maps?q=' . rawurlencode(trim(($b['name'] ?? '') . ' ' . ($b['address'] ?? '') . ' ' . ($b['state'] ?? '') . ' Malaysia'));
          ?>
          <tr>
            <td><input type="checkbox" class="row-check" value="<?= $b['id'] ?>"></td>
            <td></td><!-- numbering via JS -->
            <td class="branch-code"><code><?= esc($b['code'] ?? '') ?></code></td>
            <td><?= esc($b['name']) ?></td>
            <td><?= esc($b['state'] ?? '-') ?></td>
            <td><?= esc($b['phone'] ?? '-') ?></td>
            <td class="coord"><?= $hasCoord ? esc(number_format((float)$lat, 6)) : '<span class="text-muted">—</span>' ?></td>
            <td class="coord"><?= $hasCoord ? esc(number_format((float)$lng, 6)) : '<span class="text-muted">—</span>' ?></td>
            <td>
              <?php if ((int)($b['status'] ?? 1) === 1): ?>
                <span class="badge bg-success">Active</span>
              <?php else: ?>
                <span class="badge bg-secondary">Inactive</span>
              <?php endif; ?>
            </td>
            <td class="text-center">
              <div class="btn-group" role="group" aria-label="Actions">
                <a href="<?= site_url('admin/branches/edit/' . $b['id']) ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                  <i class="bi bi-pencil"></i>
                </a>
                <a href="<?= esc($mapUrl) ?>" class="btn btn-sm btn-outline-secondary" title="Open in Maps" target="_blank" rel="noopener">
                  <i class="bi bi-geo-alt"></i>
                </a>
                <form method="post"
                      action="<?= site_url('admin/branches/delete/' . $b['id']) ?>"
                      class="d-inline delete-form"
                      data-branch="<?= esc($b['name']) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="_method" value="DELETE">
                  <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Bulk delete hidden form -->
    <form id="bulkDeleteForm" method="post" action="<?= site_url('admin/branches/bulk-delete') ?>" class="d-none">
      <?= csrf_field() ?>
    </form>

  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
$(function () {
  const table = $('#branchTable').DataTable({
    pageLength: 10,
    ordering: true,
    // columns now: 0[chk],1[#],2[Code],3[Name],4[State],5[Phone],6[Lat],7[Lng],8[Status],9[Actions]
    order: [[2, 'asc']],
    responsive: true,
    dom: "<'top' t><'bottom d-flex justify-content-center' ip>",
    language: { lengthMenu: "Show _MENU_ entries", paginate: { previous: "‹", next: "›" } },
    columnDefs: [
      { targets: [0,1,9], orderable: false },
      { targets: [0,1,9], searchable: false }
    ]
  });

  // Filters & search
  $('#customSearch').on('keyup', function () { table.search(this.value).draw(); });

  $('#stateFilter').on('change', function () {
    const v = this.value;
    const pattern = v ? '^' + v.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '$' : '';
    table.column(4).search(pattern, true, false).draw(); // State column index 4
  });

  $('#statusFilter').on('change', function () {
    const v = this.value; // '', 'Active', 'Inactive'
    const pattern = v ? '^' + v + '$' : '';
    table.column(8).search(pattern, true, false).draw(); // Status column index 8
  });

  $('#pageSize').on('change', function () {
    table.page.len(parseInt(this.value, 10)).draw();
  });

  // Auto numbering
  const renumber = () => {
    const info = table.page.info();
    table.column(1, { search: 'applied', order: 'applied', page: 'current' })
         .nodes().each((cell, i) => { cell.innerHTML = info.start + i + 1; });
  };
  table.on('draw.dt order.dt search.dt', renumber);
  renumber();

  // Select all
  $('#selectAll').on('click', function () {
    $('#branchTable tbody input.row-check').prop('checked', this.checked);
  });

  // Per-row delete confirmation
  $(document).on('submit', '.delete-form', function (e) {
    const name = this.dataset.branch || 'this branch';
    if (!confirm('Delete "' + name + '"? This cannot be undone.')) e.preventDefault();
  });

  // Bulk delete
  $('#bulkDeleteBtn').on('click', function () {
    const ids = $('#branchTable tbody input.row-check:checked').map((_, el) => el.value).get();
    if (!ids.length) { alert('No branches selected.'); return; }
    if (!confirm('Delete selected branches?')) return;

    const form = document.getElementById('bulkDeleteForm');
    form.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());
    ids.forEach(id => {
      const input = document.createElement('input');
      input.type = 'hidden'; input.name = 'ids[]'; input.value = id;
      form.appendChild(input);
    });
    form.submit();
  });
});
</script>

<?= $this->include('layouts/footer') ?>
