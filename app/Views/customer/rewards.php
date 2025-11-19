<?php
declare(strict_types=1);
helper(['url','text','html']);

/** Safe defaults */
$totalPoints  = (int)($totalPoints  ?? 0);
$earnedPoints = (int)($earnedPoints ?? 0);
$spentPoints  = (int)($spentPoints  ?? 0);
$memberCode   = (string)($memberCode ?? '-');
$qrUrl        = (string)($qrUrl ?? '');
$errorMessage = (string)($errorMessage ?? '');
$activities   = is_array($activities ?? null) ? $activities : [];
$vouchers     = is_array($vouchers ?? null) ? $vouchers : [];

function fmtVoucherBenefit(array $v): string {
  $t = $v['type'] ?? '';
  if ($t === 'amount'  && !empty($v['amount_rm']))   return 'Save RM' . number_format((float)$v['amount_rm'], 2);
  if ($t === 'percent' && !empty($v['percent_off'])) return rtrim(rtrim(number_format((float)$v['percent_off'], 2), '0'), '.') . '% off';
  if ($t === 'menu') return 'Free menu item';
  return 'Voucher';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Rewards</title>

  <link rel="stylesheet" href="<?= base_url('assets/css/customer/customer-theme.css') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

<?php if (session('impersonator_id')): ?>
  <a href="<?= site_url(route_to('impersonation.return')) ?>" class="impersonation-banner" title="Return to Admin">
    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> Return to Admin
  </a>
<?php endif; ?>

<header class="c-hero">
  <div class="c-hero__inner">
    <button type="button" class="c-back" onclick="history.back()" aria-label="Back">
      <i class="bi bi-chevron-left" aria-hidden="true"></i>
    </button>
    <div class="c-hero__title">
      <div class="c-hero__kicker">Membership</div>
      <h1 class="c-hero__h1">Rewards</h1>
    </div>
    <a class="c-right" href="<?= site_url('app/cart') ?>" aria-label="Cart">
      <i class="bi bi-bag" aria-hidden="true"></i>
    </a>
  </div>
</header>

<main class="page" style="padding-bottom:calc(var(--tabbar-height) + 18px)">

  <?php if (!empty($errorMessage)): ?>
    <div class="pf-card rw-alert">
      <i class="bi bi-exclamation-octagon-fill" aria-hidden="true"></i>
      <span class="rw-alert-txt"><?= esc($errorMessage) ?></span>
    </div>
  <?php endif; ?>

  <!-- Total Points -->
  <section class="pf-card rw-points">
    <div class="rw-points-val"><?= number_format($totalPoints) ?></div>
    <div class="rw-points-cap">Total Points</div>
    <div class="rw-points-sum">
      <span class="plus">+<?= number_format($earnedPoints) ?></span>
      <span class="dot">•</span>
      <span class="minus">−<?= number_format($spentPoints) ?></span>
    </div>
  </section>

  <!-- Membership QR -->
  <section class="pf-card rw-qr">
    <div class="rw-sec-head">
      <div class="rw-sec-title"><i class="bi bi-qr-code" aria-hidden="true"></i> <span>Membership QR</span></div>
      <?php if (!empty($qrUrl)): ?>
        <button type="button" class="btn" id="refreshQr"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Refresh</button>
      <?php endif; ?>
    </div>

    <div class="rw-qr-box">
      <?php if (!empty($qrUrl)): ?>
        <img id="qrImg" src="<?= esc($qrUrl) ?>" alt="Membership QR"
             onerror="this.closest('.rw-qr-box').classList.add('rw-qr-error'); this.remove();">
      <?php else: ?>
        <div class="rw-qr-empty">
          <div class="ico"><i class="bi bi-emoji-frown" aria-hidden="true"></i></div>
          <div>QR unavailable. Use your code below.</div>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- Membership Display Code -->
  <section class="pf-card rw-code">
    <div class="rw-sec-title"><i class="bi bi-card-text" aria-hidden="true"></i> <span>Membership Code</span></div>
    <div class="rw-code-row">
      <span class="rw-code-badge"><?= esc($memberCode) ?></span>
      <button type="button" class="btn" id="copyCode" data-copy="<?= esc($memberCode) ?>">
        <i class="bi bi-clipboard" aria-hidden="true"></i> Copy
      </button>
    </div>
  </section>

  <!-- Activity Points -->
  <section class="pf-card rw-activity">
    <div class="rw-sec-title"><i class="bi bi-activity" aria-hidden="true"></i> <span>Activity Points</span></div>
    <?php $rows = array_slice($activities, 0, 4, true); ?>
    <?php if (empty($rows)): ?>
      <div class="rw-empty">No point activity yet.</div>
    <?php else: ?>
      <div class="rw-act-list">
        <?php foreach ($rows as $a):
          $dt   = !empty($a['created_at']) ? date('d M Y, h:i A', strtotime((string)$a['created_at'])) : '';
          $pts  = (int)($a['points'] ?? 0);
          $sign = $pts >= 0 ? '+' : '−';
          $isPlus = $pts >= 0;
          $title = strtoupper((string)($a['type'] ?? 'ADJUST'));
          if (!empty($a['reference_type'])) {
            $title .= ' • ' . ucfirst((string)$a['reference_type']);
            if (!empty($a['reference_id'])) $title .= ' #' . (int)$a['reference_id'];
          }
        ?>
        <div class="rw-act">
          <div>
            <div class="t"><?= esc($title) ?></div>
            <div class="k"><?= esc($dt) ?></div>
          </div>
          <div class="v <?= $isPlus ? 'plus' : 'minus' ?>">
            <?= $sign . number_format(abs($pts)) ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Eligible Vouchers -->
  <section class="pf-card rw-vouchers">
    <div class="rw-sec-title"><i class="bi bi-ticket-perforated" aria-hidden="true"></i> <span>Eligible Vouchers</span></div>

    <?php if (empty($vouchers)): ?>
      <div class="rw-empty">No eligible vouchers yet.</div>
    <?php else: ?>
      <div class="rw-v-list">
        <?php foreach ($vouchers as $v):
          $validTo = !empty($v['end_at']) ? date('d M Y', strtotime((string)$v['end_at'])) : null;
          $benefit = fmtVoucherBenefit($v);
          $req     = (int)($v['points_cost'] ?? 0);
          $claimed = !empty($v['claimed']);
          $href    = (string)($v['claim_href'] ?? $v['href'] ?? '');
        ?>
        <div class="rw-v-card">
          <div class="rw-v-ico"><i class="bi bi-ticket-perforated" aria-hidden="true"></i></div>
          <div class="rw-v-meta">
            <div class="t"><?= esc($v['name'] ?? $v['code'] ?? 'Voucher') ?></div>
            <div class="k">
              <?= esc($benefit) ?> • Requires <?= number_format($req) ?> pts
              <?= $validTo ? ' • Until '.esc($validTo) : ' • No expiry' ?>
            </div>
          </div>

          <?php if ($claimed): ?>
            <div class="rw-v-badge">Already claimed</div>
          <?php else: ?>
            <?php if ($href !== ''): ?>
              <a href="<?= esc($href) ?>" class="btn btn-ghost btn-sm">Claim</a>
            <?php else: ?>
              <button class="btn btn-ghost btn-sm" type="button" disabled aria-disabled="true">Claim</button>
            <?php endif; ?>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</main>

<?= view('customer/partials/tabbar', ['active' => 'rewards']) ?>

<script>
(function(){
  // Copy code
  const copyBtn = document.getElementById('copyCode');
  if (copyBtn){
    copyBtn.addEventListener('click', async ()=>{
      const text = copyBtn.getAttribute('data-copy') || '';
      if (!text) return;
      try{
        await navigator.clipboard.writeText(text);
        copyBtn.textContent = 'Copied!';
        setTimeout(()=>{ copyBtn.innerHTML = '<i class="bi bi-clipboard" aria-hidden="true"></i> Copy'; }, 1200);
      }catch(e){
        const ta=document.createElement('textarea'); ta.value=text; document.body.appendChild(ta);
        ta.select(); document.execCommand('copy'); ta.remove();
      }
    });
  }

  // Refresh QR (cache-bust)
  const refresh = document.getElementById('refreshQr');
  if (refresh){
    refresh.addEventListener('click', ()=>{
      const img=document.getElementById('qrImg');
      if (img && img.src){
        const url=new URL(img.src, location.origin);
        url.searchParams.set('_', Date.now());
        img.src = url.toString();
      }
    });
  }
})();
</script>
</body>
</html>
