<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/form.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">
    <div class="form-card">

      <!-- Page Header -->
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-semibold mb-0">Add New User</h3>
      </div>

      <!-- Flash Errors -->
      <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
      <?php endif; ?>

      <form action="<?= site_url('admin/users/store') ?>" method="post" novalidate enctype="multipart/form-data">
        <?= csrf_field() ?>

        <!-- ================== Basic Information ================== -->
        <div class="form-section-title">Basic Information</div>
        <div class="row g-3 mb-3">
          <!-- Name -->
          <div class="col-md-6">
            <label for="name" class="form-label">Full Name</label>
            <input
              type="text"
              id="name"
              name="name"
              value="<?= old('name') ?>"
              maxlength="100"
              class="form-control"
              autocomplete="name"
              required
            >
          </div>

          <!-- Email -->
          <div class="col-md-6">
            <label for="email" class="form-label">Email</label>
            <input
              type="email"
              id="email"
              name="email"
              value="<?= old('email') ?>"
              maxlength="100"
              class="form-control"
              autocomplete="email"
              required
            >
          </div>
        </div>

        <div class="row g-3 mb-3">
          <!-- Phone -->
          <div class="col-md-6">
            <label for="phone" class="form-label">Phone Number</label>
            <input
              type="text"
              id="phone"
              name="phone"
              value="<?= old('phone') ?>"
              maxlength="30"
              class="form-control"
              inputmode="tel"
              placeholder="e.g. 011-12345678"
              
            >
          </div>

          <!-- Password -->
          <div class="col-md-6">
            <label for="password" class="form-label">Password</label>
            <div class="input-group">
              <input
                type="password"
                id="password"
                name="password"
                class="form-control"
                minlength="6"
                autocomplete="new-password"
                required
              >
              <button type="button" class="btn btn-outline-secondary" id="togglePassword" title="Show/Hide password">
                <i class="bi bi-eye"></i>
              </button>
            </div>
            <div class="form-text">Minimum 6 characters.</div>
          </div>
        </div>

        <!-- ================== Profile Photo (optional) ================== -->
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label for="profile_image" class="form-label">Profile Photo (optional)</label>
            <input type="file" id="profile_image" name="profile_image" class="form-control" accept="image/*">
            <div class="form-text">JPG/PNG/WebP, max 2MB.</div>
          </div>
          <div class="col-md-6 d-flex align-items-end">
            <img id="previewImg" src="#" alt="Preview" style="display:none;max-height:90px;border-radius:8px;">
          </div>
        </div>

        <!-- ================== Access Control ================== -->
        <div class="form-section-title">Access Control</div>
        <div class="row g-3 mb-3">
          <!-- Role -->
          <div class="col-md-6">
            <label for="roleSelect" class="form-label">Role</label>
            <select name="role" id="roleSelect" class="form-select" required>
              <option value="" <?= old('role') === '' ? 'selected' : '' ?>>-- Select Role --</option>
              <option value="administrator" <?= old('role') === 'administrator' ? 'selected' : '' ?>>Administrator</option>
              <option value="branch"        <?= old('role') === 'branch'        ? 'selected' : '' ?>>Branch</option>
              <option value="counter"       <?= old('role') === 'counter'       ? 'selected' : '' ?>>Counter</option>
              <option value="kitchen"       <?= old('role') === 'kitchen'       ? 'selected' : '' ?>>Kitchen</option>
              <option value="customer"      <?= old('role') === 'customer'      ? 'selected' : '' ?>>Customer</option>
            </select>
          </div>

          <!-- Branch -->
          <div class="col-md-6">
            <label for="branchSelect" class="form-label">Assign Branch</label>
            <select name="branch_id" id="branchSelect" class="form-select">
              <option value="">-- None / Not Applicable --</option>
              <?php foreach ($branches as $branch): ?>
                <option
                  value="<?= (int)$branch['id'] ?>"
                  <?= old('branch_id') == $branch['id'] ? 'selected' : '' ?>
                >
                  <?= esc($branch['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">Branch is required for Branch/Counter/Kitchen roles; not applicable for Administrator/Customer.</div>
          </div>
        </div>

        <!-- ================== Status ================== -->
        <div class="form-section-title">Status</div>
        <div class="row g-3 mb-2">
          <div class="col-md-6">
            <?php $statusVal = (string)old('status', '1'); ?>
            <label for="statusSelect" class="form-label">Account Status</label>
            <select id="statusSelect" name="status" class="form-select" required>
              <option value="1" <?= $statusVal === '1' ? 'selected' : '' ?>>Active</option>
              <option value="0" <?= $statusVal === '0' ? 'selected' : '' ?>>Inactive</option>
            </select>
          </div>
        </div>

        <!-- ================== Actions ================== -->
        <div class="d-flex justify-content-end gap-2 mt-4">
          <a href="<?= site_url('admin/users') ?>" class="btn btn-cancel">Cancel</a>
          <button type="submit" class="btn btn-submit">
            <i class="bi bi-check2-circle"></i> Create User
          </button>
        </div>
      </form>

    </div>
  </div>
</div>

<script>
// Toggle show/hide password
document.getElementById('togglePassword').addEventListener('click', function () {
  const input = document.getElementById('password');
  const icon = this.querySelector('i');
  if (input.type === 'password') {
    input.type = 'text';
    icon.classList.replace('bi-eye', 'bi-eye-slash');
  } else {
    input.type = 'password';
    icon.classList.replace('bi-eye-slash', 'bi-eye');
  }
});

// Auto-disable Branch for administrator/customer; enable otherwise
const roleSelect = document.getElementById('roleSelect');
const branchSelect = document.getElementById('branchSelect');

function toggleBranchSelect() {
  const role = roleSelect.value;
  const disable = (role === 'administrator' || role === 'customer');
  if (disable) branchSelect.value = '';
  branchSelect.disabled = disable;
}
roleSelect.addEventListener('change', toggleBranchSelect);
toggleBranchSelect(); // initial state (respects old('role'))

// Live preview
const fileInput = document.getElementById('profile_image');
const preview   = document.getElementById('previewImg');
if (fileInput) {
  fileInput.addEventListener('change', function () {
    const [file] = this.files || [];
    if (file) {
      preview.src = URL.createObjectURL(file);
      preview.style.display = 'block';
    } else {
      preview.src = '#';
      preview.style.display = 'none';
    }
  });
}
</script>

<?= $this->include('layouts/footer') ?>
