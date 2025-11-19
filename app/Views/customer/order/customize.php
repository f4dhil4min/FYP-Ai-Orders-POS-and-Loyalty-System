<?php
/**
 * View: app/Views/customer/order/customize.php
 * Inputs:
 *  - $menu       : ['id','name','price','category','image'|'image_path']
 *  - $sizes      : [{id,label,price}] (optional)
 *  - $sugars     : [label,…]          (optional)
 *  - $toppings   : [{id,label,price}] (optional)
 *  - $enableSizeSugar (bool)
 */
declare(strict_types=1);
helper(['url','html']);

/* -------- Safe defaults -------- */
$menu = is_array($menu ?? null) ? $menu : [];
$menu = array_merge([
  'id'         => 0,
  'name'       => '',
  'price'      => 0,
  'category'   => '',
  'image'      => null,
  'image_path' => null,
], $menu);

$enableSizeSugar = (bool)($enableSizeSugar ?? false);
$sizes    = is_array($sizes   ?? null) ? $sizes   : [];
$sugars   = is_array($sugars  ?? null) ? $sugars  : [];
$toppings = is_array($toppings?? null) ? $toppings: [];

/* Image */
$imgPath = trim((string)($menu['image_path'] ?? $menu['image'] ?? '')) ?: 'assets/img/placeholder/menu.png';
$img     = preg_match('~^(https?:)?//~i', $imgPath) ? $imgPath : base_url($imgPath);

/* Feature flags */
$showSizes  = $enableSizeSugar && count($sizes)  > 0;
$showSugars = $enableSizeSugar && count($sugars) > 0;

/* Display base: prefer first size if sizes exist, else $menu['price'] */
$basePrice = (float)($menu['price'] ?? 0);
if ($showSizes && isset($sizes[0]['price'])) $basePrice = (float)$sizes[0]['price'];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Customize | <?= esc($menu['name']) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<!-- keep version aligned with other pages to bust cache -->
<link rel="stylesheet" href="<?= base_url('assets/css/customer/customer-theme.css?v=3') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

<header class="c-hero">
  <div class="c-hero__inner">
    <button class="c-back" type="button" onclick="history.back()" aria-label="Back to menu">
      <i class="bi bi-chevron-left" aria-hidden="true"></i>
    </button>
    <div class="c-hero__title">
      <div class="c-hero__kicker">Make it yours</div>
      <div class="c-hero__h1">Customize</div>
    </div>
    <a class="c-right" href="<?= site_url('app/cart') ?>" aria-label="Open cart">
      <i class="bi bi-bag" aria-hidden="true"></i>
      <span class="badge" id="bagCount" hidden>0</span>
    </a>
  </div>
</header>

<main class="page co-page">
  <!-- Product card -->
  <article class="co-card" aria-label="Product">
    <div class="co-thumb">
      <img src="<?= esc($img) ?>" alt="<?= esc($menu['name']) ?>"
           loading="lazy" decoding="async"
           onerror="this.onerror=null;this.src='<?= base_url('assets/img/placeholder/menu.png') ?>'">
    </div>
    <div class="co-meta">
      <h1 class="co-title"><?= esc($menu['name']) ?></h1>
      <?php if (!empty($menu['category'])): ?>
        <div class="co-sub">Category: <?= esc($menu['category']) ?></div>
      <?php endif; ?>
      <div class="co-base">Base: RM <?= number_format($basePrice, 2) ?></div>
    </div>
  </article>

  <?php if ($showSizes): ?>
    <h2 class="co-hd">Cup Size</h2>
    <div class="co-opts" id="sizes" role="radiogroup" aria-label="Select cup size">
      <?php foreach ($sizes as $i => $s): ?>
        <?php
          $sizeId    = (int)($s['id'] ?? 0);
          $sizeLbl   = (string)($s['label'] ?? '');
          $sizePrice = (float)($s['price'] ?? $basePrice);
        ?>
        <button type="button"
                class="co-opt<?= $i===0?' is-active':'' ?>"
                role="radio"
                aria-checked="<?= $i===0?'true':'false' ?>"
                data-id="<?= $sizeId ?>"
                data-price="<?= number_format($sizePrice, 2, '.', '') ?>"
                data-label="<?= esc($sizeLbl, 'attr') ?>">
          <span class="l"><?= esc($sizeLbl) ?></span>
          <small class="r">RM <?= number_format($sizePrice, 2) ?></small>
        </button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($showSugars): ?>
    <h2 class="co-hd">Sugar Level</h2>
    <div class="co-opts" id="sugars" role="radiogroup" aria-label="Select sugar level">
      <?php foreach ($sugars as $i => $lbl): $lbl=(string)$lbl; ?>
        <button type="button"
                class="co-opt<?= $i===0?' is-active':'' ?>"
                role="radio"
                aria-checked="<?= $i===0?'true':'false' ?>"
                data-label="<?= esc($lbl, 'attr') ?>">
          <span class="l"><?= esc($lbl) ?></span>
        </button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <h2 class="co-hd">Add On Topping</h2>
  <?php if (count($toppings) === 0): ?>
    <div class="co-muted">No toppings available for this item.</div>
  <?php else: ?>
    <div class="co-opts" id="tops" role="group" aria-label="Select toppings">
      <?php foreach ($toppings as $t): ?>
        <?php
          $tid    = (int)($t['id'] ?? 0);
          $tname  = (string)($t['label'] ?? '');
          $tprice = (float)($t['price'] ?? 0);
        ?>
        <button type="button" class="co-opt"
                data-id="<?= $tid ?>"
                data-price="<?= number_format($tprice, 2, '.', '') ?>"
                data-label="<?= esc($tname, 'attr') ?>">
          <span class="l"><?= esc($tname) ?></span>
          <small class="r">+ RM <?= number_format($tprice, 2) ?></small>
        </button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<!-- Sticky checkout bar (sits above tabbar) -->
