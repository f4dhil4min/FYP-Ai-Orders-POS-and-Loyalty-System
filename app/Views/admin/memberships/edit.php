<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/form.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">
    <div class="form-card">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-semibold mb-0">✏️ Edit Membership</h3>
        <a href="<?= site_url('admin/memberships') ?>" class="btn btn-sm btn-outline-secondary">
          <i class="bi bi-arrow-left"></i> Back
        </a>
      </div>

      <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
      <?php elseif (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
      <?php endif; ?>

      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <div><strong>User:</strong> <?= esc($row['user_name'] ?? ('User #'.$row['user_id'])) ?> (<?= esc($row['user_email'] ?? '') ?>)</div>
          <div><strong>Card No:</strong> <?= esc($row['card_no'] ?? '-') ?></div>
          <div><strong>Display Code:</strong> <code id="displayCode"><?= esc($row['display_code']) ?></code></div>
        </div>
        <div class="col-md-6">
          <div><strong>Status:</strong> <?= (int)$row['status'] ? 'Active' : 'Disabled' ?></div>
          <div><strong>Last Used:</strong> <?= esc($row['last_used_at'] ?? '-') ?></div>
          <div><strong>Updated:</strong> <?= esc($row['updated_at'] ?? '-') ?></div>
        </div>
      </div>

      <?php $uid = (int)($row['user_id'] ?? 0); ?>
      <div class="mb-4">
        <label class="form-label">QR Code (server-generated PNG)</label>
        <div class="d-flex align-items-start gap-3 flex-wrap">
          <div>
            <img
              src="<?= base_url('storage/uploads/memberships/'.$uid.'.png') ?>?v=<?= urlencode($row['updated_at'] ?? time()) ?>"
              alt="Membership QR"
              width="260" height="260"
              class="img-thumbnail"
            >
            <div class="mt-2">
              <a class="btn btn-sm btn-outline-secondary" target="_blank"
                 href="<?= base_url('storage/uploads/memberships/'.$uid.'.png') ?>?v=<?= urlencode($row['updated_at'] ?? time()) ?>">
                <i class="bi bi-box-arrow-up-right"></i> Open PNG
              </a>
            </div>
          </div>

          <div class="flex-grow-1">
            <div class="text-muted small">Token (QR payload): <code><?= esc($row['qr_token']) ?></code></div>

            <div class="d-flex gap-2 mt-3 flex-wrap">
              <form action="<?= site_url('admin/memberships/regenerate/'.(int)$row['id']) ?>" method="post">
                <?= csrf_field() ?>
                <button class="btn btn-outline-warning btn-sm">
                  <i class="bi bi-arrow-clockwise"></i> Regenerate Token + QR
                </button>
              </form>

              <form action="<?= site_url('admin/memberships/rebuild/'.(int)$row['id']) ?>" method="post">
                <?= csrf_field() ?>
                <button class="btn btn-outline-secondary btn-sm">
                  <i class="bi bi-image"></i> Rebuild QR Image (same token)
                </button>
              </form>

              <form action="<?= site_url('admin/memberships/regenerate-code/'.(int)$row['id']) ?>" method="post">
                <?= csrf_field() ?>
                <button class="btn btn-outline-primary btn-sm">
                  <i class="bi bi-shuffle"></i> Regenerate Display Code
                </button>
              </form>
            </div>

            <div class="alert alert-warning mt-3 small mb-0">
              <i class="bi bi-shield-lock"></i>
              Token is secret (embedded in QR). Share the <strong>Display Code</strong> for manual entry; do not expose the token publicly.
            </div>
          </div>
        </div>
      </div>

      <!-- Status-only update -->
      <form action="<?= site_url('admin/memberships/update/'.(int)$row['id']) ?>" method="post" novalidate class="mb-4">
        <?= csrf_field() ?>
        <div class="row g-3">
          <div class="col-md-3">
            <label class="form-label">Status</label>
            <?php $st = (string)old('status',(string)$row['status']); ?>
            <select name="status" class="form-select">
              <option value="1" <?= $st==='1'?'selected':'' ?>>Active</option>
              <option value="0" <?= $st==='0'?'selected':'' ?>>Disabled</option>
            </select>
          </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-3">
          <button class="btn btn-submit">
            <i class="bi bi-save2"></i> Save
          </button>
        </div>
      </form>

      <div class="form-section-title">Recent Scans</div>
      <div class="table-responsive">
        <table class="table table-sm">
          <thead>
            <tr>
              <th>#</th><th>When</th><th>Action</th><th>Source</th>
              <th>Points</th><th>Amount</th><th>Staff</th><th>Branch</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($logs)): $i=1; foreach ($logs as $g): ?>
              <tr>
                <td><?= $i++ ?></td>
                <td><?= esc($g['created_at']) ?></td>
                <td><?= esc($g['action']) ?></td>
                <td><?= esc($g['source']) ?></td>
                <td><?= is_null($g['points_delta'])?'-':(int)$g['points_delta'] ?></td>
                <td><?= is_null($g['amount_rm'])?'-':'RM '.number_format((float)$g['amount_rm'],2) ?></td>
                <td><?= (int)($g['staff_id'] ?? 0) ?></td>
                <td><?= (int)($g['branch_id'] ?? 0) ?></td>
              </tr>
            <?php endforeach; else: ?>
              <tr><td colspan="8" class="text-muted">No scan logs yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

    </div>
  </div>
</div>

<?= $this->include('layouts/footer') ?>
