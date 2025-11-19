<?php
declare(strict_types=1);
/**
 * View: app/Views/customer/orders.php
 * Inputs:
 *  - array $orders      (id, order_no, status, total_rm, branch_name, pickup_name, pickup_phone, queue_no, queue_prefix_disp, items_summary, status_group, points_awarded?, points_spent_total?)
 *  - array $counts      ['active'=>N,'completed'=>N,'cancelled'=>N]
 *  - string $activeTab  active|completed|cancelled
 *  - int    $recent_order_id
 */
helper(['url','form']);

$orders    = is_array($orders ?? null) ? $orders : [];
$counts    = array_merge(['active'=>0,'completed'=>0,'cancelled'=>0], $counts ?? []);
$activeTab = in_array(($activeTab ?? ''), ['active','completed','cancelled'], true) ? $activeTab : 'active';
$recent    = (int)($recent_order_id ?? 0);

function _group($rows, $g) {
  return array_values(array_filter($rows, static fn($r)=> (string)($r['status_group'] ?? '') === $g));
}
function _fmtRM($n){ return 'RM ' . number_format((float)$n, 2); }
function _statusBadge($s){
  $s = strtolower((string)$s);
  if (in_array($s,['pending','confirmed','preparing','ready'],true)) return '<span class="st st-active">'.ucfirst($s).'</span>';
  if ($s==='completed') return '<span class="st st-done">Completed</span>';
  if ($s==='cancelled') return '<span class="st st-cancel">Cancelled</span>';
  return '<span class="st">'.ucfirst($s).'</span>';
}
/** Hide noisy/ghost item summaries */
function _cleanSummary(?string $s): string {
  $t = trim((string)$s);
  if ($t === '') return '';
  foreach (['unknown','unnamed','ghost','missing item'] as $p) {
    if (stripos($t, $p) !== false) return '';
  }
  return $t;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>My Orders</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link rel="stylesheet" href="<?= base_url('assets/css/customer/customer-theme.css?v=4') ?>">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

<?php if (session()->getFlashdata('clear_cart')): ?>
<script>
(function(){
  try {
    const keys = <?= json_encode(session()->getFlashdata('clear_cart_keys') ?? ['ai_cart_v1','aicha_cart','ai_pickup_time']) ?>;
    const ls = window.localStorage, ss = window.sessionStorage;
    keys.forEach(function(k){
      try { ls.removeItem(k); } catch(e){}
      try { ss.removeItem(k); } catch(e){}
    });
    try { document.dispatchEvent(new CustomEvent('aiorders:cart-cleared')); } catch(e){}
  } catch(e) {}
})();
</script>
<?php endif; ?>

<header class="c-hero c-hero--has-right">
  <div class="c-hero__inner">
    <button type="button" class="c-back" onclick="history.back()" aria-label="Back">
      <i class="bi bi-chevron-left"></i>
    </button>
    <div class="c-hero__title">
      <div class="c-hero__kicker">Orders</div>
      <h1 class="c-hero__h1">My Orders</h1>
    </div>
    <a class="c-right" href="<?= site_url('app/menu') ?>" aria-label="New order">
      <i class="bi bi-bag-plus"></i>
    </a>
  </div>
</header>

<!-- TOP TABS -->
<div class="o-tabs">
  <div class="o-tabbar">
    <a class="o-tab<?= $activeTab==='active' ? ' active' : '' ?>" data-tab="active"
       href="<?= site_url('app/orders?tab=active') ?>">
       Active <span class="count"><?= (int)$counts['active'] ?></span>
    </a>
    <a class="o-tab<?= $activeTab==='completed' ? ' active' : '' ?>" data-tab="completed"
       href="<?= site_url('app/orders?tab=completed') ?>">
       Completed <span class="count"><?= (int)$counts['completed'] ?></span>
    </a>
    <a class="o-tab<?= $activeTab==='cancelled' ? ' active' : '' ?>" data-tab="cancelled"
       href="<?= site_url('app/orders?tab=cancelled') ?>">
       Cancelled <span class="count"><?= (int)$counts['cancelled'] ?></span>
    </a>
  </div>
</div>

<main class="orders-wrap">
  <?php
    $byTab = [
      'active'    => _group($orders, 'active'),
      'completed' => _group($orders, 'completed'),
      'cancelled' => _group($orders, 'cancelled'),
    ];
  ?>

  <?php foreach (['active','completed','cancelled'] as $tab): ?>
    <section class="o-panel<?= $activeTab===$tab ? ' active' : '' ?>" id="panel-<?= $tab ?>">
      <?php if (!$byTab[$tab]): ?>
        <article class="o-card o-card--empty">
          <div class="o-empty-t1">No <?= esc($tab) ?> orders</div>
          <?php if ($tab==='active'): ?>
            <div class="o-empty-t2">Place an order to see it here.</div>
            <a class="btn btn-red" href="<?= site_url('app/menu') ?>"><i class="bi bi-bag-plus"></i> Browse Menu</a>
          <?php endif; ?>
        </article>
      <?php else: ?>
        <?php foreach ($byTab[$tab] as $o): ?>
          <?php
            $id   = (int)($o['id'] ?? 0);
            $st   = strtolower((string)($o['status'] ?? ''));
            $qid  = 'order-'.$id;

            $prefix = strtoupper(trim((string)($o['queue_prefix_disp'] ?? $o['queue_prefix'] ?? '')));
            if ($prefix === '' || $prefix === 'C1') $prefix = 'M1';
            $queueNo = (int)($o['queue_no'] ?? 0);
            $queueLabel = trim($prefix . ($queueNo ? $queueNo : ''));

            $sum = _cleanSummary($o['items_summary'] ?? '');
            $ptsSpent = (int)($o['points_spent_total'] ?? ($o['points_spent'] ?? 0));
            $ptsAward = (int)($o['points_awarded'] ?? 0);
            $showPts  = in_array($st, ['completed','cancelled'], true); // only for completed/cancelled
          ?>
          <article class="o-card<?= $recent && $id===$recent && $tab==='active' ? ' pulse' : '' ?>" id="<?= esc($qid) ?>">
            <div class="o-row">
              <div class="o-queue" title="Queue number"><?= esc($queueLabel ?: '—') ?></div>

              <div class="o-meta">
                <div class="t">
                  <?= esc($o['order_no'] ?? '-') ?>
                  <?php if ($recent && $id===$recent && $tab==='active'): ?>
                    <span class="badge-new">NEW</span>
                  <?php endif; ?>
                </div>
                <div class="s">
                  <i class="bi bi-shop"></i> <?= esc($o['branch_name'] ?? '—') ?>
                  &nbsp;•&nbsp;<i class="bi bi-telephone"></i> <?= esc($o['pickup_phone'] ?? '—') ?>
                  <?php if (!empty($o['pickup_name'])): ?>&nbsp;•&nbsp;<i class="bi bi-person"></i> <?= esc($o['pickup_name']) ?><?php endif; ?>
                </div>
                <?php if ($sum !== ''): ?>
                  <div class="s"><?= esc($sum) ?></div>
                <?php endif; ?>
              </div>

              <div class="o-right">
                <?= _statusBadge($o['status'] ?? '') ?>
                <div class="o-total"><?= _fmtRM($o['total_rm'] ?? 0) ?></div>
                <?php if ($showPts && $ptsAward > 0): ?>
                  <div class="st st-done" title="Points Awarded">+<?= number_format($ptsAward) ?> pts</div>
                <?php endif; ?>
                <?php if ($showPts && $ptsSpent > 0): ?>
                  <div class="st st-cancel" title="Points Spent">−<?= number_format($ptsSpent) ?> pts</div>
                <?php endif; ?>
              </div>
            </div>

            <div class="o-act">
              <a class="btn" href="<?= site_url('app/order/'.$id) ?>"><i class="bi bi-receipt"></i> View</a>
              <!-- Cancel button removed -->
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>
</main>

<?= view('customer/partials/tabbar', ['active' => 'order']) ?>

<?php if ($recent): ?>
<script>
  (function(){
    const el = document.getElementById('order-<?= (int)$recent ?>');
    if (!el) return;
    setTimeout(()=>{ el.scrollIntoView({behavior:'smooth', block:'start'}); }, 120);
  })();
</script>
<?php endif; ?>

<script>
  // Client-side tab switching (anchors still work without JS)
  (function(){
    const tabs = Array.from(document.querySelectorAll('.o-tabbar .o-tab'));
    function activate(tab){
      tabs.forEach(t=>t.classList.toggle('active', t.dataset.tab===tab));
      ['active','completed','cancelled'].forEach(g=>{
        const p = document.getElementById('panel-'+g);
        if (p) p.classList.toggle('active', g===tab);
      });
      const url = new URL(location.href);
      url.searchParams.set('tab', tab);
      history.replaceState(null,'',url.toString());
    }
    tabs.forEach(t=>{
      t.addEventListener('click', function(ev){
        ev.preventDefault();
        activate(this.dataset.tab);
      });
    });
    activate('<?= esc($activeTab) ?>');
  })();
</script>
<noscript><style>.o-panel{display:block !important}</style></noscript>
</body>
</html>
