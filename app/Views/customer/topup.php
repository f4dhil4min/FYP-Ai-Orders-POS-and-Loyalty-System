<?php
declare(strict_types=1);
helper(['url','form']);

$balance = (float)($balance ?? 0.00);
$min     = (float)($min ?? 5);
$max     = (float)($max ?? 500);
$quick   = is_array($quick ?? null) ? $quick : [10,20,30,50,100,150]; // safe defaults
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Top Up Wallet</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<!-- Shared customer theme -->
<link rel="stylesheet" href="<?= base_url('assets/css/customer/customer-theme.css') ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
  .w-card{ background:#fff; border:1px solid var(--line); border-radius:18px; box-shadow:var(--shadow); padding:14px; margin:12px 0; }
  .bal .k{ color:var(--muted); font-weight:700; }
  .bal .v{ font-weight:800; font-size:clamp(22px,5.6vw,36px); line-height:1; margin-top:6px; }

  .quick{ display:flex; flex-wrap:wrap; gap:8px; margin:8px 0 2px; }
  .q{ appearance:none; border:1px solid var(--line); background:#f6f6f6; color:#333;
      border-radius:999px; padding:8px 12px; font-weight:800; cursor:pointer; }
  .q.is-active{ background:var(--brand); color:#fff; border-color:transparent; box-shadow:0 10px 22px rgba(232,75,95,0.25); }

  .fi{ display:flex; flex-direction:column; gap:6px; margin-top:10px; }
  .amt{ display:flex; align-items:center; gap:8px; border:1px solid var(--line); border-radius:12px; padding:10px 12px; background:#fff; }
  .amt span{ font-weight:800; color:#333; }
  .amt input{ border:0; outline:none; width:100%; font:inherit; }
  .hint{ color:var(--muted); }

  .summary{ display:flex; align-items:center; justify-content:space-between; gap:8px; padding:10px 12px; border:1px dashed var(--line); border-radius:12px; margin-top:12px; font-weight:700; }
  .summary .after{ font-weight:800; }
  .actions{ display:flex; justify-content:flex-end; margin-top:12px; }

  .flash.err{ background:#fff2f2; border:1px solid #ffc9c9; color:#b00020; padding:10px 12px; border-radius:12px; }
</style>
</head>
<body>

<header class="c-hero">
  <div class="c-hero__inner">
    <button type="button" class="c-back" onclick="history.back()" aria-label="Back">
      <i class="bi bi-chevron-left"></i>
    </button>
    <div class="c-hero__title">
      <div class="c-hero__kicker">Wallet</div>
      <h1 class="c-hero__h1">Top Up</h1>
    </div>
    <span class="c-right" aria-hidden="true"></span>
  </div>
</header>

<main class="page" style="padding-bottom:calc(var(--tabbar-height) + 18px)">
  <?php if (session()->getFlashdata('error')): ?>
    <div class="flash err"><?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <section class="w-card bal" aria-label="Current balance">
    <div class="k">Current Balance</div>
    <div class="v">RM <?= number_format($balance, 2) ?></div>
  </section>

  <section class="w-card" aria-label="Top up form">
    <h2 class="sec-title" style="margin:0 0 10px;">Choose amount</h2>

    <!-- Post here: your controller should create ToyyibPay bill and redirect -->
    <form action="<?= site_url('app/topup/create') ?>" method="post" class="tu-form" id="topupForm" novalidate>
      <?= csrf_field() ?>

      <?php if (!empty($quick)): ?>
      <div class="quick" role="group" aria-label="Quick amounts">
        <?php foreach ($quick as $q): if ($q < $min || $q > $max) continue; ?>
          <button class="q" type="button" data-v="<?= (float)$q ?>">RM <?= (int)$q ?></button>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <label class="fi">
        <span class="k" style="font-weight:700;">Custom amount</span>
        <div class="amt">
          <span>RM</span>
          <input
            type="number"
            name="amount"
            id="amount"
            inputmode="decimal"
            step="0.01"
            min="<?= $min ?>"
            max="<?= $max ?>"
            placeholder="<?= number_format($min,2) ?>"
            required
            aria-describedby="amtHint amtAfter">
        </div>
        <small id="amtHint" class="hint">Min RM <?= number_format($min,2) ?> • Max RM <?= number_format($max,2) ?></small>
      </label>

      <div class="summary" aria-live="polite" id="amtAfter">
        <span>Balance after top-up</span>
        <span class="after" id="afterText">RM <?= number_format($balance, 2) ?></span>
      </div>

      <input type="hidden" name="gateway" value="toyyibpay">

      <div class="actions">
        <button type="submit" class="btn btn-red" id="submitBtn">
          <i class="bi bi-credit-card" aria-hidden="true"></i> Proceed to Pay
        </button>
      </div>
    </form>
  </section>
</main>

<!-- Bottom Tabs -->
<?= view('customer/partials/tabbar', ['active' => 'profile']) ?>

<script>
(() => {
  const MIN   = <?= json_encode($min) ?>;
  const MAX   = <?= json_encode($max) ?>;
  const CUR   = <?= json_encode((float)$balance) ?>;

  const amtInput  = document.getElementById('amount');
  const afterText = document.getElementById('afterText');
  const form      = document.getElementById('topupForm');
  const submitBtn = document.getElementById('submitBtn');

  // Quick buttons
  document.querySelectorAll('.q').forEach(btn=>{
    btn.addEventListener('click', () => {
      document.querySelectorAll('.q').forEach(b=>b.classList.remove('is-active'));
      btn.classList.add('is-active');
      const v = Number(btn.dataset.v || 0);
      setAmount(v);
      amtInput.focus();
    });
  });

  function clamp(v){
    if (Number.isNaN(v)) return 0;
    if (v < MIN) return MIN;
    if (v > MAX) return MAX;
    return v;
  }

  function setAmount(v){
    const c = clamp(v);
    amtInput.value = c ? c.toFixed(2) : '';
    updateAfter();
  }

  function updateAfter(){
    const v = Number(amtInput.value || 0);
    const next = (CUR + (Number.isFinite(v) ? v : 0)).toFixed(2);
    afterText.textContent = 'RM ' + next;
  }

  amtInput.addEventListener('input', updateAfter);
  amtInput.addEventListener('blur', () => {
    const v = Number(amtInput.value);
    if (!Number.isFinite(v)) { amtInput.value=''; updateAfter(); return; }
    setAmount(v);
  });

  form.addEventListener('submit', (e) => {
    const v = Number(amtInput.value);
    if (!Number.isFinite(v) || v < MIN || v > MAX) {
      e.preventDefault();
      alert(`Please enter between RM ${MIN.toFixed(2)} and RM ${MAX.toFixed(2)}.`);
      amtInput.focus();
      return;
    }
    // prevent double-submit
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="bi bi-hourglass-split" aria-hidden="true"></i> Processing…';
  });

  // Optional: preselect a quick amount
  const firstQuick = document.querySelector('.q');
  if (firstQuick && !amtInput.value) setAmount(Number(firstQuick.dataset.v || MIN));
})();
</script>
</body>
</html>
