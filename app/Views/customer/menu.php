<?php
/**
 * View: app/Views/customer/menu.php
 * Inputs:
 *  - $storeName  (string|null)
 *  - $catalog    (array) grouped by category from DB
 *  - $slotsToday (array|null) optional 'HH:MM'
 */
declare(strict_types=1);
helper(['url']);

$storeName  = isset($storeName) && $storeName !== '' ? $storeName : null;
$catalog    = is_array($catalog ?? null) ? $catalog : [];
$slotsToday = is_array($slotsToday ?? null) ? array_values($slotsToday) : [];

$categories = array_keys($catalog);
array_unshift($categories, 'All');

function _imgurl($path) {
  $path = (string)($path ?? '');
  if ($path === '') return base_url('assets/img/placeholder/menu.png');
  if (preg_match('~^(https?:)?//~i', $path)) return $path;
  return base_url($path);
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Ai-Order | Menu</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- keep version in sync with home.php to bust cache -->
  <link rel="stylesheet" href="<?= base_url('assets/css/customer/customer-theme.css?v=3') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

<header class="c-hero">
  <div class="c-hero__inner">
    <button type="button" class="c-back" onclick="history.back()" aria-label="Back">
      <i class="bi bi-chevron-left" aria-hidden="true"></i>
    </button>
    <div class="c-hero__title">
      <div class="c-hero__kicker">Order</div>
      <h1 class="c-hero__h1">Menu</h1>
    </div>
    <a class="c-right" id="openBag" href="<?= site_url('app/cart') ?>" aria-label="Cart">
      <i class="bi bi-bag" aria-hidden="true"></i>
      <span class="badge" id="bagQty" hidden>0</span>
    </a>
  </div>

  <div class="c-hero__inner" style="grid-template-columns:1fr; gap:8px; margin-top:8px;">
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <a class="c-chip" href="<?= site_url('app/pickup-store') ?>" id="chipStore"
         title="<?= $storeName ? esc($storeName) : 'Select Pickup Store' ?>">
        <i class="bi bi-shop" aria-hidden="true"></i>
        <span id="chipStoreText" class="store-txt" style="max-width:48ch; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
          <?= $storeName ? esc($storeName) : 'Select Pickup Store' ?>
        </span>
        <i class="bi bi-chevron-down" aria-hidden="true"></i>
      </a>

      <button class="c-chip" type="button" id="chipTime" <?= $storeName ? '' : 'disabled' ?>
              aria-disabled="<?= $storeName ? 'false':'true' ?>">
        <i class="bi bi-clock" aria-hidden="true"></i>
        <span id="chipTimeText">ASAP</span>
        <i class="bi bi-chevron-down" aria-hidden="true"></i>
      </button>
    </div>
  </div>
</header>

<?php if (!empty($categories)): ?>
  <nav class="c-cats c-cats--sticky" id="catbar">
    <?php foreach ($categories as $i => $c): ?>
      <button class="c-cat<?= $i===0?' is-active':'' ?>" type="button" data-cat="<?= esc($c) ?>"><?= esc($c) ?></button>
    <?php endforeach; ?>
  </nav>
<?php endif; ?>

<main class="page">
  <section id="grid" class="menu-grid">
    <?php if (empty($catalog)): ?>
      <div class="pf-card menu-empty">No menu items found.</div>
    <?php else: ?>
      <?php foreach ($catalog as $cat => $items): ?>
        <?php foreach ($items as $it): ?>
          <?php
            $id    = (int)$it['id'];
            $name  = (string)$it['name'];
            $img   = _imgurl($it['image'] ?? '');
            $tag   = $it['tag'] ?? null;
            $priceLabel = isset($it['price_label'])
              ? (string)$it['price_label']
              : ('RM ' . number_format((float)($it['price'] ?? 0), 2));
          ?>
          <article class="menu-card" data-cat="<?= esc($cat) ?>" data-id="<?= esc($id) ?>">
            <?php if ($tag): ?><span class="menu-tag"><?= esc($tag) ?></span><?php endif; ?>

            <a class="menu-thumb" title="<?= esc($name) ?>">
              <img src="<?= esc($img) ?>" alt="<?= esc($name) ?>" onerror="this.closest('.menu-thumb').classList.add('noimg')">
            </a>

            <h3 class="menu-title" title="<?= esc($name) ?>"><?= esc($name) ?></h3>
            <div class="menu-price"><?= esc($priceLabel) ?></div>

            <button class="btn js-open-customize" data-id="<?= esc($id) ?>" type="button" aria-label="Customize and add <?= esc($name) ?>">
              <i class="bi bi-plus-lg" aria-hidden="true"></i> Add to cart
            </button>
          </article>
        <?php endforeach; ?>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <div style="height:calc(var(--tabbar-height) + 30px)"></div>
</main>

<?= view('customer/partials/tabbar', ['active' => 'menu']) ?>

<!-- Toast node -->
<div id="aToast" class="a-toast" role="status" aria-live="polite" hidden></div>

<!-- Time picker dialog -->
<dialog id="timeDialog" class="dlg">
  <div class="dlg-card" style="gap:14px;">
    <div class="d-h">Select pickup time</div>
    <div id="timeGrid" class="time-grid"></div>
    <div class="d-actions">
      <button class="btn btn-ghost" id="closeTime" type="button">Close</button>
    </div>
  </div>
</dialog>

<?php if (!$storeName): ?>
<div id="storeMask" class="mask">
  <div class="pf-card" style="text-align:center;max-width:360px;">
    <div style="font-size:28px;color:var(--brand);margin-bottom:8px;"><i class="bi bi-shop" aria-hidden="true"></i></div>
    <div class="t1" style="font-weight:800;margin-bottom:12px;">Select your pickup store first</div>
    <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
      <a class="btn btn-red" href="<?= site_url('app/pickup-store') ?>">Choose Store</a>
      <button class="btn btn-ghost" id="maskDismiss" type="button">Maybe later</button>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
/* ---- helpers ---- */
function showToast(msg){
  const el=document.getElementById('aToast');
  if(!el) return;
  el.textContent=msg;
  el.hidden=false;
  el.classList.add('show');
  clearTimeout(el._t);
  el._t=setTimeout(()=>{ el.classList.remove('show'); el.hidden=true; }, 1300);
}

/* Category filter */
const catBtns=document.querySelectorAll('.c-cat');
const cards=Array.from(document.querySelectorAll('.menu-card'));
function setCat(n){
  catBtns.forEach(c=>c.classList.toggle('is-active', c.dataset.cat===n));
  cards.forEach(cd=>{ cd.style.display=(n==='All'||cd.dataset.cat===n)?'':'none'; });
  sessionStorage.setItem('ai_menu_cat', n);
}
let defaultCat='All';
const savedCat=sessionStorage.getItem('ai_menu_cat');
if (savedCat && [...catBtns].some(c=>c.dataset.cat===savedCat)) defaultCat=savedCat;
setCat(defaultCat);
catBtns.forEach(c=>c.addEventListener('click', ()=> setCat(c.dataset.cat)));

/* Customize route */
function openCustomizeById(id){ if(!id) return; location.href='<?= site_url('app/order/customize') ?>/'+encodeURIComponent(id); }
document.querySelectorAll('.js-open-customize').forEach(btn=>{ btn.addEventListener('click', ()=> openCustomizeById(btn.dataset.id)); });

/* Store name restore */
(function(){
  const el=document.getElementById('chipStoreText');
  <?php if (!$storeName): ?>
    const saved=sessionStorage.getItem('ai_branch_name'); if(saved){ el.textContent=saved; document.getElementById('chipStore').title=saved; }
  <?php else: ?>
    sessionStorage.setItem('ai_branch_name', el.textContent.trim());
  <?php endif; ?>
})();

/* Time picker + slots */
const td=document.getElementById('timeDialog'), grid=document.getElementById('timeGrid'), txt=document.getElementById('chipTimeText'), chipTimeBtn=document.getElementById('chipTime');
const serverSlots = <?= json_encode($slotsToday) ?>;
function fmt12(hhmm){ const [H,M]=hhmm.split(':').map(Number); const am=H<12; const h12=((H%12)||12); return h12+':'+String(M).padStart(2,'0')+' '+(am?'am':'pm'); }
function genFallbackSlots(){ const s=[]; for(let h=10;h<=22;h++){ for(let m=0;m<=30;m+=30){ s.push(String(h).padStart(2,'0')+':'+String(m).padStart(2,'0')); } } return s; }
function nextSlot(slots){ const now=new Date(); const curM=now.getHours()*60+now.getMinutes(); const minM=curM+15; for(const x of slots){ const [H,M]=x.split(':').map(Number); if(H*60+M>=minM) return x; } return slots[0]||null; }
function buildSlotsUI(slots){
  grid.innerHTML='';
  slots.forEach(hhmm=>{
    const b=document.createElement('button'); b.type='button'; b.className='btn';
    b.textContent=fmt12(hhmm);
    b.addEventListener('click', ()=>{
      const label=fmt12(hhmm);
      txt.textContent=label;
      sessionStorage.setItem('ai_pickup_time', label);
      if (typeof td.close==='function') td.close();
    });
    grid.appendChild(b);
  });
}
(function initTime(){
  const storeChosen=document.getElementById('chipStoreText').textContent.trim()!=='Select Pickup Store';
  const slots=(serverSlots&&serverSlots.length)?serverSlots:genFallbackSlots();
  buildSlotsUI(slots);
  let saved=sessionStorage.getItem('ai_pickup_time');
  if(!saved){ const ns=nextSlot(slots); saved=ns?fmt12(ns):'ASAP'; sessionStorage.setItem('ai_pickup_time', saved); }
  txt.textContent=saved;
  chipTimeBtn.disabled=!storeChosen; chipTimeBtn.setAttribute('aria-disabled', chipTimeBtn.disabled?'true':'false');
  if(storeChosen){ chipTimeBtn.addEventListener('click', ()=> td?.showModal && td.showModal()); }
})();
document.getElementById('closeTime')?.addEventListener('click', ()=> td?.close && td.close());

/* Mask dismiss */
document.getElementById('maskDismiss')?.addEventListener('click', ()=> document.getElementById('storeMask')?.remove());

/* Cart badge (read localStorage) */
(function cartBadge(){
  const badge=document.getElementById('bagQty');
  try{
    const legacy=localStorage.getItem('aicha_cart');
    if (legacy && !localStorage.getItem('ai_cart_v1')) localStorage.setItem('ai_cart_v1', legacy);
    const raw=localStorage.getItem('ai_cart_v1') || '[]';
    let items=[]; try{ items=JSON.parse(raw)||[]; }catch(e){ items=[]; }
    const count=items.reduce((n,it)=> n+(parseInt(it.qty,10)||0), 0);
    if (count>0){ badge.textContent=String(count); badge.hidden=false; } else { badge.hidden=true; }
  }catch(e){ badge.hidden=true; }
})();

/* Show toast if customize.php left us a message */
(function carryToast(){
  const msg=sessionStorage.getItem('ai_toast');
  if (msg){ showToast(msg); sessionStorage.removeItem('ai_toast'); }
})();
</script>
</body>
</html>
