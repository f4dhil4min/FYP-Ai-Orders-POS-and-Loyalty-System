<?php
declare(strict_types=1);
helper(['url','html']);

$balance = (float)($balance ?? 0.00);
$tx      = is_array($tx ?? null) ? $tx : [];
$topups  = is_array($topups ?? null) ? $topups : [];

/** Helpers */
function chipClass(string $s): string {
  $s = strtolower(trim($s));
  return match ($s) {
    'completed','success','paid' => 'chip-done',
    'pending','processing'       => 'chip-pending',
    'failed','cancelled'         => 'chip-fail',
    default                      => 'chip-neutral',
  };
}
function iconForTx(?string $type): string {
  return match (strtolower((string)$type)) {
    'spend','payment' => 'bi-receipt-cutoff',
    'topup','credit'  => 'bi-wallet2',
    'refund'          => 'bi-arrow-counterclockwise',
    'adjust'          => 'bi-magic',
    default           => 'bi-cash-coin',
  };
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Wallet</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<!-- Shared customer theme -->
<link rel="stylesheet" href="<?= base_url('assets/css/customer/customer-theme.css') ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
  .w-card{ background:#fff; border:1px solid var(--line); border-radius:18px; box-shadow:var(--shadow); padding:14px; margin:12px 0; }
  .bal .k{ color:var(--muted); font-weight:700; }
  .bal .v{ font-weight:800; font-size:clamp(22px,5.6vw,36px); line-height:1; margin:6px 0 12px; }
  .bal .btn{ align-self:flex-start; }

  .empty{ color:var(--muted); display:flex; align-items:center; gap:8px; }
  .empty.small{ font-size:var(--fs-12); }

  .txlist, .tulist{ list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:10px; }
  .tx, .tu{ display:flex; align-items:center; justify-content:space-between; gap:12px; border:1px solid var(--line); border-radius:14px; padding:10px 12px; background:#fff; }
  .tx .left, .tu .left{ display:flex; align-items:center; gap:10px; min-width:0; }
  .tx .ic, .tu .ic{ width:40px; height:40px; border-radius:12px; background:#f6f6f6; display:grid; place-items:center; font-size:18px; color:#444; }
  .tx .meta, .tu .meta{ min-width:0; }
  .t{ font-weight:800; }
  .s{ color:var(--muted); font-size:var(--fs-12); white-space:nowrap; }
  .right{ font-weight:800; }
  .right.pos{ color:#0a7f2e; }
  .right.neg{ color:#b00020; }

  .chip{ display:inline-block; padding:6px 10px; border-radius:999px; font-size:var(--fs-12); font-weight:800; border:1px solid var(--line); background:#fff; }
  .chip-done{ background:#e9f7ef; border-color:#b7e2c9; color:#0a7f2e; }
  .chip-pending{ background:#fff6e5; border-color:#ffe1a6; color:#8a5a00; }
  .chip-fail{ background:#fff2f2; border-color:#ffc9c9; color:#b00020; }
  .chip-neutral{ background:#f6f6f6; color:#444; }

  .lnk{ font-weight:800; text-decoration:none; margin-left:8px; }
</style>
</head>
<body>

<header class="c-hero">
  <div class="c-hero__inner">
    <button type="button" class="c-back" onclick="history.back()" aria-label="Back">
      <i class="bi bi-chevron-left"></i>
    </button>
    <div class="c-hero__title">
      <div class="c-hero__kicker">Payments</div>
      <h1 class="c-hero__h1">Wallet</h1>
    </div>
    <a class="c-right" href="<?= site_url('app/topup') ?>" aria-label="Top up">
      <i class="bi bi-plus-circle"></i>
    </a>
  </div>
</header>

<main class="page" style="padding-bottom:calc(var(--tabbar-height) + 18px)">
  <?php if (session()->getFlashdata('error')): ?>
    <div class="flash err"><?= esc(session()->getFlashdata('error')) ?></div>
  <?php elseif (session()->getFlashdata('success')): ?>
    <div class="flash ok"><?= esc(session()->getFlashdata('success')) ?></div>
  <?php endif; ?>

  <!-- Balance -->
  <section class="w-card bal" aria-label="Current balance">
    <div class="k">Current Balance</div>
    <div class="v">RM <?= number_format($balance, 2) ?></div>
    <a class="btn btn-red" href="<?= site_url('app/topup') ?>"><i class="bi bi-wallet2" aria-hidden="true"></i> Top up</a>
  </section>

  <!-- Recent Transactions -->
  <section class="w-card" aria-label="Recent transactions">
    <h2 class="sec-title" style="margin:0 0 10px;">Recent Transactions</h2>
    <?php if (count($tx) === 0): ?>
      <div class="empty"><i class="bi bi-clock" aria-hidden="true"></i> No transactions yet.</div>
    <?php else: ?>
      <ul class="txlist">
        <?php foreach ($tx as $row): ?>
          <?php
            $type = (string)($row['type'] ?? '');
            $sign = $type === 'spend' ? '-' : '+';
            $amt  = number_format((float)($row['amount'] ?? 0), 2);
            $when = !empty($row['created_at']) ? date('d M Y, h:i A', strtotime((string)$row['created_at'])) : '';
            $label= ucfirst($type ?: 'Transaction');
            $icon = iconForTx($type);
          ?>
          <li class="tx" aria-label="<?= esc($label) ?>">
            <div class="left">
              <div class="ic"><i class="bi <?= esc($icon) ?>" aria-hidden="true"></i></div>
              <div class="meta">
                <div class="t"><?= esc($label) ?></div>
                <?php if ($when): ?><div class="s"><?= esc($when) ?></div><?php endif; ?>
              </div>
            </div>
            <div class="right <?= $sign === '+' ? 'pos' : 'neg' ?>">
              <?= $sign ?> RM <?= $amt ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <!-- Top-Ups -->
  <section class="w-card" aria-label="Top-ups">
    <h2 class="sec-title" style="margin:0 0 10px;">Top-Ups</h2>
    <?php if (count($topups) === 0): ?>
      <div class="empty small"><i class="bi bi-chat-left" aria-hidden="true"></i> No top-ups yet.</div>
    <?php else: ?>
      <ul class="tulist">
        <?php foreach ($topups as $t): ?>
          <?php
            $amount = number_format((float)($t['amount'] ?? 0), 2);
            $when   = !empty($t['created_at']) ? date('d M Y, h:i A', strtotime((string)$t['created_at'])) : '';
            $status = (string)($t['status'] ?? 'pending');
            $chip   = chipClass($status);
            $id     = (int)($t['id'] ?? 0);
          ?>
          <li class="tu">
            <div class="left">
              <div class="ic"><i class="bi bi-arrow-up-right-circle" aria-hidden="true"></i></div>
              <div class="meta">
                <div class="t">RM <?= $amount ?></div>
                <?php if ($when): ?><div class="s"><?= esc($when) ?></div><?php endif; ?>
              </div>
            </div>
            <div class="right" style="display:flex; align-items:center;">
              <span class="chip <?= esc($chip) ?>"><?= ucfirst($status) ?></span>
              <?php if ($id): ?>
                <a class="lnk" href="<?= site_url('app/topup/result?id='.$id) ?>">Details</a>
              <?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</main>

<!-- Bottom Tabs -->
<?= view('customer/partials/tabbar', ['active' => 'profile']) ?>
</body>
</html>