<div class="co-checkout" role="region" aria-label="Checkout bar">
  <div class="co-sum">Total: <span id="total" class="co-sum__price">RM <?= number_format($basePrice, 2) ?></span></div>
  <div class="co-actions">
    <div class="co-qty" aria-label="Quantity">
      <button id="dec" type="button" aria-label="Decrease quantity">−</button>
      <span id="qty" aria-live="polite">1</span>
      <button id="inc" type="button" aria-label="Increase quantity">+</button>
    </div>
    <button class="btn btn-ghost" id="buyNow" type="button">Buy Now</button>
    <button class="btn btn-red"   id="addToCart" type="button"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add to Cart</button>
  </div>
</div>

<?= view('customer/partials/tabbar', ['active' => 'menu']) ?>

<!-- Toast node (uses .a-toast from theme) -->
<div id="aToast" class="a-toast" role="status" aria-live="polite" hidden></div>

<script>
/* -------- AiCart (localStorage) -------- */
(function initAiCart(){
  if (window.AiCart) return;
  const KEY = 'ai_cart_v1';
  const parse = j => { try { return JSON.parse(j||'[]'); } catch { return []; } };
  window.AiCart = {
    get(){ return parse(localStorage.getItem(KEY)); },
    set(v){ localStorage.setItem(KEY, JSON.stringify(v||[])); document.dispatchEvent(new CustomEvent('cart:changed')); },
    add(line){
      const list = AiCart.get();
      const i = list.findIndex(x =>
        String(x.menuId)===String(line.menuId) &&
        String(x.sizeId||'')===String(line.sizeId||'') &&
        String(x.sugar||'')===String(line.sugar||'') &&
        (x.toppingIds||[]).slice().sort().join(',') === (line.toppingIds||[]).slice().sort().join(',')
      );
      if (i>=0) list[i].qty = (Number(list[i].qty)||0) + (Number(line.qty)||0);
      else list.push(line);
      AiCart.set(list);
    },
    count(){ return AiCart.get().reduce((n,x)=> n + (Number(x.qty)||0), 0); }
  };
})();

const $  = (s, c=document)=>c.querySelector(s);
const $$ = (s, c=document)=>Array.from(c.querySelectorAll(s));
function money(n){ return 'RM ' + (Number(n)||0).toFixed(2); }
function showToast(msg){
  const el=document.getElementById('aToast');
  if(!el) return;
  el.textContent = msg;
  el.hidden = false;
  el.classList.add('show');
  clearTimeout(el._t);
  el._t = setTimeout(()=>{ el.classList.remove('show'); el.hidden=true; }, 1300);
}
function setActive(btn){
  const wrap = btn.closest('.co-opts'); if(!wrap) return;
  wrap.querySelectorAll('.co-opt').forEach(x=>{ x.classList.remove('is-active'); if (x.getAttribute('role')==='radio') x.setAttribute('aria-checked','false'); });
  btn.classList.add('is-active'); if (btn.getAttribute('role')==='radio') btn.setAttribute('aria-checked','true');
}
function updateBagBadge(){
  const b=$('#bagCount'); if(!b) return;
  const n = (window.AiCart?.count?.()||0);
  if (n>0){ b.textContent=String(n); b.hidden=false; } else { b.hidden=true; }
}
updateBagBadge(); document.addEventListener('cart:changed', updateBagBadge);

