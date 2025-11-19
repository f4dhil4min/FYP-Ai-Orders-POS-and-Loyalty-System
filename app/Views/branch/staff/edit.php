<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/form.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">
    <div class="form-card">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-semibold mb-0">✏️ Edit Staff</h3>
      </div>

      <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
      <?php endif; ?>

      <form action="<?= site_url('branch/staff/update/' . (int)$user['id']) ?>" method="post" novalidate enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="form-section-title">Basic Information</div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Full Name</label>
            <input type="text" name="name" value="<?= old('name', $user['name'] ?? '') ?>" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Email</label>
            <input type="email" name="email" value="<?= old('email', $user['email'] ?? '') ?>" class="form-control" required>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" value="<?= old('phone', $user['phone'] ?? '') ?>" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Password (leave blank to keep)</label>
            <input type="password" name="password" class="form-control" minlength="6" placeholder="••••••••">
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label d-block">Current Photo</label>
            <?php if (!empty($user['profile_image'])): ?>
              <img src="<?= base_url($user['profile_image']) ?>" alt="Profile" style="max-height:90px;border-radius:8px;">
            <?php else: ?>
              <span class="text-muted">No photo</span>
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label">Replace Photo (optional)</label>
            <input type="file" name="profile_image" class="form-control" accept="image/*">
            <div class="form-text">JPG/PNG/WebP, max 2MB.</div>
            <img id="previewImg" src="#" alt="Preview" style="display:none;max-height:90px;border-radius:8px;margin-top:.5rem;">
          </div>
        </div>

        <div class="form-section-title">Access Control</div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Role</label>
            <?php $roleVal = old('role', $user['role'] ?? ''); ?>
            <select name="role" class="form-select" required>
              <option value="counter" <?= $roleVal==='counter'?'selected':'' ?>>Counter</option>
              <option value="kitchen" <?= $roleVal==='kitchen'?'selected':'' ?>>Kitchen</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Branch</label>
            <input type="text" class="form-control" value="<?= esc($branch['name'] ?? 'My Branch') ?>" disabled>
          </div>
        </div>

        <div class="form-section-title">Status</div>
        <div class="row g-3 mb-2">
          <div class="col-md-6">
            <?php $statusVal = (string)old('status', (string)($user['status'] ?? '1')); ?>
            <label class="form-label">Account Status</label>
            <select name="status" class="form-select" required>
              <option value="1" <?= $statusVal==='1'?'selected':'' ?>>Active</option>
              <option value="0" <?= $statusVal==='0'?'selected':'' ?>>Inactive</option>
            </select>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
          <a href="<?= site_url('branch/staff') ?>" class="btn btn-cancel">Cancel</a>
          <button type="submit" class="btn btn-submit"><i class="bi bi-save2"></i> Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
const fileInput2 = document.querySelector('input[name="profile_image"]');
const preview2   = document.getElementById('previewImg');
if (fileInput2) {
  fileInput2.addEventListener('change', function () {
    const [file] = this.files || [];
    if (file) { preview2.src = URL.createObjectURL(file); preview2.style.display = 'block'; }
    else { preview2.src = '#'; preview2.style.display = 'none'; }
  });
}
</script>

<?= $this->include('layouts/footer') ?>
