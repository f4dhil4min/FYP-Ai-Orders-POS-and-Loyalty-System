<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Kitchen Ticket</title>
<style>
  *{font-family: Arial, Helvetica, sans-serif; color:#000}
  body{margin:0;padding:12px 10px;width:300px}
  h1,h2,h3,h4,h5{margin:0;padding:0}
  .center{text-align:center}
  .lh{line-height:1.25}
  .muted{color:#444;font-size:12px}
  .row{display:flex;justify-content:space-between;align-items:flex-start;gap:8px}
  hr{border:0;border-top:1px dashed #000;margin:8px 0}
  table{width:100%; border-collapse:collapse}
  th,td{font-size:13px;padding:2px 0;vertical-align:top}
  .big{font-size:26px;font-weight:700}
  .optline{font-size:12px}
  .topping{font-size:12px}
  .box{border:1px dashed #000; padding:6px 8px; border-radius:4px}
  .box .title{font-weight:700; margin-bottom:3px}
  @media print{body{width:auto}}
</style>
</head>
<body onload="window.print()">
<?php
  $o = $order;

  $queuePrefix = $o['queue_prefix'] ?? 'C';
  $queueNo     = $o['queue_no']     ?? null;
  $queueLabel  = $queueNo ? ($queuePrefix . (string)$queueNo) : '-';
  $orderNo     = trim((string)($o['order_no'] ?? ''));

  $pickupName  = trim((string)($o['pickup_name']  ?? ''));
  $pickupPhone = trim((string)($o['pickup_phone'] ?? ''));

  // helper: uppercase safely
  $UP = function($s){ $s = trim((string)$s); return $s === '' ? '' : strtoupper($s); };

  // helper: parse toppings from JSON array or CSV
  $parseToppings = function($raw){
      if (is_array($raw)) return $raw;
      if (is_string($raw) && $raw !== '') {
          $json = json_decode($raw, true);
          if (json_last_error() === JSON_ERROR_NONE && is_array($json)) return $json;
          $parts = array_filter(array_map('trim', preg_split('/\s*,\s*/', $raw)));
          return array_map(fn($x)=>['name'=>$x,'qty'=>1], $parts);
      }
      return [];
  };

  // --- FREE rows (use BASE menu name; prefer item_name)
  $freeLines = [];
  if (($o['voucher_type'] ?? null) === 'menu' && (int)($o['voucher_free_qty'] ?? 0) > 0) {
      $freeQty = (int)$o['voucher_free_qty'];
      $units = []; // [name, unit_price]
      foreach ($items as $it) {
          $qty  = max(1, (int)($it['qty'] ?? 1));
          $base = $it['item_name']
               ?? $it['menu_name']
               ?? $it['name_snap']
               ?? $it['name']
               ?? ('Item #'.($it['menu_id'] ?? ''));
          $line = (float)($it['total_rm'] ?? $it['line_total_rm'] ?? 0);
          $unit = $qty > 0 ? $line / $qty : 0.0;
          for ($i=0; $i<$qty; $i++) $units[] = ['name'=>$base, 'unit'=>$unit];
      }
      usort($units, fn($a,$b)=> $a['unit'] <=> $b['unit']);
      $chosen = array_slice($units, 0, min($freeQty, count($units)));
      foreach ($chosen as $u) $freeLines[] = ['name'=>'FREE: '.$u['name'].' (via voucher)'];
  }
?>

<div class="center lh">
  <div class="big">KITCHEN TICKET</div>
  <div style="font-weight:700;"><?= esc($o['branch_name'] ?? 'Branch') ?></div>
  <?php if (!empty($o['address'])): ?><div class="muted"><?= nl2br(esc($o['address'])) ?></div><?php endif; ?>
  <?php if (!empty($o['phone'])): ?><div class="muted"><?= esc($o['phone']) ?></div><?php endif; ?>
</div>
<hr>

<div class="row">
  <div>
    <div>Order No: <strong><?= $orderNo ? esc('#'.$orderNo) : esc('#'.$o['id']) ?></strong></div>
    <div class="muted"><?= date('d/m/Y H:i', strtotime($o['created_at'] ?? date('Y-m-d H:i:s'))) ?></div>
    <div class="muted">Cashier: <?= esc(session('user.name') ?? 'Counter') ?></div>
    <?php if ($pickupName || $pickupPhone): ?>
      <div class="muted">Pickup: <?= esc(trim($pickupName.' '.$pickupPhone)) ?></div>
    <?php endif; ?>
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
      <th style="width:10%;">Qty</th>
      <th>Item / Options</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($items as $it): ?>
  <?php
    $qty  = max(1, (int)($it['qty'] ?? 1));
    $name = $it['item_name']
         ?? $it['menu_name']
         ?? $it['name_snap']
         ?? $it['name']
         ?? ('Item #'.($it['menu_id'] ?? ''));

    $size   = $UP($it['size_label']  ?? '');
    $sugar  = $UP($it['sugar_label'] ?? '');
    // toppings may be JSON (array of ['name','qty']) or CSV string
    $topsArr = $parseToppings($it['toppings'] ?? $it['toppings_json'] ?? '');
    $note  = trim((string)($it['note'] ?? $it['line_note'] ?? ''));
  ?>
  <tr>
    <td><?= $qty ?></td>
    <td>
      <strong><?= esc($name) ?></strong>
      <?php if ($size || $sugar): ?>
        <div class="optline">
          <?php $bits=[]; if($size) $bits[]='SIZE: '.esc($size); if($sugar) $bits[]='SUGAR: '.esc($sugar); ?>
          <?= implode(' | ', $bits) ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($topsArr)): ?>
        <?php foreach ($topsArr as $t): 
          $tName = $UP(is_array($t) ? ($t['name'] ?? '') : (string)$t);
          $tQty  = (int)($t['qty'] ?? 1);
        ?>
          <div class="topping">+ <?= esc($tName ?: 'TOPPING') ?><?= $tQty>1 ? ' ×'.$tQty : '' ?></div>
        <?php endforeach; ?>
      <?php endif; ?>

      <?php if ($note !== ''): ?>
        <div class="optline">NOTE: <?= esc($note) ?></div>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>

  <?php if (!empty($freeLines)): ?>
    <?php foreach ($freeLines as $f): ?>
      <tr>
        <td><!-- no qty --></td>
        <td><?= esc($f['name']) ?></td>
      </tr>
    <?php endforeach; ?>
  <?php endif; ?>
  </tbody>
</table>

<?php if (!empty($o['note'])): ?>
  <hr>
  <div class="box">
    <div class="title">ORDER NOTE</div>
    <div><?= nl2br(esc($o['note'])) ?></div>
  </div>
<?php endif; ?>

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
