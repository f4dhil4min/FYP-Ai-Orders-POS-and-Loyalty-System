<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/form.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">
    <div class="form-card">

      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-semibold mb-0">Feedback #<?= (int)$row['id'] ?></h3>
        <a href="<?= site_url('admin/feedback') ?>" class="btn btn-secondary btn-sm">Back</a>
      </div>

      <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
      <?php elseif (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
      <?php endif; ?>

      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <div><strong>User:</strong> <?= esc($row['user_name'] ?? ('User #'.$row['user_id'])) ?> (<?= esc($row['user_email'] ?? '') ?>)</div>
          <div><strong>Order #:</strong> #<?= (int)$row['order_id'] ?></div>
          <div><strong>Branch:</strong> <?= esc($row['branch_name'] ?? '-') ?></div>
        </div>
        <div class="col-md-6">
          <div><strong>Rating:</strong> <?= (int)$row['rating'] ?>★</div>
          <div><strong>Status:</strong> <span class="badge text-bg-<?= [
                'published'=>'success','pending'=>'warning','hidden'=>'secondary','flagged'=>'danger'
              ][$row['status']] ?? 'secondary' ?>"><?= esc($row['status']) ?></span></div>
          <div><strong>Created:</strong> <?= esc($row['created_at']) ?></div>
        </div>
      </div>

      <div class="mb-3">
        <strong>Comment:</strong>
        <div class="mt-2 p-2 border rounded bg-light"><?= nl2br(esc($row['comment'] ?? '-')) ?></div>
      </div>

      <?php if (!empty($row['image_path'])): ?>
      <div class="mb-3">
        <strong>Image:</strong>
        <div class="mt-2">
          <img src="<?= base_url($row['image_path']) ?>" alt="feedback image" class="img-fluid rounded border">
        </div>
      </div>
      <?php endif; ?>

      <form action="<?= site_url('admin/feedback/update-status/'.(int)$row['id']) ?>" method="post" class="mb-3">
        <?= csrf_field() ?>
        <label class="form-label">Update Status</label>
        <div class="d-flex gap-2">
          <select name="status" class="form-select" style="max-width:240px">
            <?php $st = $row['status']; ?>
            <option value="published" <?= $st==='published'?'selected':'' ?>>published</option>
            <option value="pending"   <?= $st==='pending'?'selected':'' ?>>pending</option>
            <option value="hidden"    <?= $st==='hidden'?'selected':''  ?>>hidden</option>
            <option value="flagged"   <?= $st==='flagged'?'selected':'' ?>>flagged</option>
          </select>
          <button class="btn btn-outline-primary">Save</button>
        </div>
      </form>

      <form action="<?= site_url('admin/feedback/reply/'.(int)$row['id']) ?>" method="post">
        <?= csrf_field() ?>
        <label class="form-label">Admin Reply (visible to customer)</label>
        <textarea name="admin_reply" rows="4" class="form-control" placeholder="Write a helpful, friendly reply…"><?= old('admin_reply', $row['admin_reply'] ?? '') ?></textarea>
        <div class="d-flex justify-content-end gap-2 mt-3">
          <button class="btn btn-submit"><i class="bi bi-reply"></i> Save Reply</button>
        </div>
      </form>

    </div>
  </div>
</div>

<?= $this->include('layouts/footer') ?>
