<?php
declare(strict_types=1);
/**
 * View: app/Views/customer/order_show.php
 */
helper(['url','html']);

$o        = is_array($order ?? null) ? $order : [];
$itsRaw   = is_array($items ?? null) ? $items : [];
$logs     = is_array($logs ?? null) ? $logs : [];
$voucher  = $voucher ?? null;
$walletTx = $walletTx ?? null;
$calc     = array_merge(['items'=>0,'pack'=>0,'delivery'=>0,'discount'=>0,'grand'=>0], $calc ?? []);

function _rm($n){ return 'RM ' . number_format((float)$n, 2); }
function _statusChip($s){
  $s = strtolower((string)$s);
  if (in_array($s,['pending','confirmed','preparing','ready'],true)) return '<span class="st st-active">'.ucfirst($s).'</span>';
  if ($s==='completed') return '<span class="st st-done">Completed</span>';
  if ($s==='cancelled') return '<span class="st st-cancel">Cancelled</span>';
  return '<span class="st">'.ucfirst($s).'</span>';
}
function _img($path){
  $p = (string)($path ?? '');
  if ($p === '') return base_url('assets/img/placeholder/menu.png');
  if (preg_match('~^(https?:)?//~i', $p)) return $p;
  return base_url($p);
}
function _unit_price(array $it): float {
  $candidates = [
    'unit_price_rm','unit_price','price_rm','price','final_price','branch_price',
    'unit_price_cents','price_cents'
  ];
  foreach ($candidates as $k) {
    if (!array_key_exists($k, $it)) continue;
    $v = $it[$k];
    if ($v === null || $v === '') continue;
    $n = str_ends_with($k,'_cents') ? ((float)$v / 100) : (float)$v;
    if ($n > 0) return $n;
  }
  return 0.0;
}

