<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/form.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">
    <div class="form-card">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-semibold mb-0">Record Cash Payment</h3>
      </div>

      <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
      <?php endif; ?>

      <form action="<?= site_url('admin/payments/store-cash') ?>" method="post" novalidate>
        <?= csrf_field() ?>

        <div class="row g-3 mb-3">
          <div class="col-md-3">
            <label class="form-label">User ID (optional)</label>
            <input type="number" name="user_id" value="<?= old('user_id') ?>" class="form-control">
          </div>
          <div class="col-md-3">
            <label class="form-label">Amount (RM)</label>
            <input type="number" step="0.01" name="amount" value="<?= old('amount','0.00') ?>" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Description (optional)</label>
            <input type="text" name="desc" value="<?= old('desc') ?>" class="form-control" maxlength="255">
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
          <a href="<?= site_url('admin/payments') ?>" class="btn btn-cancel">Cancel</a>
          <button type="submit" class="btn btn-submit"><i class="bi bi-check2-circle"></i> Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?= $this->include('layouts/footer') ?>