/* -------- Page logic -------- */
const showSizes   = <?= $showSizes  ? 'true' : 'false' ?>;
const showSugars  = <?= $showSugars ? 'true' : 'false' ?>;
const basePriceDB = <?= number_format((float)($menu['price'] ?? 0), 2, '.', '') ?>;

let sizeId=null, sizePrice=basePriceDB, sizeLabel=null, sugarLabel=null, qty=1;

if (showSizes) {
  const wrap=document.getElementById('sizes');
  const first=wrap?.querySelector('.co-opt.is-active') || wrap?.querySelector('.co-opt');
  if (first){ sizeId=first.dataset.id||null; sizePrice=parseFloat(first.dataset.price||basePriceDB); sizeLabel=first.dataset.label||null; }
  $$('#sizes .co-opt').forEach(btn=>{
    btn.addEventListener('click', ()=>{ setActive(btn); sizeId=btn.dataset.id||null; sizePrice=parseFloat(btn.dataset.price||basePriceDB); sizeLabel=btn.dataset.label||null; updateTotal(); });
    btn.addEventListener('keydown', e=>{ if(e.key!=='Enter'&&e.key!==' ')return; e.preventDefault(); btn.click(); });
  });
}
if (showSugars) {
  const wrap=document.getElementById('sugars');
  const first=wrap?.querySelector('.co-opt.is-active') || wrap?.querySelector('.co-opt');
  if (first) sugarLabel=first.dataset.label||null;
  $$('#sugars .co-opt').forEach(btn=>{
    btn.addEventListener('click', ()=>{ setActive(btn); sugarLabel=btn.dataset.label||null; });
    btn.addEventListener('keydown', e=>{ if(e.key!=='Enter'&&e.key!==' ')return; e.preventDefault(); btn.click(); });
  });
}
function toppingsPrice(){ return $$('#tops .co-opt.is-active').reduce((t,el)=> t + parseFloat(el.dataset.price||'0'), 0); }
function selectedToppings(){ return $$('#tops .co-opt.is-active').map(el=>({ id:el.dataset.id||null, name:el.dataset.label||'', price:parseFloat(el.dataset.price||'0') })); }
$$('#tops .co-opt').forEach(btn=>{
  btn.addEventListener('click', ()=>{ btn.classList.toggle('is-active'); updateTotal(); });
  btn.addEventListener('keydown', e=>{ if(e.key!=='Enter'&&e.key!==' ')return; e.preventDefault(); btn.click(); });
});

$('#inc').addEventListener('click', ()=>{ qty++; syncQty(); });
$('#dec').addEventListener('click', ()=>{ qty=Math.max(1, qty-1); syncQty(); });
function syncQty(){ $('#qty').textContent=String(qty); updateTotal(); }

function unitPrice(){ return (showSizes ? sizePrice : basePriceDB) + toppingsPrice(); }
function lineTotal(){ return unitPrice() * qty; }
function updateTotal(){ $('#total').textContent = money(lineTotal()); }
updateTotal();

function optionsString(){
  const parts=[];
  if (showSizes && sizeLabel)   parts.push('Size: '+sizeLabel);
  if (showSugars && sugarLabel) parts.push('Sugar: '+sugarLabel);
  const tops=selectedToppings().map(t=>t.name).join(', '); if (tops) parts.push('Toppings: '+tops);
  return parts.join(' | ');
}
function buildLine(){
  const toppings = selectedToppings();
  return {
    menuId: '<?= (int)$menu['id'] ?>',
    name: <?= json_encode((string)$menu['name']) ?>,
    image: <?= json_encode($img) ?>,
    sizeId, sizeLabel, sugar: sugarLabel,
    unitPrice:+unitPrice().toFixed(2),
    qty, options: optionsString(),
    toppingIds: toppings.map(t=>t.id).filter(Boolean),
    toppings
  };
}

$('#addToCart').addEventListener('click', ()=>{
  AiCart.add(buildLine());
  sessionStorage.setItem('ai_toast','Added to cart');
  showToast('Added to cart');
});

$('#buyNow').addEventListener('click', ()=>{
  AiCart.add(buildLine());
  sessionStorage.setItem('ai_toast','Added to cart');
  location.href = '<?= site_url('app/cart') ?>';
});
</script>
</body>
</html>
