<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/form.css') ?>">

<style>
  .grid-menus{max-height:360px;overflow:auto;border:1px solid #eee;border-radius:10px;padding:.5rem;background:#fff}
  .menu-item{display:flex;align-items:center;gap:.6rem;border:1px solid #eee;border-radius:10px;padding:.45rem .6rem;margin:.35rem;white-space:nowrap}
  .menu-grid{display:flex;flex-wrap:wrap;margin:.25rem -.35rem}
  .menu-name{font-weight:500}
  .menu-badge{margin-left:auto}
</style>

<div class="main-content">
  <div class="container-fluid mt-4">
    <div class="form-card">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-semibold mb-0">Add Voucher</h3>
      </div>

      <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
      <?php endif; ?>

      <form action="<?= site_url('admin/vouchers/store') ?>" method="post" novalidate>
        <?= csrf_field() ?>

        <div class="row g-3 mb-3">
          <div class="col-md-3">
            <label class="form-label">Code</label>
            <input type="text" name="code" value="<?= old('code') ?>" class="form-control" placeholder="SAVE10" required>
          </div>
          <div class="col-md-5">
            <label class="form-label">Name</label>
            <input type="text" name="name" value="<?= old('name') ?>" class="form-control" required>
          </div>
          <div class="col-md-2">
            <label class="form-label">Type</label>
            <?php $typeOld = old('type','amount'); ?>
            <select name="type" id="typeSelect" class="form-select" required>
              <option value="amount"  <?= $typeOld==='amount'?'selected':'' ?>>Amount (RM off)</option>
              <option value="percent" <?= $typeOld==='percent'?'selected':'' ?>>Percent (% off)</option>
              <option value="menu"    <?= $typeOld==='menu'?'selected':'' ?>>Menu (free items)</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Status</label>
            <?php $st = (string)old('status','1'); ?>
            <select name="status" class="form-select" required>
              <option value="1" <?= $st==='1'?'selected':'' ?>>Active</option>
              <option value="0" <?= $st==='0'?'selected':'' ?>>Inactive</option>
            </select>
          </div>
        </div>

        <!-- Amount -->
        <div class="row g-3 mb-3 type amount">
          <div class="col-md-4">
            <label class="form-label">Amount (RM off)</label>
            <input type="number" step="0.01" name="amount_rm" value="<?= old('amount_rm','0.00') ?>" class="form-control">
          </div>
        </div>

        <!-- Percent -->
        <div class="row g-3 mb-3 type percent" style="display:none">
          <div class="col-md-4">
            <label class="form-label">Percent Off (%)</label>
            <input type="number" step="0.01" name="percent_off" value="<?= old('percent_off','10.00') ?>" class="form-control">
          </div>
        </div>

        <!-- Menu -->
        <div class="type menu" style="display:none">
          <div class="form-section-title">Eligible Menus</div>
          <div class="row g-3 mb-2">
            <div class="col-md-4">
              <label class="form-label">Free Quantity per Redemption</label>
              <input type="number" name="menu_free_qty" value="<?= old('menu_free_qty','1') ?>" min="1" class="form-control">
            </div>
            <div class="col-md-8">
              <label class="form-label">Search</label>
              <input type="text" id="menuSearch" placeholder="Search menus…" class="form-control">
            </div>
          </div>
          <div class="grid-menus">
            <div class="menu-grid" id="menuGrid">
              <?php foreach ($menus as $m): ?>
                <label class="menu-item" data-name="<?= strtolower(esc($m['name'])) ?>">
                  <input type="checkbox" name="menu_ids[]" value="<?= (int)$m['id'] ?>">
                  <span class="menu-name"><?= esc($m['name']) ?></span>
                  <span class="badge text-bg-light menu-badge">RM <?= number_format((float)$m['price'],2) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <div class="form-section-title">Rules</div>
        <div class="row g-3 mb-3">
          <div class="col-md-3">
            <label class="form-label">Points Cost</label>
            <input type="number" name="points_cost" value="<?= old('points_cost','0') ?>" min="0" class="form-control" required>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Start At (optional)</label>
            <input type="datetime-local" name="start_at" value="<?= old('start_at') ?>" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label">End At (optional)</label>
            <input type="datetime-local" name="end_at" value="<?= old('end_at') ?>" class="form-control">
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
          <a href="<?= site_url('admin/vouchers') ?>" class="btn btn-cancel">Cancel</a>
          <button type="submit" class="btn btn-submit"><i class="bi bi-check2-circle"></i> Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
const typeSelect = document.getElementById('typeSelect');
function toggleTypes(){
  const v = typeSelect.value;
  document.querySelectorAll('.type').forEach(el=>el.style.display='none');
  document.querySelector('.type.'+v).style.display='';
}
typeSelect.addEventListener('change', toggleTypes);
toggleTypes();

const grid = document.getElementById('menuGrid');
document.getElementById('menuSearch')?.addEventListener('input', function(){
  const q = this.value.toLowerCase();
  grid.querySelectorAll('.menu-item').forEach(el=>{
    el.style.display = el.dataset.name.includes(q) ? '' : 'none';
  });
});
</script>

<?= $this->include('layouts/footer') ?>
