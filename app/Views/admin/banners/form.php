<?php
declare(strict_types=1);
/** @var array|null $banner */
/** @var array $placements */
helper(['url']); // safe

$banner      = is_array($banner ?? null) ? $banner : [];
$isEdit      = !empty($banner['id']);
$id          = (int)($banner['id'] ?? 0);

$title       = (string)($banner['title'] ?? '');
$subtitle    = (string)($banner['subtitle'] ?? '');
$imagePath   = (string)($banner['image_path'] ?? '');

// Back-compat: prefer new keys but fall back if older rows exist
$ctaLabel    = (string)($banner['cta_label'] ?? $banner['button_text'] ?? '');
$linkUrl     = (string)($banner['link_url']  ?? $banner['button_url']  ?? '');

$placement   = (string)($banner['placement'] ?? (array_key_first($placements ?? []) ?? ''));
$status      = (int)   ($banner['status'] ?? 1);
$startAt     = (string)($banner['start_at'] ?? '');
$endAt       = (string)($banner['end_at'] ?? '');
?>
<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/form.css?v=1') ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<div class="main-content">
  <div class="container-fluid px-0">

    <div class="d-flex align-items-center justify-content-between mb-3">
      <h3 class="fw-semibold mb-1"><?= $isEdit ? 'Edit Banner' : 'Create Banner' ?></h3>
      <div class="d-flex gap-2">
        <a href="<?= site_url('admin/banners') ?>" class="btn btn-light btn-sm">
          <i class="bi bi-arrow-left"></i> Back
        </a>
      </div>
    </div>

    <?php if ($errors = session('errors')): ?>
      <div class="alert alert-danger">
        <div class="fw-semibold mb-1">Please fix the errors below</div>
        <ul class="mb-0">
          <?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form class="form-card" method="post"
          action="<?= $isEdit ? site_url('admin/banners/update/'.$id) : site_url('admin/banners/store') ?>"
          enctype="multipart/form-data">
      <?= csrf_field() ?>

      <div class="row g-3">
        <div class="col-lg-8">
          <div class="form-section-title">Content</div>

          <div class="mb-3">
            <label class="form-label">Title</label>
            <input name="title" type="text" class="form-control" required value="<?= esc($title) ?>">
          </div>

          <div class="mb-3">
            <label class="form-label">Subtitle</label>
            <input name="subtitle" type="text" class="form-control" value="<?= esc($subtitle) ?>">
          </div>

          <div class="row g-3">
            <div class="col-sm-6">
              <label class="form-label">Button Text</label>
              <!-- use controller key: cta_label -->
              <input name="cta_label" type="text" class="form-control" value="<?= esc($ctaLabel) ?>">
            </div>
            <div class="col-sm-6">
              <label class="form-label">Button URL</label>
              <!-- use controller key: link_url -->
              <input name="link_url" type="url" class="form-control" value="<?= esc($linkUrl) ?>" placeholder="https://">
              <div class="form-text">Leave blank to hide the button.</div>
            </div>
          </div>

          <div class="form-section-title">Image</div>
          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label">Upload Image</label>
              <input name="image" type="file" class="form-control" accept="image/*">
              <div class="form-text">Recommended 1600×900 (16:9). JPG/PNG/WebP.</div>
            </div>
            <div class="col-md-4">
              <label class="form-label">Current Preview</label>
              <div class="border rounded-3 p-2 text-center">
                <?php if ($imagePath): ?>
                  <img src="<?= base_url($imagePath) ?>" alt="preview" style="max-width:100%;border-radius:10px">
                <?php else: ?>
                  <div class="text-muted small">No image uploaded</div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div><!-- /col-lg-8 -->

        <div class="col-lg-4">
          <div class="form-section-title">Settings</div>

          <div class="mb-3">
            <label class="form-label">Placement</label>
            <select name="placement" class="form-select">
              <?php foreach (($placements ?? []) as $key => $label): ?>
                <option value="<?= esc($key) ?>" <?= $placement===$key?'selected':''; ?>><?= esc($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Sort order is controlled by drag & drop in the list page -->
          <div class="mb-3">
            <label class="form-label">Order</label>
            <input type="text" class="form-control" value="Drag to reorder on list page" disabled>
            <div class="form-text">Use the ☰ handle in the table to change order.</div>
          </div>

          <div class="mb-3">
            <label class="form-label d-block">Visibility</label>
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="statusSwitch" name="status" value="1" <?= $status ? 'checked' : '' ?>>
              <label class="form-check-label" for="statusSwitch">Active</label>
            </div>
          </div>

          <div class="form-section-title">Schedule</div>

          <div class="mb-3">
            <label class="form-label">Start At</label>
            <input name="start_at" type="datetime-local" class="form-control" step="60"
                   value="<?= $startAt ? date('Y-m-d\TH:i', strtotime($startAt)) : '' ?>">
            <div class="form-text">Optional. Leave blank to start immediately.</div>
          </div>

          <div class="mb-3">
            <label class="form-label">End At</label>
            <input name="end_at" type="datetime-local" class="form-control" step="60"
                   value="<?= $endAt ? date('Y-m-d\TH:i', strtotime($endAt)) : '' ?>">
            <div class="form-text">Optional. Leave blank for no end date.</div>
          </div>

          <div class="d-flex gap-2 mt-2">
            <button class="btn btn-submit" type="submit">
              <i class="bi bi-check2-circle"></i> Save
            </button>
            <a class="btn btn-cancel" href="<?= site_url('admin/banners') ?>">Cancel</a>
          </div>
        </div><!-- /col-lg-4 -->
      </div>
    </form>

  </div>
</div>

<?= $this->include('layouts/footer') ?>
