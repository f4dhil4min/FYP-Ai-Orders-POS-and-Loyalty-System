<?php
declare(strict_types=1);
helper(['url','html']);

/** $topup array is expected (from controller) */
$t       = is_array($topup ?? null) ? $topup : [];
$status  = strtolower((string)($t['status'] ?? 'pending'));
$ok      = in_array($status, ['success','paid','completed'], true);
$pending = in_array($status, ['pending','processing'], true);

$amt     = number_format((float)($t['amount'] ?? 0), 2);
$code    = $t['bill_code'] ?? $t['gateway_ref'] ?? null;
$id      = (int)($t['id'] ?? 0);

$createdAt = !empty($t['created_at']) ? date('d M Y, h:i A', strtotime((string)$t['created_at'])) : null;
$paidAt    = !empty($t['paid_at'])    ? date('d M Y, h:i A', strtotime((string)$t['paid_at']))    : null;
$gateway   = (string)($t['gateway'] ?? 'ToyyibPay');

/** Payment URL: prefer DB field; fallback build from bill_code (dev/live) */
$payUrl = '';
if (!empty($t['payment_url'])) {
  $payUrl = (string)$t['payment_url'];
} elseif (!empty($t['bill_code'])) {
  $host = env('ToyyibPay.dev', true) ? 'https://dev.toyyibpay.com/' : 'https://toyyibpay.com/';
  $payUrl = $host . $t['bill_code'];
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Top Up Result</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link rel="stylesheet" href="<?= base_url('assets/css/customer/customer-theme.css') ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
  .res-card{ background:#fff; border:1px solid var(--line); border-radius:18px; box-shadow:var(--shadow); padding:16px; margin:16px 0; text-align:center; }
  .res-card.ok{    border-color:#b7e2c9; background:#e9f7ef; }
  .res-card.err{   border-color:#ffc9c9; background:#fff2f2; }
  .res-card.pending{ border-color:#ffe1a6; background:#fff9e8; }
  .res-ic{ font-size:54px; line-height:1; margin-bottom:8px; }
  .res-ic.ok{ color:#0a7f2e; }
  .res-ic.err{ color:#b00020; }
  .res-ic.pending{ color:#8a5a00; }
  .res-h{ font-weight:800; font-size:clamp(20px,5.4vw,26px); margin:6px 0 6px; }
  .res-p{ margin:4px 0; }
  .res-meta{ display:grid; gap:8px; margin-top:10px; }
  .meta-row{ display:flex; align-items:center; justify-content:center; gap:8px; flex-wrap:wrap; }
  .actions{ display:flex; gap:10px; justify-content:center; flex-wrap:wrap; margin-top:14px; }
  .btn-ghost{ border:1px solid var(--line); background:#fff; border-radius:12px; padding:10px 14px; font-weight:700; cursor:pointer; }
  .btn-red{ background:var(--brand); color:#fff; border:1px solid transparent; border-radius:12px; padding:10px 14px; font-weight:700; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:8px; }
  .btn{ text-decoration:none; display:inline-flex; align-items:center; gap:8px; }
  code.ref{ background:#fff; border:1px dashed var(--line); border-radius:10px; padding:4px 8px; font-weight:800; }
  .note{ color:#8a5a00; font-weight:700; margin-top:8px; display:flex; align-items:center; gap:8px; justify-content:center; }
</style>
</head>
<body>

<header class="c-hero">
  <div class="c-hero__inner">
    <a class="c-back" href="<?= site_url('app/wallet') ?>" aria-label="Back to wallet">
      <i class="bi bi-chevron-left" aria-hidden="true"></i>
    </a>
    <div class="c-hero__title">
      <div class="c-hero__kicker">Wallet</div>
      <h1 class="c-hero__h1">Top Up Result</h1>
    </div>
    <span class="c-right" aria-hidden="true"></span>
  </div>
</header>

<main class="page" style="padding-bottom:calc(var(--tabbar-height) + 18px)">
  <section class="res-card <?= $ok ? 'ok' : ($pending ? 'pending' : 'err') ?>">
    <div class="res-ic <?= $ok ? 'ok' : ($pending ? 'pending' : 'err') ?>">
      <?php if ($ok): ?>
        <i class="bi bi-check2-circle" aria-hidden="true"></i>
      <?php elseif ($pending): ?>
        <i class="bi bi-hourglass-split" aria-hidden="true"></i>
      <?php else: ?>
        <i class="bi bi-x-circle" aria-hidden="true"></i>
      <?php endif; ?>
    </div>

    <div class="res-h">
      <?= $ok ? 'Top-Up Successful' : ($pending ? 'Payment Pending' : 'Top-Up Failed') ?>
    </div>

    <p class="res-p">Amount: <b>RM <?= $amt ?></b></p>
    <?php if ($code): ?>
      <p class="res-p">
        Ref: <code class="ref" id="refCode"><?= esc($code) ?></code>
        <button class="btn-ghost" id="copyBtn" type="button" aria-label="Copy reference"><i class="bi bi-clipboard"></i> Copy</button>
      </p>
    <?php endif; ?>

    <div class="res-meta">
      <div class="meta-row"><i class="bi bi-bank"></i> <b><?= esc($gateway) ?></b></div>
      <?php if ($createdAt): ?><div class="meta-row"><i class="bi bi-calendar-event"></i> Created: <?= esc($createdAt) ?></div><?php endif; ?>
      <?php if ($paidAt):    ?><div class="meta-row"><i class="bi bi-check2-square"></i> Paid: <?= esc($paidAt) ?></div><?php endif; ?>
    </div>

    <?php if ($pending): ?>
      <div class="note"><i class="bi bi-info-circle"></i> If you’ve completed payment, this page will update shortly.</div>
    <?php endif; ?>

    <div class="actions">
      <?php if ($pending && $payUrl): ?>
        <a class="btn-ghost" href="<?= esc($payUrl) ?>" target="_blank" rel="noopener">Open payment page</a>
      <?php endif; ?>
      <?php if ($pending && $id): ?>
        <button class="btn-ghost" id="checkStatus" type="button"><i class="bi bi-arrow-clockwise"></i> Check status</button>
      <?php endif; ?>
      <a class="btn" href="<?= site_url('app/topup') ?>">Top up again</a>
      <a class="btn btn-red" href="<?= site_url('app/wallet') ?>"><i class="bi bi-wallet2" aria-hidden="true"></i> My wallet</a>
      <a class="btn" href="<?= site_url('app/menu') ?>">Continue shopping</a>
    </div>
  </section>
</main>

<?= view('customer/partials/tabbar', ['active' => 'profile']) ?>

<?php if ($pending && $id): ?>
<script>
(function(){
  const btn  = document.getElementById('checkStatus');
  let ticking = false, tries = 0, maxTries = 12;

  async function check(){
    if (ticking) return;
    ticking = true;
    try{
      const res = await fetch('<?= site_url('app/topup/status?id='.$id) ?>', {
        headers: {'X-Requested-With':'XMLHttpRequest'},
        credentials: 'same-origin',
      });
      const j = await res.json().catch(()=> ({}));
      const s = (j?.status || '').toLowerCase();
      if (['success','paid','completed','failed','void','cancelled'].includes(s)) {
        location.reload();
        return;
      }
    }catch(e){ }
    finally{ ticking = false; }
  }

  btn?.addEventListener('click', check);
  const iv = setInterval(()=>{ if (++tries > maxTries) { clearInterval(iv); return; } check(); }, 5000);
})();
</script>
<?php endif; ?>

<script>
// Copy ref
(() => {
  const btn = document.getElementById('copyBtn');
  const el  = document.getElementById('refCode');
  btn?.addEventListener('click', async () => {
    const text = el?.textContent?.trim() || '';
    if (!text) return;
    try{
      await navigator.clipboard.writeText(text);
      btn.innerHTML = '<i class="bi bi-clipboard-check"></i> Copied';
      setTimeout(()=> btn.innerHTML = '<i class="bi bi-clipboard"></i> Copy', 1200);
    }catch(e){
      const ta = document.createElement('textarea'); ta.value = text; document.body.appendChild(ta);
      ta.select(); document.execCommand('copy'); ta.remove();
    }
  });
})();
</script>
</body>
</html>
