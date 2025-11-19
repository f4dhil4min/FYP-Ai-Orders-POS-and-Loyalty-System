<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Receipt</title>
<style>
  /* 80mm thermal style */
  *{font-family: Arial, Helvetica, sans-serif; color:#000}
  body{margin:0;padding:12px 10px;width:300px}
  h1,h2,h3,h4,h5{margin:0;padding:0}
  .center{text-align:center}
  .lh{line-height:1.25}
  .muted{color:#444;font-size:12px}
  .row{display:flex;justify-content:space-between}
  hr{border:0;border-top:1px dashed #000;margin:8px 0}
  table{width:100%; border-collapse:collapse}
  th,td{font-size:13px;padding:2px 0;vertical-align:top}
  .totals td{font-weight:bold}
  .big{font-size:20px;font-weight:700}
  .qr{margin-top:6px}
  /* order-level note box */
  .note-box{border:1px dashed #000; padding:6px 8px; border-radius:4px; font-size:13px}
  .note-title{font-weight:700; margin-bottom:3px}
  @media print{body{width:auto}}
</style>
</head>
<body onload="window.print()">
<?php
  $o = $order;

  $queuePrefix = $o['queue_prefix'] ?? 'C';
  $queueNo     = $o['queue_no']     ?? null;
  $queueLabel  = $queueNo ? ($queuePrefix . (string)$queueNo) : '-';

  $title    = $isRefund ? 'Refund' : 'Receipt';
  $subtotal = (float)($o['subtotal_rm'] ?? 0);
  $discount = (float)($o['discount_rm'] ?? 0);
  $total    = (float)($o['total_rm']    ?? 0);

  $gross         = max(0.0, round($subtotal - $discount, 2));
  $roundingDelta = round($total - $gross, 2);

  $cashPaid = (float)($o['amount_paid_rm'] ?? 0);
  $change   = (float)($o['change_rm']      ?? 0);

  $orderNo = trim((string)($o['order_no'] ?? ''));

  // Voucher info (if any)
  $voucherBenefit = '';
  switch ($o['voucher_type'] ?? null) {
    case 'amount':
      $amt = (float)($o['voucher_amount_rm'] ?? 0);
      if ($amt > 0) $voucherBenefit = 'RM ' . number_format($amt, 2) . ' off';
      break;
    case 'percent':
      $pct = (float)($o['voucher_percent_off'] ?? 0);
      if ($pct > 0) $voucherBenefit = rtrim(rtrim(number_format($pct, 2), '0'), '.') . '% off';
      break;
    case 'menu':
      $qty = (int)($o['voucher_free_qty'] ?? 0);
      if ($qty > 0) $voucherBenefit = 'Free item ×' . $qty;
      break;
  }

  // Build "free menu" lines for display (doesn't change stored totals)
  $freeLines = [];
  if (($o['voucher_type'] ?? null) === 'menu' && (int)($o['voucher_free_qty'] ?? 0) > 0) {
      $freeQty = (int)$o['voucher_free_qty'];
      $units = []; // [name, unit_price]
      foreach ($items as $it) {
          $qty   = max(1, (int)($it['qty'] ?? 1));
          $name  = $it['name_snap']
                ?? $it['menu_name']
                ?? $it['name']
                ?? ('Item #'.($it['menu_id'] ?? ''));
          $line  = (float)($it['total_rm'] ?? $it['line_total_rm'] ?? 0);
          $unit  = $qty > 0 ? $line / $qty : 0.0;
          for ($i=0; $i<$qty; $i++) $units[] = ['name'=>$name, 'unit'=>$unit];
      }
      usort($units, fn($a,$b)=> $a['unit'] <=> $b['unit']);
      $chosen = array_slice($units, 0, min($freeQty, count($units)));
      foreach ($chosen as $u) {
          $freeLines[] = ['qty'=>1, 'name'=>'FREE: '.$u['name'].' (via voucher)', 'price'=>0.00];
      }
  }
?>

<div class="center lh">
  <div class="big"><?= esc($title) ?></div>
  <div style="font-weight:700;"><?= esc($o['branch_name'] ?? 'Branch') ?></div>
  <?php if (!empty($o['address'])): ?>
    <div class="muted"><?= nl2br(esc($o['address'])) ?></div>
  <?php endif; ?>
  <?php if (!empty($o['phone'])): ?>
    <div class="muted"><?= esc($o['phone']) ?></div>
  <?php endif; ?>
</div>
<hr>

<div class="row">
  <div>
    <div>Order No: <strong><?= $orderNo ? esc('#'.$orderNo) : esc('#'.$o['id']) ?></strong></div>
    <div class="muted"><?= date('d/m/Y H:i', strtotime($o['created_at'] ?? date('Y-m-d H:i:s'))) ?></div>
    <div class="muted">Cashier: <?= esc(session('user.name') ?? 'Counter') ?></div>
  </div>
  <div class="center">
    <div>QUEUE</div>
    <div class="big"><?= esc($queueLabel) ?></div>
  </div>
</div>

<hr>

<table>
  <thead>
    <tr>
      <th style="width:8%;">Qty</th>
      <th>Item</th>
      <th style="width:24%; text-align:right">Unit (MYR)</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($items as $it): ?>
  <?php
    $qty   = max(1, (int)($it['qty'] ?? 1));
    $name  = $it['name_snap']
          ?? $it['menu_name']
          ?? $it['name']
          ?? ('Item #'.($it['menu_id'] ?? ''));

    // compute unit/line
    $unit = (float)($it['price_snap'] ?? $it['line_price_rm'] ?? $it['price'] ?? 0);
    $line = (float)($it['total_rm']    ?? $it['line_total_rm'] ?? 0);
    if ($unit <= 0 && $line > 0 && $qty > 0) $unit = round($line / $qty, 2);
    if ($line <= 0 && $unit > 0)             $line = round($unit * $qty, 2);

    $note  = $it['note'] ?? $it['line_note'] ?? null;
  ?>
  <tr>
    <td><?= $qty ?></td>
    <td><?= esc($name) ?></td>
    <td style="text-align:right"><?= number_format($unit, 2) ?></td>
  </tr>
  <?php if ($qty > 1): ?>
    <tr><td></td><td class="muted">= <?= $qty ?> × <?= number_format($unit,2) ?> → <?= number_format($line,2) ?></td><td></td></tr>
  <?php endif; ?>
  <?php if (!empty($note)): ?>
    <tr><td></td><td class="muted">- <?= esc($note) ?></td><td></td></tr>
  <?php endif; ?>
  <?php endforeach; ?>

  <?php if (!empty($freeLines)): ?>
    <?php foreach ($freeLines as $f): ?>
      <tr>
        <td><!-- (no qty for free item) --></td>
        <td><?= esc($f['name']) ?></td>
        <td style="text-align:right">0.00</td>
      </tr>
    <?php endforeach; ?>
  <?php endif; ?>
  </tbody>
</table>

<?php
  /* ===== ORDER-LEVEL NOTE (ADDED) ===== */
  $orderNote = trim((string)($o['note'] ?? ''));
  if ($orderNote !== ''):
?>
  <div class="note-box" style="margin-top:6px;">
    <div class="note-title">Note</div>
    <div><?= nl2br(esc($orderNote)) ?></div>
  </div>
<?php endif; ?>

<hr>

<table>
  <tr><td>Subtotal</td><td style="text-align:right"><?= number_format($subtotal,2) ?></td></tr>

  <?php if (($o['voucher_type'] ?? null) || $voucherBenefit): ?>
    <tr>
      <td>Voucher<?= $voucherBenefit ? ' <span class="muted">(' . esc($voucherBenefit) . ')</span>' : '' ?></td>
      <td style="text-align:right"><?= $discount > 0 ? '-' . number_format($discount, 2) : '0.00' ?></td>
    </tr>
  <?php endif; ?>

  <?php if (abs($roundingDelta) >= 0.01): ?>
    <tr><td>Rounding (0.05)</td><td style="text-align:right"><?= ($roundingDelta>=0?'+':'').number_format($roundingDelta,2) ?></td></tr>
  <?php endif; ?>

  <tr class="totals"><td>Total (MYR)</td><td style="text-align:right"><?= number_format($total,2) ?></td></tr>

  <?php if ($isRefund): ?>
    <tr><td>Cash</td><td style="text-align:right">0.00</td></tr>
    <tr><td>Refund</td><td style="text-align:right">-<?= number_format($total,2) ?></td></tr>
  <?php else: ?>
    <tr><td><?= strtoupper($o['payment_method'] ?? 'CASH') ?></td><td style="text-align:right"><?= number_format($cashPaid,2) ?></td></tr>
    <tr><td>Change</td><td style="text-align:right"><?= number_format($change,2) ?></td></tr>
  <?php endif; ?>
</table>

<hr>

<div class="center muted">
  <div>Thank you for visiting us.</div>
  <div>We hope to see you again soon!</div>
  <div class="muted" style="margin-top:6px;font-size:11px">This is an official receipt.</div>
</div>

<script>
(function () {
  const backUrl = '<?= site_url('counter/orders') ?>';
  const go = () => { window.location.replace(backUrl); };
  window.addEventListener('afterprint', () => setTimeout(go, 300));
  if (window.matchMedia) {
    const mql = window.matchMedia('print');
    if (mql.addEventListener) mql.addEventListener('change', e => { if (!e.matches) setTimeout(go, 300); });
    else if (mql.addListener)  mql.addListener(e => { if (!e.matches) setTimeout(go, 300); });
  }
  setTimeout(go, 15000);
})();
</script>
</body>
</html>
