<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/form.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">
    <div class="form-card">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-semibold mb-0">✏️ Edit Points Policy</h3>
      </div>

      <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
      <?php endif; ?>

      <form action="<?= site_url('admin/points/policies/update/' . (int)$row['id']) ?>" method="post" novalidate>
        <?= csrf_field() ?>

        <div class="form-section-title">Basic</div>
        <div class="row g-3 mb-3">
          <div class="col-md-4">
            <label class="form-label">Code</label>
            <input type="text" name="code" value="<?= old('code',$row['code']) ?>" class="form-control" required>
          </div>
          <div class="col-md-8">
            <label class="form-label">Name</label>
            <input type="text" name="name" value="<?= old('name',$row['name']) ?>" class="form-control" required>
          </div>
        </div>

        <div class="form-section-title">Rules</div>
        <div class="row g-3 mb-3">
          <div class="col-md-4">
            <label class="form-label">Earn Rate (pts / RM 1)</label>
            <input type="number" step="0.0001" name="earn_rate" value="<?= old('earn_rate',$row['earn_rate']) ?>" class="form-control" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Redeem Value (RM / 1 pt)</label>
            <input type="number" step="0.0001" name="redeem_value" value="<?= old('redeem_value',$row['redeem_value']) ?>" class="form-control" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Expiry (days)</label>
            <input type="number" name="expiry_days" value="<?= old('expiry_days',$row['expiry_days']) ?>" class="form-control" required>
          </div>
        </div>

        <div class="form-section-title">Status</div>
        <div class="row g-3 mb-2">
          <div class="col-md-4">
            <?php $st = (string)old('status',(string)$row['status']); ?>
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <option value="1" <?= $st==='1'?'selected':'' ?>>Enabled</option>
              <option value="0" <?= $st==='0'?'selected':'' ?>>Disabled</option>
            </select>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
          <a href="<?= site_url('admin/points/policies') ?>" class="btn btn-cancel">Cancel</a>
          <button type="submit" class="btn btn-submit"><i class="bi bi-save2"></i> Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?= $this->include('layouts/footer') ?>
