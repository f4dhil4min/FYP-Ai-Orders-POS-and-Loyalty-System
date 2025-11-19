<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">

<style>
  .banner-img{max-height:64px;height:auto;width:auto;object-fit:cover;border-radius:8px;background:#fff;border:1px solid #eee;padding:2px}
  .drag-handle{cursor:grab}
</style>

<div class="main-content">
  <div class="container-fluid mt-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h3 class="fw-semibold mb-2 mb-sm-0">Banner Management</h3>
      <a href="<?= site_url('admin/banners/create') ?>" class="btn btn-brand">
        <i class="bi bi-plus-circle me-1"></i> Add New Banner
      </a>
    </div>

    <div class="filter-bar mb-3 d-flex flex-wrap align-items-center gap-2">
      <input type="text" id="customSearch" class="form-control form-control-sm search-box" placeholder="Search (title, subtitle, CTA)…">

      <select id="placementFilter" class="form-select form-select-sm filter-select"
              onchange="location.href='<?= site_url('admin/banners') ?>' + (this.value ? ('?placement='+encodeURIComponent(this.value)) : '')">
        <option value="">All Placements</option>
        <?php foreach (($placements ?? []) as $k=>$label): ?>
          <option value="<?= esc($k) ?>" <?= ($placement??'')===$k?'selected':'' ?>><?= esc($label) ?></option>
        <?php endforeach; ?>
      </select>

      <select id="statusFilter" class="form-select form-select-sm filter-select">
        <option value="">All Status</option>
        <option value="Active">Active</option>
        <option value="Inactive">Inactive</option>
      </select>

      <div class="ms-auto d-flex flex-wrap align-items-center gap-2">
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
    <?php elseif ($m = session('msg')): ?>
      <div class="alert alert-success"><?= esc($m) ?></div>
    <?php endif; ?>

    <div class="table-responsive">
      <table id="bannerTable" class="table table-hover align-middle w-100">
        <thead>
          <tr>
            <th style="width:35px;"><input type="checkbox" id="selectAll"></th>
            <th style="width:60px;">#</th>
            <th style="width:90px;">Image</th>
            <th>Title</th>
            <th>Subtitle</th>
            <th>CTA</th>
            <th>Placement</th>
            <th>Status</th>
            <th style="width:80px;">Sort</th>
            <th class="text-center" style="width:200px;">Actions</th>
          </tr>
        </thead>
        <tbody id="sortable">
          <?php foreach (($banners ?? []) as $b): ?>
            <?php
              // robust CTA fields (support legacy & new keys)
              $ctaText = $b['cta_label'] ?? $b['button_text'] ?? $b['cta_text'] ?? '';
              $ctaUrl  = $b['link_url']  ?? $b['button_url']  ?? $b['cta_url']  ?? '';
              $active  = (int)($b['status'] ?? 1) === 1;
              $pKey    = (string)($b['placement'] ?? 'home_hero');
            ?>
            <tr data-id="<?= (int)$b['id'] ?>">
              <td><input type="checkbox" class="row-check" value="<?= (int)$b['id'] ?>"></td>
              <td></td>
              <td>
                <?php if (!empty($b['image_path'])): ?>
                  <img src="<?= base_url($b['image_path']) ?>" class="banner-img" alt="<?= esc($b['title'] ?? '') ?>">
                <?php else: ?>
                  <span class="text-muted">No image</span>
                <?php endif; ?>
              </td>
              <td class="fw-semibold"><?= esc($b['title'] ?? '') ?></td>
              <td class="text-muted"><?= esc($b['subtitle'] ?? '') ?></td>
              <td>
                <?php if ($ctaText !== ''): ?>
                  <div class="small fw-semibold"><?= esc($ctaText) ?></div>
                <?php endif; ?>
                <?php if ($ctaUrl !== ''): ?>
                  <a class="small text-decoration-underline" target="_blank" href="<?= esc($ctaUrl) ?>">
                    <?= esc($ctaUrl) ?>
                  </a>
                <?php endif; ?>
              </td>
              <td><?= esc($placements[$pKey] ?? $pKey) ?></td>
              <td>
                <span class="badge <?= $active ? 'bg-success' : 'bg-secondary' ?>">
                  <?= $active ? 'Active' : 'Inactive' ?>
                </span>
              </td>
              <td>
                <span class="drag-handle" title="Drag to reorder">☰</span>
                <span class="ms-1"><?= (int)($b['sort_order'] ?? 0) ?></span>
              </td>
              <td class="text-center">
                <div class="btn-group">
                  <a href="<?= site_url('admin/banners/'.$b['id'].'/toggle') ?>"
                     class="btn btn-sm <?= $active ? 'btn-outline-secondary' : 'btn-outline-success' ?>">
                    <?= $active ? 'Disable' : 'Enable' ?>
                  </a>
                  <a href="<?= site_url('admin/banners/'.$b['id'].'/edit') ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <a href="<?= site_url('admin/banners/'.$b['id'].'/delete') ?>"
                     onclick="return confirm('Delete this banner?')"
                     class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-trash"></i>
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <form id="bulkDeleteForm" method="post" action="<?= site_url('admin/banners/bulk-delete') ?>" class="d-none">
      <?= csrf_field() ?>
    </form>

    <!-- reorder form (auto-submit after drag) -->
    <form id="reorderForm" method="post" action="<?= site_url('admin/banners/reorder') ?>" class="d-none">
      <?= csrf_field() ?>
      <input type="hidden" name="placement" value="<?= esc($placement ?? '') ?>">
    </form>

  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
$(function () {
  const table = $('#bannerTable').DataTable({
    pageLength: 10,
    order: [[8, 'asc']], // sort by "Sort" column
    dom: "<'top' t><'bottom d-flex justify-content-center' ip>",
    language: { lengthMenu: "Show _MENU_ entries", paginate: { previous: "‹", next: "›" } },
    columnDefs: [
      { targets: [0,2,9], orderable: false } // checkbox, image, actions
    ]
  });

  const renumber = () => {
    const info = table.page.info();
    table.column(1, { page: 'current' }).nodes().each((cell, i) => { cell.innerHTML = info.start + i + 1; });
  };
  table.on('draw.dt order.dt search.dt page.dt', renumber);
  renumber();

  $('#customSearch').on('keyup', function(){ table.search(this.value).draw(); });

  $('#statusFilter').on('change', function(){
    const v = this.value;
    const pattern = v ? '^' + $.fn.dataTable.util.escapeRegex(v) + '$' : '';
    table.column(7).search(pattern, true, false).draw(); // status col index
  });

  $('#pageSize').on('change', function(){ table.page.len(parseInt(this.value,10)).draw(); });

  // select all
  $('#selectAll').on('click', function () {
    $('#bannerTable tbody .row-check').prop('checked', this.checked);
  });

  // bulk delete
  $('#bulkDeleteBtn').on('click', function () {
    const ids = $('#bannerTable tbody .row-check:checked').map((_, el) => el.value).get();
    if (!ids.length) { alert('No banners selected.'); return; }
    if (!confirm('Delete selected banners?')) return;
    const form = document.getElementById('bulkDeleteForm');
    form.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());
    ids.forEach(id => {
      const i = document.createElement('input');
      i.type='hidden'; i.name='ids[]'; i.value=id; form.appendChild(i);
    });
    form.submit();
  });

  // drag-to-reorder (current filtered rows only)
  const tbody = document.getElementById('sortable');
  let dragging = null;

  function enableDrag(row){
    row.setAttribute('draggable', 'true');
    row.addEventListener('dragstart', () => { dragging = row; row.style.opacity = .5; });
    row.addEventListener('dragend',   () => { dragging = null; row.style.opacity = ''; saveOrder(); });
    row.addEventListener('dragover', (e) => {
      e.preventDefault();
      const target = e.currentTarget;
      const rect = target.getBoundingClientRect();
      const after = (e.clientY - rect.top) > rect.height/2;
      tbody.insertBefore(dragging, after ? target.nextSibling : target);
    });
  }

  $('#bannerTable tbody tr').each((_, tr)=>enableDrag(tr));
  table.on('draw', () => {
    $('#bannerTable tbody tr').each((_, tr)=>enableDrag(tr));
    $('#selectAll').prop('checked', false);
  });

  function saveOrder(){
    const ids = Array.from(tbody.querySelectorAll('tr')).map(tr => tr.dataset.id);
    const form = document.getElementById('reorderForm');
    form.querySelectorAll('input[name="order[]"]').forEach(n => n.remove());
    ids.forEach(id => {
      const i = document.createElement('input');
      i.type='hidden'; i.name='order[]'; i.value=id; form.appendChild(i);
    });
    form.submit();
  }
});
</script>

<?= $this->include('layouts/footer') ?>
