<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/form.css') ?>">

<?php
  $sizes = is_array($sizes ?? null) ? $sizes : [];                 // each: id,label,price,status,sort_order
  $toppings = is_array($toppings ?? null) ? $toppings : [];        // list of all toppings
  $selectedToppingIds = array_map('intval', (array)($selectedToppingIds ?? []));
?>

<style>
.size-row{display:grid;grid-template-columns:18ch 14ch 12ch 12ch 40px;gap:.5rem;align-items:center;margin-bottom:.5rem}
.size-row input[type="text"], .size-row input[type="number"], .size-row input[type="hidden"], .size-row select{width:100%}
.size-row .btn-del{width:40px}
.size-list{background:#fff;border:1px solid #eee;border-radius:12px;padding:.75rem}
.size-empty{color:#888;font-size:.9rem}
.topping-grid{display:flex;flex-wrap:wrap;gap:.5rem}
.topping-item{display:flex;align-items:center;gap:.45rem;border:1px solid #eee;border-radius:10px;padding:.4rem .6rem;background:#fff}
.branch-tools{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;margin-bottom:.5rem;}
.branch-search{max-width:360px}
.branch-list{max-height:360px;overflow:auto;border:1px solid #eee;border-radius:10px;padding:.5rem;background:#fff}
.branch-item{display:flex;align-items:center;gap:.6rem;border:1px solid #eee;border-radius:10px;padding:.45rem .6rem;margin:.35rem;white-space:nowrap}
.branch-grid{display:flex;flex-wrap:wrap;margin:.25rem -.35rem}
.branch-name{font-weight:500}
.branch-badge{margin-left:auto}
.full-preview{width:100%;max-height:360px;object-fit:contain;background:#fafafa;border:1px dashed #ddd;border-radius:10px;<?= empty($menu['image_path']) ? 'display:none;' : '' ?>}
.form-hint{color:#6b7280;font-size:.9rem}
</style>

<div class="main-content">
  <div class="container-fluid mt-4">
    <div class="form-card">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-semibold mb-0">Edit Menu</h3>
      </div>

      <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
      <?php endif; ?>

      <form action="<?= site_url('admin/menus/update/' . (int)$menu['id']) ?>" method="post" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>

        <!-- Basic -->
        <div class="form-section-title">Basic</div>
        <div class="row g-3 mb-3">
          <div class="col-md-5">
            <label class="form-label">Name</label>
            <input type="text" name="name" value="<?= old('name', $menu['name'] ?? '') ?>" maxlength="120" class="form-control" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-select" required>
              <option value="">-- Select --</option>
              <?php $catOld = old('category_id', $menu['category_id'] ?? ''); ?>
              <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= (string)$catOld===(string)$c['id']?'selected':'' ?>><?= esc($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Base Price (RM)</label>
            <input type="number" step="0.01" name="price" value="<?= old('price', number_format((float)($menu['price'] ?? 0), 2, '.', '')) ?>" class="form-control" required>
            <div class="form-hint">Shown if no sizes. With sizes, a range will display.</div>
          </div>
          <div class="col-md-2">
            <?php $statusVal = (string)old('status', (string)($menu['status'] ?? '1')); ?>
            <label class="form-label">Status</label>
            <select name="status" class="form-select" required>
              <option value="1" <?= $statusVal==='1'?'selected':'' ?>>Active</option>
              <option value="0" <?= $statusVal==='0'?'selected':'' ?>>Inactive</option>
            </select>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-8">
            <label class="form-label">Description (optional)</label>
            <input type="text" name="description" value="<?= old('description', $menu['description'] ?? '') ?>" maxlength="255" class="form-control">
          </div>
          <div class="col-md-4">
            <label class="form-label">Current / New Image</label>
            <img id="imgPreview" class="full-preview" src="<?= !empty($menu['image_path']) ? base_url($menu['image_path']) : '' ?>" alt="">
            <input id="imageInput" type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="form-control mt-2">
            <div class="form-text">Leave empty to keep current image. Stored in <code>public/storage/uploads/menu</code>.</div>
          </div>
        </div>

        <!-- Sizes (optional) -->
        <div class="form-section-title d-flex align-items-center justify-content-between">
          <span>Sizes & Variants (optional)</span>
          <button type="button" id="addSize" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-circle"></i> Add size</button>
        </div>
        <div class="size-list mb-4" id="sizeList">
          <?php if (empty($sizes)): ?>
            <div class="size-empty">No sizes yet. Click “Add size”.</div>
          <?php else: ?>
            <?php foreach ($sizes as $s): ?>
              <div class="size-row">
                <input type="hidden" name="sizes[id][]" value="<?= (int)$s['id'] ?>">
                <input type="text"   name="sizes[label][]" value="<?= esc($s['label']) ?>" required>
                <input type="number" name="sizes[price][]" value="<?= number_format((float)$s['price'],2,'.','') ?>" step="0.01" min="0" required>
                <select name="sizes[status][]" class="form-select">
                  <option value="1" <?= ((int)$s['status']===1)?'selected':'' ?>>Active</option>
                  <option value="0" <?= ((int)$s['status']===0)?'selected':'' ?>>Inactive</option>
                </select>
                <input type="number" name="sizes[sort_order][]" value="<?= (int)$s['sort_order'] ?>" step="1" min="0">
                <button type="button" class="btn btn-outline-danger btn-del" title="Remove"><i class="bi bi-x-lg"></i></button>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <!-- Toppings (optional) -->
        <?php if (!empty($toppings)): ?>
          <div class="form-section-title">Available Toppings (optional)</div>
          <div class="topping-grid mb-4">
            <?php foreach ($toppings as $t): ?>
              <?php $checked = in_array((int)$t['id'], $selectedToppingIds) ? 'checked' : ''; ?>
              <label class="topping-item">
                <input type="checkbox" name="topping_ids[]" value="<?= (int)$t['id'] ?>" <?= $checked ?>>
                <span><?= esc($t['name']) ?></span>
                <span class="badge text-bg-light">RM <?= number_format((float)$t['price'],2) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <!-- Branch availability -->
        <div class="form-section-title">Available Branches</div>
        <div class="branch-tools">
          <input type="text" class="form-control branch-search" id="branchSearch" placeholder="Search branches…">
          <button type="button" id="selectAllBranches" class="btn btn-outline-secondary btn-sm">Select all</button>
          <button type="button" id="clearAllBranches" class="btn btn-outline-secondary btn-sm">Clear all</button>
        </div>
        <div class="branch-list">
          <div class="branch-grid" id="branchGrid">
            <?php $linked = $linked ?? []; ?>
            <?php foreach ($branches as $b): ?>
              <?php $checked = in_array($b['id'], (array)old('branch_ids', $linked)) ? 'checked' : ''; ?>
              <label class="branch-item" data-name="<?= strtolower(esc($b['name'])) ?>">
                <input type="checkbox" name="branch_ids[]" value="<?= (int)$b['id'] ?>" <?= $checked ?>>
                <span class="branch-name"><?= esc($b['name']) ?></span>
                <span class="badge text-bg-light branch-badge">ID: <?= (int)$b['id'] ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Actions -->
        <div class="d-flex justify-content-end gap-2 mt-4">
          <a href="<?= site_url('admin/menus') ?>" class="btn btn-cancel">Cancel</a>
          <button type="submit" class="btn btn-submit">
            <i class="bi bi-save2"></i> Save Changes
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
/* Branch filter */
const grid = document.getElementById('branchGrid');
document.getElementById('branchSearch').addEventListener('input', function () {
  const q = this.value.toLowerCase();
  grid.querySelectorAll('.branch-item').forEach(el => {
    el.style.display = el.dataset.name.includes(q) ? '' : 'none';
  });
});
document.getElementById('selectAllBranches').addEventListener('click', () => {
  grid.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = true);
});
document.getElementById('clearAllBranches').addEventListener('click', () => {
  grid.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = false);
});

/* live preview */
const imgInput = document.getElementById('imageInput');
const imgPrev  = document.getElementById('imgPreview');
imgInput?.addEventListener('change', (e) => {
  const f = e.target.files?.[0];
  if (!f) return;
  imgPrev.src = URL.createObjectURL(f);
  imgPrev.style.display = 'block';
});

/* Sizes repeater */
const sizeList = document.getElementById('sizeList');
const addBtn   = document.getElementById('addSize');

function renderEmptyState(){
  if (!sizeList.querySelector('.size-row')) {
    sizeList.innerHTML = '<div class="size-empty">No sizes yet. Click “Add size”.</div>';
  }
}
function addSizeRow(data = {}) {
  if (sizeList.querySelector('.size-empty')) sizeList.innerHTML = '';
  const row = document.createElement('div');
  row.className = 'size-row';
  row.innerHTML = `
    <input type="hidden" name="sizes[id][]" value="${data.id??''}">
    <input type="text"   name="sizes[label][]" placeholder="Label (e.g. Medium)" value="${data.label??''}" required>
    <input type="number" name="sizes[price][]" step="0.01" min="0" placeholder="Price" value="${data.price??''}" required>
    <select name="sizes[status][]" class="form-select">
      <option value="1" ${(data.status??'1')==='1'?'selected':''}>Active</option>
      <option value="0" ${(data.status??'1')==='0'?'selected':''}>Inactive</option>
    </select>
    <input type="number" name="sizes[sort_order][]" step="1" min="0" placeholder="Sort" value="${data.sort_order??0}">
    <button type="button" class="btn btn-outline-danger btn-del" title="Remove"><i class="bi bi-x-lg"></i></button>
  `;
  row.querySelector('.btn-del').addEventListener('click', ()=>{ row.remove(); renderEmptyState(); });
  sizeList.appendChild(row);
}
addBtn.addEventListener('click', ()=>addSizeRow());
renderEmptyState();
</script>

<?= $this->include('layouts/footer') ?>
