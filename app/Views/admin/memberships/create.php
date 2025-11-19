<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/form.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">
    <div class="form-card">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-semibold mb-0">Create Membership</h3>
      </div>

      <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
      <?php endif; ?>

      <form action="<?= site_url('admin/memberships/store') ?>" method="post" novalidate>
        <?= csrf_field() ?>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Customer</label>
            <select name="user_id" class="form-select" required>
              <option value="">-- Select Customer (without membership) --</option>
              <?php foreach ($users as $u): ?>
                <option value="<?= (int)$u['id'] ?>">
                  <?= esc($u['name']) ?> (<?= esc($u['email']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">Only users with role <code>customer</code> are listed.</div>
          </div>
          <div class="col-md-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <option value="1">Active</option>
              <option value="0">Disabled</option>
            </select>
          </div>
        </div>

        <div class="alert alert-info small">
          <i class="bi bi-info-circle"></i>
          Display code and QR will be <strong>auto-generated</strong> on save.
          The QR PNG will be stored at
          <code>public/storage/uploads/memberships/&lt;user_id&gt;.png</code>.
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
          <a href="<?= site_url('admin/memberships') ?>" class="btn btn-cancel">Cancel</a>
          <button class="btn btn-submit">
            <i class="bi bi-check2-circle"></i> Create
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?= $this->include('layouts/footer') ?>
