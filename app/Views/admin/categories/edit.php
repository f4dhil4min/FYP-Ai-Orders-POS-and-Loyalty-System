<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/form.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">
    <div class="form-card">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-semibold mb-0">Edit Category</h3>
      </div>

      <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
      <?php endif; ?>

      <form action="<?= site_url('admin/categories/update/' . (int)$category['id']) ?>" method="post" novalidate>
        <?= csrf_field() ?>

        <!-- Basic -->
        <div class="form-section-title">Basic</div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Name</label>
            <input type="text" name="name" value="<?= old('name',$category['name'] ?? '') ?>" maxlength="100" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Description (optional)</label>
            <input type="text" name="description" value="<?= old('description',$category['description'] ?? '') ?>" maxlength="255" class="form-control">
          </div>
        </div>

        <!-- Status -->
        <div class="form-section-title">Status</div>
        <div class="row g-3 mb-2">
          <div class="col-md-6">
            <?php $statusVal = (string)old('status', (string)($category['status'] ?? '1')); ?>
            <label class="form-label">Status</label>
            <select name="status" class="form-select" required>
              <option value="1" <?= $statusVal==='1'?'selected':'' ?>>Active</option>
              <option value="0" <?= $statusVal==='0'?'selected':'' ?>>Inactive</option>
            </select>
          </div>
        </div>

        <!-- Actions -->
        <div class="d-flex justify-content-end gap-2 mt-4">
          <a href="<?= site_url('admin/categories') ?>" class="btn btn-cancel">Cancel</a>
          <button type="submit" class="btn btn-submit">
            <i class="bi bi-save2"></i> Save Changes
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?= $this->include('layouts/footer') ?>
