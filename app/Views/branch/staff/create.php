<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/form.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">
    <div class="form-card">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-semibold mb-0">Add Staff (Counter/Kitchen)</h3>
      </div>

      <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
      <?php endif; ?>

      <form action="<?= site_url('branch/staff/store') ?>" method="post" novalidate enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="form-section-title">Basic Information</div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Full Name</label>
            <input type="text" name="name" value="<?= old('name') ?>" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Email</label>
            <input type="email" name="email" value="<?= old('email') ?>" class="form-control" required>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" value="<?= old('phone') ?>" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Password</label>
            <div class="input-group">
              <input type="password" name="password" class="form-control" minlength="6" required>
            </div>
            <div class="form-text">Minimum 6 characters.</div>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Profile Photo (optional)</label>
            <input type="file" name="profile_image" class="form-control" accept="image/*">
            <div class="form-text">JPG/PNG/WebP, max 2MB.</div>
          </div>
          <div class="col-md-6 d-flex align-items-end">
            <img id="previewImg" src="#" alt="Preview" style="display:none;max-height:90px;border-radius:8px;">
          </div>
        </div>

        <div class="form-section-title">Access Control</div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Role</label>
            <select name="role" class="form-select" required>
              <option value="" <?= old('role')===''?'selected':'' ?>>-- Select Role --</option>
              <option value="counter" <?= old('role')==='counter'?'selected':'' ?>>Counter</option>
              <option value="kitchen" <?= old('role')==='kitchen'?'selected':'' ?>>Kitchen</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Branch</label>
            <input type="text" class="form-control" value="<?= esc($branch['name'] ?? 'My Branch') ?>" disabled>
            <!-- Force on server anyway -->
          </div>
        </div>

        <div class="form-section-title">Status</div>
        <div class="row g-3 mb-2">
          <div class="col-md-6">
            <?php $statusVal = (string)old('status','1'); ?>
            <label class="form-label">Account Status</label>
            <select name="status" class="form-select" required>
              <option value="1" <?= $statusVal==='1'?'selected':'' ?>>Active</option>
              <option value="0" <?= $statusVal==='0'?'selected':'' ?>>Inactive</option>
            </select>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
          <a href="<?= site_url('branch/staff') ?>" class="btn btn-cancel">Cancel</a>
          <button type="submit" class="btn btn-submit"><i class="bi bi-check2-circle"></i> Create Staff</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
const fileInput = document.querySelector('input[name="profile_image"]');
const preview   = document.getElementById('previewImg');
if (fileInput) {
  fileInput.addEventListener('change', function () {
    const [file] = this.files || [];
    if (file) { preview.src = URL.createObjectURL(file); preview.style.display = 'block'; }
    else { preview.src = '#'; preview.style.display = 'none'; }
  });
}
</script>

<?= $this->include('layouts/footer') ?>
