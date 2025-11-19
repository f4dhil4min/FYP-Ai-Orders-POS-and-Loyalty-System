<?php
/**
 * Props:
 * - icon (bootstrap icon class)
 * - title
 * - subtitle (optional)
 * - key
 * - value (0/1)
 */
?>
<label class="it toggle">
  <div class="licon"><i class="bi <?= esc($icon) ?>"></i></div>
  <div class="meta">
    <div class="title"><?= esc($title) ?></div>
    <?php if(!empty($subtitle)): ?>
      <div class="sub"><?= esc($subtitle) ?></div>
    <?php endif; ?>
  </div>
  <input type="checkbox" data-key="<?= esc($key) ?>" <?= !empty($value) ? 'checked' : '' ?>>
</label>
