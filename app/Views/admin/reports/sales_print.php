<?php
declare(strict_types=1);

$from     = $from     ?? date('Y-m-d');
$to       = $to       ?? date('Y-m-d');
$k        = $kpis     ?? ['cnt'=>0,'sum_total'=>0,'avg_total'=>0];
$byDay    = is_array($byDay    ?? null) ? $byDay    : [];
$byMethod = is_array($byMethod ?? null) ? $byMethod : [];
$byBranch = is_array($byBranch ?? null) ? $byBranch : [];
$orders   = is_array($orders   ?? null) ? $orders   : [];
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Sales Report — All Branches (<?= esc($from) ?> to <?= esc($to) ?>)</title>
  <style>
    body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Cantarell,"Helvetica Neue",Arial,sans-serif;font-size:12px;color:#111;margin:24px}
    h1{font-size:20px;margin:0 0 2px}
    h2{font-size:14px;margin:18px 0 8px}
    table{width:100%;border-collapse:collapse}
    th,td{border:1px solid #ddd;padding:6px 8px;vertical-align:middle}
    thead th{background:#f4f6f9;text-transform:uppercase;font-size:11px;letter-spacing:.02em}
    .muted{color:#555}
    .right{text-align:right}
    .nowrap{white-space:nowrap}
    @media print{
      @page{margin:10mm}
      a[href]:after{content:""}
      .noprint{display:none!important}
    }
  </style>
</head>
<body>
  <div class="noprint" style="text-align:right;margin-bottom:8px">
    <button onclick="window.print()">Print</button>
  </div>

  <h1>Sales Report — All Branches</h1>
  <div class="muted">Period: <?= esc($from) ?> – <?= esc($to) ?></div>

  <h2>Summary</h2>
  <table>
    <tbody>
      <tr><td>Gross Sales</td><td class="right">RM <?= number_format((float)$k['sum_total'], 2) ?></td></tr>
      <tr><td>Paid Orders</td><td class="right"><?= (int)$k['cnt'] ?></td></tr>
      <tr><td>Average Ticket</td><td class="right">RM <?= number_format((float)$k['avg_total'], 2) ?></td></tr>
    </tbody>
  </table>

  <h2>By Day</h2>
  <table>
    <thead><tr><th>Date</th><th class="right">Orders</th><th class="right">Sales (RM)</th></tr></thead>
    <tbody>
      <?php if (!$byDay): ?><tr><td colspan="3" class="muted">No data</td></tr><?php endif; ?>
      <?php foreach ($byDay as $row): ?>
        <tr>
          <td class="nowrap"><?= esc($row['d']) ?></td>
          <td class="right"><?= (int)$row['c'] ?></td>
          <td class="right"><?= number_format((float)$row['s'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <h2>By Payment Method</h2>
  <table>
    <thead><tr><th>Method</th><th class="right">Orders</th><th class="right">Sales (RM)</th></tr></thead>
    <tbody>
      <?php if (!$byMethod): ?><tr><td colspan="3" class="muted">No data</td></tr><?php endif; ?>
      <?php foreach ($byMethod as $row): ?>
        <tr>
          <td><?= esc(ucfirst($row['payment_method'] ?? '—')) ?></td>
          <td class="right"><?= (int)$row['c'] ?></td>
          <td class="right"><?= number_format((float)$row['s'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <h2>By Branch</h2>
  <table>
    <thead><tr><th>Branch</th><th class="right">Orders</th><th class="right">Sales (RM)</th></tr></thead>
    <tbody>
      <?php if (!$byBranch): ?><tr><td colspan="3" class="muted">No data</td></tr><?php endif; ?>
      <?php foreach ($byBranch as $b): ?>
        <tr>
          <td><?= esc($b['branch_name'] ?? '—') ?></td>
          <td class="right"><?= (int)($b['c'] ?? 0) ?></td>
          <td class="right"><?= number_format((float)($b['s'] ?? 0), 2) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <h2>Orders (Paid & Completed)</h2>
  <table>
    <thead>
      <tr>
        <th>Order</th>
        <th>Branch</th>
        <th>Customer</th>
        <th>Method</th>
        <th class="right">Total (RM)</th>
        <th class="nowrap">Paid At</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$orders): ?><tr><td colspan="6" class="muted">No orders in this range</td></tr><?php endif; ?>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td class="nowrap"><?= esc($o['order_no'] ?: ('#'.$o['id'])) ?></td>
          <td><?= esc($o['branch_name'] ?? '—') ?></td>
          <td><?= esc($o['customer_name'] ?? '—') ?></td>
          <td><?= esc(ucfirst($o['payment_method'] ?? '—')) ?></td>
          <td class="right"><?= number_format((float)$o['total_rm'], 2) ?></td>
          <td class="nowrap"><?= esc(substr((string)$o['paid_at'], 0, 19)) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</body>
</html>