$its = [];
foreach ($itsRaw as $row) {
  $qty  = (int)($row['qty'] ?? 0);
  $unit = _unit_price($row);
  if ($qty <= 0 || $unit <= 0) continue;
  $row['_qty']  = $qty;
  $row['_unit'] = $unit;
  $row['_line'] = $qty * $unit;
  $its[] = $row;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Order <?= esc($o['order_no'] ?? '#') ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="<?= base_url('assets/css/customer/customer-theme.css') ?>">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

<header class="c-hero c-hero--has-right">
  <div class="c-hero__inner">
    <button type="button" class="c-back" onclick="history.back()" aria-label="Back">
      <i class="bi bi-chevron-left"></i>
    </button>
    <div class="c-hero__title">
      <div class="c-hero__kicker">Order</div>
      <h1 class="c-hero__h1"><?= esc($o['order_no'] ?? '-') ?></h1>
    </div>
    <a class="c-right" href="<?= site_url('app/orders') ?>" aria-label="Orders">
      <i class="bi bi-receipt"></i>
    </a>
  </div>
</header>

<main class="os-wrap">

  <!-- Actions -->
  <section class="os-card os-actions">
    <a class="btn" href="<?= site_url('app/orders') ?>"><i class="bi bi-list-ul"></i> Back to Orders</a>
  </section>

  <!-- Status / Queue / Branch -->
  <section class="os-card">
    <?php
      $prefix = strtoupper(trim((string)($o['queue_prefix_disp'] ?? $o['queue_prefix'] ?? '')));
      if ($prefix === '' || $prefix === 'C1') $prefix = 'M1';
      $qNo = (int)($o['queue_no'] ?? 0);
      $createdTs = !empty($o['created_at']) ? strtotime((string)$o['created_at']) : time();
    ?>
    <div class="os-row os-justify">
      <div class="os-row">
        <div class="os-q"><?= esc($prefix) ?><?= $qNo ?: '' ?></div>
        <div class="os-meta">
          <div class="os-v"><?= esc($o['branch_name'] ?? '—') ?></div>
          <div class="os-k"><i class="bi bi-calendar-event"></i>
            <?= esc(date('d M Y, h:i A', $createdTs)) ?>
          </div>
        </div>
      </div>
      <div><?= _statusChip($o['status'] ?? '') ?></div>
    </div>
  </section>

  <!-- Contact -->
  <section class="os-card">
    <div class="os-line"><div class="os-k">Pickup Name</div><div class="os-v"><?= esc($o['pickup_name'] ?? '—') ?></div></div>
    <div class="os-line"><div class="os-k">Pickup Phone</div><div class="os-v"><?= esc($o['pickup_phone'] ?? '—') ?></div></div>
    <?php if (!empty($o['pickup_time_label'])): ?>
      <div class="os-line"><div class="os-k">Pickup Time</div><div class="os-v"><?= esc($o['pickup_time_label']) ?></div></div>
    <?php endif; ?>
    <?php if (!empty($o['note'])): ?>
      <div class="os-line"><div class="os-k">Note</div><div><?= esc($o['note']) ?></div></div>
    <?php endif; ?>
  </section>

  <!-- Items -->
  <section class="os-card">
    <div class="os-k os-mb6">Items</div>
    <?php if (!$its): ?>
      <div class="os-muted">No items.</div>
    <?php else: ?>
      <?php foreach ($its as $it):
        $qty  = (int)$it['_qty'];
        $nm   = (string)($it['display_name'] ?? $it['name_snap'] ?? $it['item_name'] ?? $it['name'] ?? 'Item');
        $opts = trim(implode(' ', array_filter([
          (string)($it['size_label'] ?? ''),
          (string)($it['sugar_label'] ?? ''),
          (string)($it['options_snap'] ?? $it['options'] ?? ''),
        ])));
        $unit = (float)$it['_unit'];
        $line = (float)$it['_line'];
        $img  = _img($it['image_snap'] ?? $it['menu_image'] ?? $it['image'] ?? '');
      ?>
      <div class="os-item">
        <div class="os-pic"><img src="<?= esc($img) ?>" alt=""></div>
        <div>
          <div class="os-v"><?= esc($nm) ?> × <?= $qty ?></div>
          <?php if ($opts): ?><div class="os-muted os-small"><?= esc($opts) ?></div><?php endif; ?>
          <div class="os-muted os-small">Unit: <?= _rm($unit) ?></div>
        </div>
        <div class="os-v"><?= _rm($line) ?></div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <!-- Totals -->
  <section class="os-card">
    <div class="os-line"><div class="os-k">Items Amount</div><div class="os-v"><?= _rm($calc['items']) ?></div></div>
    <div class="os-line"><div class="os-k">Voucher / Discount</div><div class="os-v">-<?= _rm($calc['discount']) ?></div></div>
    <div class="os-line"><div class="os-k">Packaging Fee</div><div class="os-v"><?= _rm($calc['pack']) ?></div></div>
    <div class="os-line"><div class="os-k">Delivery Fee</div><div class="os-v"><?= _rm($calc['delivery']) ?></div></div>
    <div class="os-line os-gt"><div class="os-v">Grand Total</div><div class="os-v"><?= _rm($calc['grand']) ?></div></div>
  </section>

  <!-- Points (only for completed/cancelled) -->
  <?php
    $isPointsVisible = in_array(strtolower((string)($o['status'] ?? '')), ['completed','cancelled'], true);
    $ptsAward = isset($o['points_awarded_visible']) ? (int)$o['points_awarded_visible'] : (int)($o['points_awarded'] ?? 0);
    $ptsSpent = isset($o['points_spent_visible'])   ? (int)$o['points_spent_visible']   : (int)($o['points_spent_total'] ?? ($o['points_spent'] ?? 0));
  ?>
  <?php if ($isPointsVisible): ?>
  <section class="os-card">
    <div class="os-k os-mb6">Points</div>
    <div class="os-line"><div class="os-k">Points Awarded</div><div class="os-v">+<?= number_format(max(0,$ptsAward)) ?> pts</div></div>
    <div class="os-line"><div class="os-k">Points Spent</div><div class="os-v">−<?= number_format(max(0,$ptsSpent)) ?> pts</div></div>
  </section>
  <?php endif; ?>

  <!-- Voucher / Wallet -->
  <?php if ($voucher || $walletTx): ?>
  <section class="os-card">
    <?php if ($voucher): ?>
      <div class="os-line">
        <div class="os-k"><i class="bi bi-ticket-perforated"></i> Voucher</div>
        <div class="os-v"><?= esc($voucher['code'] ?? $voucher['name'] ?? 'Voucher') ?></div>
      </div>
    <?php endif; ?>
    <?php if ($walletTx): ?>
      <div class="os-line">
        <div class="os-k"><i class="bi bi-wallet2"></i> Wallet Ref</div>
        <div class="os-v"><?= esc($walletTx['reference_no'] ?? ('TX#' . (string)($walletTx['id'] ?? ''))) ?></div>
      </div>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <!-- Timeline -->
  <section class="os-card">
    <div class="os-k os-mb6">Status Timeline</div>
    <?php if (!$logs): ?>
      <div class="os-muted">No status logs.</div>
    <?php else: ?>
      <?php foreach ($logs as $lg):
        $stl = ucfirst((string)($lg['status'] ?? ''));
        $ts  = !empty($lg['created_at']) ? date('d M Y, h:i A', strtotime($lg['created_at'])) : '';
        $note = trim((string)($lg['note'] ?? ''));
      ?>
      <div class="os-log">
        <div class="os-dot"></div>
        <div class="os-logtxt">
          <div class="os-v"><?= esc($stl) ?></div>
          <div class="os-muted"><?= esc($ts) ?></div>
          <?php if ($note): ?><div class="os-muted"><?= esc($note) ?></div><?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
</main>

<?= view('customer/partials/tabbar', ['active' => 'order']) ?>
</body>
</html>
