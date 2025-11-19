<?php
/**
 * Cart with vouchers:
 * - All active vouchers show an Apply button (even if they cost points)
 * - Preview discount immediately
 * - If voucher costs points and isn't claimed, we show "uses X pts" and reserve those
 *   points from the user's balance when capping additional Ai-Points redemption
 */
declare(strict_types=1);
helper(['url','form']);

$storeName        = ($storeName ?? null) ?: 'Select Pickup Store';
$walletBalStr     = isset($wallet_balance_rm) ? number_format((float)$wallet_balance_rm, 2, '.', '') : '';
$eligibleVouchers = is_array($eligibleVouchers ?? null) ? $eligibleVouchers : [];
$points           = is_array($points ?? null) ? $points : ['balance'=>0,'rm_per_point'=>0.01,'min'=>0,'cap_pct'=>100];
$roundingLabel    = (string)($rounding_label ?? 'Rounding (0.05)');

$branchId         = (int) (session('pickup_branch_id') ?? 0);
$idemHint         = bin2hex(random_bytes(8));

$defaultName  = (string) (session('user.name')  ?? '');
$defaultPhone = (string) (session('user.phone') ?? '');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Ai-Order | Cart</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link rel="stylesheet" href="<?= base_url('assets/css/customer/customer-theme.css?v=3') ?>">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

<header class="c-hero">
  <div class="c-hero__inner">
    <button class="c-back" type="button"
            onclick="history.length>1 ? history.back() : location.href='<?= site_url('app/menu') ?>'">
      <i class="bi bi-chevron-left"></i>
    </button>
    <div class="c-hero__title">
      <div class="c-hero__kicker">Review & Checkout</div>
      <div class="c-hero__h1">Your Cart</div>
    </div>
    <span class="c-right" id="hdrCount" aria-live="polite">0 item</span>
  </div>
</header>

<main class="page">

  <!-- Pickup details -->
  <section class="card card--section">
    <div class="pd-head">
      <div class="pd-title">Pickup Details</div>
      <a class="btn btn-ghost btn-sm" href="<?= site_url('app/pickup-store') ?>"><i class="bi bi-geo-alt"></i> Change</a>
    </div>

    <div class="pd-row">
      <div class="pd-label"><span class="pd-badge"><i class="bi bi-shop"></i> Store</span></div>
      <div class="pd-value" id="pdStore"><?= esc($storeName) ?></div>
    </div>

    <div class="pd-row">
      <div class="pd-label"><span class="pd-badge"><i class="bi bi-clock"></i> Time</span></div>
      <div class="pd-value">
        <span id="pdDate">-</span> •
        <button id="editTime" class="link-inline" type="button"><span id="pdTime">ASAP</span></button>
      </div>
    </div>
  </section>

  <!-- OPTIONAL pickup contact -->
  <section class="card card--section">
    <div class="pd-head">
      <div class="pd-title">Pickup Contact <span class="pd-optional">(optional)</span></div>
    </div>
    <div class="form-grid">
      <div class="fi">
        <label for="inName">Name</label>
        <input id="inName" type="text" placeholder="Your name for pickup" value="<?= esc($defaultName) ?>">
      </div>
      <div class="fi">
        <label for="inPhone">Phone</label>
        <input id="inPhone" type="tel" placeholder="e.g. 012-3456789" value="<?= esc($defaultPhone) ?>">
      </div>
      <div class="fi">
        <label for="inNote">Order Notes (optional)</label>
        <textarea id="inNote" placeholder="Extra instructions (e.g. less ice)"></textarea>
      </div>
    </div>
  </section>

  <!-- Cart -->
  <section id="cartWrap" class="card card--section">
    <div id="cartHead" class="sec-head" style="display:none">
      <div class="sec-title"><i class="bi bi-bag"></i> Items</div>
      <button class="btn btn-ghost btn-sm" id="clearCart" type="button"><i class="bi bi-trash3"></i> Clear</button>
    </div>

    <div id="emptyState" class="empty" style="display:none">
      <i class="bi bi-bag"></i>
      <div class="t1">Your bag is empty</div>
      <div class="t2">Add something tasty from the menu.</div>
      <div class="cta">
        <a class="btn btn-red" href="<?= site_url('app/menu') ?>"><i class="bi bi-plus-lg"></i>&nbsp;Browse Menu</a>
      </div>
    </div>

    <div id="cartList" class="cart-list"></div>
  </section>

  <!-- Vouchers -->
  <section class="vouchers mt-12" id="vouchers">
    <div class="sec-head">
      <div class="sec-title"><i class="bi bi-ticket-perforated"></i> Vouchers</div>
      <button id="toggleManual" class="link-inline" type="button">Have a code?</button>
    </div>

    <div id="vSelected" class="v-selected" hidden>
      <span class="chip-applied" id="vChip">
        <i class="bi bi-check-circle"></i>
        <span id="vChipText">—</span>
        <button type="button" id="removeVoucher" aria-label="Remove voucher"><i class="bi bi-x-lg"></i></button>
      </span>
      <div class="v-savings">You save <strong>RM <span id="saveRM">0.00</span></strong></div>
    </div>

    <div id="vList" class="v-list"></div>
    <div id="vEmpty" class="v-empty">No active vouchers right now.</div>

    <div id="vManual" class="v-manual" hidden>
      <input id="promoCode" type="text" placeholder="Enter code (e.g. SAVE10)" autocomplete="off">
      <button class="btn btn-ghost" type="button" id="applyPromo">Apply</button>
    </div>
  </section>

  <!-- Ai-Points -->
  <section class="points mt-12" id="points">
    <div class="sec-head">
      <div class="sec-title"><i class="bi bi-stars"></i> Ai-Points</div>
      <div class="pts-sub">
        Balance: <strong><span id="ptsBal"><?= (int)$points['balance'] ?></span> pts</strong>
        • 1 pt = RM <?= number_format((float)$points['rm_per_point'], 2) ?>
        <span id="ptsReserved" class="pill" style="display:none;margin-left:8px"></span>
      </div>
    </div>

    <div class="pts-row">
      <div class="pts-sub">Use points to reduce your total (max cap & min apply)</div>
    </div>

    <div class="pts-controls">
      <input id="ptsUse" type="number" min="0" step="1" value="0" inputmode="numeric" pattern="[0-9]*">
      <button class="btn btn-ghost" id="btnUseAll" type="button">Use max</button>
    </div>

    <div class="pts-row">
      <div>Worth</div><div><strong>RM <span id="ptsWorth">0.00</span></strong></div>
    </div>
    <input type="hidden" id="f_points_spend" value="0">
  </section>

  <!-- Wallet -->
  <section class="card card--section">
    <div class="wallet-grid">
      <div class="wallet-ic"><i class="bi bi-wallet2"></i></div>
      <div class="w-title">Ai-Wallet <span class="w-badge">Default</span></div>
      <div class="w-balance">
        <div class="w-bal-lab">Balance</div>
        <div class="w-bal-val">RM <?= $walletBalStr !== '' ? esc($walletBalStr) : '0.00' ?></div>
      </div>
      <div class="w-topup"><a class="btn btn-ghost btn-sm" href="<?= site_url('app/topup') ?>"><i class="bi bi-plus-circle"></i> Top-Up</a></div>
    </div>
    <input type="hidden" id="payMethod" value="wallet" <?= $walletBalStr !== '' ? 'data-wallet-balance="'.esc($walletBalStr).'"' : '' ?> />
    <div id="balWarn" class="bal-warn" style="display:none"><i class="bi bi-exclamation-triangle"></i> Insufficient wallet balance — please top-up.</div>
  </section>

  <!-- Summary -->
  <section class="summary mt-12">
    <div class="sum-row"><span class="lab">Items Amount</span><span class="val" id="sumAmount">RM0.00</span></div>
    <div class="sum-row"><span class="lab">Voucher</span><span class="val" id="sumVoucher">-RM0.00</span></div>
    <div class="sum-row"><span class="lab">Ai-Points</span><span class="val" id="sumPoints">-RM0.00</span></div>
    <div class="sum-row"><span class="lab"><?= esc($roundingLabel) ?></span><span class="val" id="sumRound">RM0.00</span></div>
    <div class="sum-row total"><span class="lab">Grand Total</span><span class="val" id="sumGrand">RM0.00</span></div>
  </section>

  <div style="height:140px"></div>

  <form id="checkoutForm" method="post" action="<?= site_url('app/order/checkout') ?>" style="display:none">
    <?= csrf_field() ?>
    <input type="hidden" name="branch_id" value="<?= (int)$branchId ?>">
    <input type="hidden" name="pay" value="wallet">
    <input type="hidden" name="items_json" id="f_items">
    <input type="hidden" name="voucher_code" id="f_voucher">
    <input type="hidden" name="pickup_time" id="f_pickup_time">
    <input type="hidden" name="total_rm" id="f_total">
    <input type="hidden" name="points_spend" id="f_points_spend_submit">
    <input type="hidden" name="pickup_name" id="f_pickup_name">
    <input type="hidden" name="pickup_phone" id="f_pickup_phone">
    <input type="hidden" name="note" id="f_note">
    <input type="hidden" name="idempotency_hint" value="<?= esc($idemHint) ?>">
  </form>
</main>

<!-- Sticky checkout -->
<div class="checkout" id="checkout" hidden>
  <div class="checkout-inner">
    <div class="sum">RM <span id="coTotal">0.00</span></div>
    <button class="btn btn-red" id="orderNow" type="button"><i class="bi bi-bag-check"></i>&nbsp;Place Order</button>
  </div>
</div>

<?= view('customer/partials/tabbar', ['active' => 'order']) ?>

<!-- Toast -->
<div class="a-toast" id="toast" role="status" aria-live="polite"></div>

<script>
const ELIGIBLE = <?= json_encode($eligibleVouchers, JSON_UNESCAPED_SLASHES) ?>;
const POINTS   = <?= json_encode([
  'balance'     => (int)($points['balance'] ?? 0),
  'rm_per_point'=> (float)($points['rm_per_point'] ?? 0.01),
  'min'         => (int)($points['min'] ?? 0),
  'cap_pct'     => (int)($points['cap_pct'] ?? 100),
], JSON_UNESCAPED_SLASHES) ?>;

const LS_CART  = 'ai_cart_v1';
const CLEAR_KEYS = [LS_CART, 'aicha_cart', 'ai_pickup_time', 'promoCode'];

const $  = s => document.querySelector(s);
const $$ = s => Array.from(document.querySelectorAll(s));
function fmtRMnum(n){ return Number(n||0).toFixed(2); }
function fmtRM(n){ return 'RM ' + fmtRMnum(n); }
function dmy(date = new Date()){
  const d = new Date(date);
  return `${String(d.getDate()).padStart(2,'0')}/${String(d.getMonth()+1).padStart(2,'0')}/${d.getFullYear()}`;
}
function showToast(msg){ const t=$('#toast'); t.textContent=msg; t.classList.add('show'); setTimeout(()=>t.classList.remove('show'),2000); }
function roundTo005Diff(amount){ const r=Math.round(amount/0.05)*0.05; return +(r-amount).toFixed(2); }

function clearCartEverywhere() {
  try {
    CLEAR_KEYS.forEach(k => {
      try { localStorage.removeItem(k); } catch(e){}
      try { sessionStorage.removeItem(k); } catch(e){}
    });
    try { document.dispatchEvent(new CustomEvent('aiorders:cart-cleared')); } catch(e){}
  } catch(e) {}
}

function guessUnitPrice(it){
  const keys=['unitPrice','unit_price','price','price_rm','priceRM','branch_price','branchPrice','final_price','basePrice','menu_price','amount','rm'];
  for (const k of keys){
    if (it[k]!=null && it[k]!==''){ const v=String(it[k]).replace(/[^\d.]/g,''); const n=parseFloat(v); if(!isNaN(n)) return n; }
  }
  if (it.price_cents){ const n=parseFloat(it.price_cents)/100; if(!isNaN(n)) return n; }
  if (it.cents){ const n=parseFloat(it.cents)/100; if(!isNaN(n)) return n; }
  return 0;
}

const cart = {
  get(){ try { return JSON.parse(localStorage.getItem(LS_CART) || '[]'); } catch { return []; } },
  set(v){ localStorage.setItem(LS_CART, JSON.stringify(v || [])); document.dispatchEvent(new CustomEvent('aiorders:cart-changed')); },
  changeQty(i,q){ const l=cart.get(); if(i<0||i>=l.length) return; if(q<=0) l.splice(i,1); else l[i].qty=q; cart.set(l); },
  remove(i){ const l=cart.get(); if(i<0||i>=l.length) return; l.splice(i,1); cart.set(l); },
  clear(){ clearCartEverywhere(); }
};

// ---- Voucher UI state ----
let selectedVoucher = null; // {code,type,value,points_cost,claimed}
let voucherDiscount = 0.00;

function renderEligible(){
  const vList = $('#vList'), vEmpty = $('#vEmpty');
  vList.innerHTML = '';
  const data = Array.isArray(ELIGIBLE) ? ELIGIBLE : [];
  if (!data.length){ vEmpty.style.display=''; return; }
  vEmpty.style.display='none';

  data.forEach(v=>{
    const type  = (v.type==='percent' ? 'percent' : 'amount');
    const value = Number(v.value || 0);
    const label = v.label || (type==='percent' ? `${value}% OFF` : `RM ${fmtRMnum(value)} OFF`);
    const usesPts = Number(v.points_cost||0) > 0 && !v.claim_id;

    const card  = document.createElement('div');
    card.className = 'v-card';
    card.innerHTML = `
      <div class="v-code"><i class="bi bi-ticket-perforated"></i> <strong>${v.code}</strong></div>
      <div class="v-label">${label}</div>
      <div class="v-meta">
        ${v.expires_at?`<span class="pill">Valid until ${v.expires_at}</span>`:''}
        ${usesPts?`<span class="pill">${v.points_cost} pts</span>`:''}
      </div>
      <button type="button" class="btn btn-ghost v-apply">Apply</button>`;
    card.querySelector('.v-apply').addEventListener('click', ()=>{
      selectedVoucher = { code: v.code, type, value, points_cost: Number(v.points_cost||0), claimed: !!v.claim_id };
      $('#vSelected').hidden = false;
      render();
    });
    vList.appendChild(card);
  });

  $('#removeVoucher').addEventListener('click', ()=>{ selectedVoucher=null; $('#vSelected').hidden=true; render(); });
  $('#toggleManual').addEventListener('click', ()=>{ const el=$('#vManual'); el.hidden=!el.hidden; if(!el.hidden) $('#promoCode').focus(); });
  $('#applyPromo').addEventListener('click', ()=>{
    const code = ($('#promoCode').value || '').trim().toUpperCase();
    if (!code) { showToast('Enter a voucher code'); return; }
    selectedVoucher = { code, type:'amount', value:0, points_cost:0, claimed:false }; // server validates
    $('#vSelected').hidden = false; render();
  });
}
renderEligible();

function filterValidCart(list){
  return (Array.isArray(list) ? list : []).filter(it=>{
    const q = Number(it?.qty ?? 0); const u = guessUnitPrice(it);
    return Number.isFinite(q) && q > 0 && Number.isFinite(u) && u > 0;
  });
}

// points helpers
function capPointsByRules(pointsWanted, subtotalAfterVoucher, reservedVoucherPts){
  const bal = Math.max(0, (parseInt(POINTS.balance,10) || 0) - (reservedVoucherPts||0));
  const min = Math.max(0, parseInt(POINTS.min,10) || 0);
  const capPct = Math.min(100, Math.max(0, parseInt(POINTS.cap_pct,10) || 100));
  const rmPer = Math.max(0, Number(POINTS.rm_per_point) || 0.01);

  let usePts = Math.min(bal, Math.max(0, parseInt(pointsWanted,10) || 0));

  const capRm = (capPct/100) * Math.max(0, subtotalAfterVoucher);
  const maxPtsByCap = Math.floor(capRm / rmPer);
  usePts = Math.min(usePts, maxPtsByCap);

  const maxPtsByPayable = Math.floor(Math.max(0, subtotalAfterVoucher) / rmPer);
  usePts = Math.min(usePts, maxPtsByPayable);

  if (usePts > 0 && usePts < min) usePts = 0;

  return Math.max(0, usePts|0);
}
function pointsToRM(pts){
  const rm = (Number(POINTS.rm_per_point) || 0.01) * Math.max(0, parseInt(pts,10) || 0);
  return Number(rm.toFixed(2));
}

// render totals
let cachedTotals = {items:0, voucher:0, pointsPts:0, pointsRm:0, round:0, total:0};

function render(){
  const original = cart.get();
  const list = filterValidCart(original);
  if (list.length !== original.length) cart.set(list);

  const wrap = $('#cartList'); wrap.innerHTML='';

  $('#cartHead').style.display   = list.length ? '' : 'none';
  $('#emptyState').style.display = list.length ? 'none' : '';
  $('#checkout').hidden          = !list.length;

  let itemsQty=0, itemsAmt=0;
  list.forEach((it,i)=>{
    const qty   = Number(it.qty||1);
    const unit  = guessUnitPrice(it);
    const line  = unit * qty;
    itemsQty += qty; itemsAmt += line;

    const img = it.image && String(it.image).length>0 ? it.image : '<?= base_url('assets/img/placeholder/menu.png') ?>';

    const card = document.createElement('div');
    card.className='ci';
    card.innerHTML = `
      <div class="ci-grid">
        <div class="ci-thumb"><img src="${img}" onerror="this.src='<?= base_url('assets/img/placeholder/menu.png') ?>'"></div>
        <div>
          <div class="ci-title">${it.name||'-'}</div>
          <div class="ci-opts">${it.options? it.options : ''}</div>
          <div class="ci-price">RM ${fmtRMnum(line)} <span class="ci-price-sub">(${qty} × RM ${fmtRMnum(unit)})</span></div>
          <div class="ci-actions">
            <div class="stepper">
              <button type="button" data-i="${i}" data-act="dec"><i class="bi bi-dash-lg"></i></button>
              <div class="val">${qty}</div>
              <button type="button" data-i="${i}" data-act="inc"><i class="bi bi-plus-lg"></i></button>
            </div>
            <button class="btn btn-ghost" type="button" data-i="${i}" data-act="rm"><i class="bi bi-trash3"></i> Remove</button>
          </div>
        </div>
      </div>`;
    wrap.appendChild(card);
  });

  // voucher preview
  voucherDiscount = 0;
  let reservedVoucherPts = 0;
  if (selectedVoucher){
    const type  = selectedVoucher.type==='percent' ? 'percent' : 'amount';
    const value = Number(selectedVoucher.value||0);
    if (type==='percent') voucherDiscount = Math.min(itemsAmt, itemsAmt*(value/100));
    else                  voucherDiscount = Math.min(itemsAmt, value);
    reservedVoucherPts = (!selectedVoucher.claimed && Number(selectedVoucher.points_cost||0)>0) ? Number(selectedVoucher.points_cost) : 0;
    const chip = selectedVoucher.code + (reservedVoucherPts ? ` • uses ${reservedVoucherPts} pts` : '');
    $('#vChipText').textContent = chip;
    $('#vSelected').hidden = false;
  }

  // points (cap by rules with reserved voucher points)
  const ptsInput = Math.max(0, parseInt($('#ptsUse').value || '0', 10) || 0);
  const allowedPts = capPointsByRules(ptsInput, Math.max(0, itemsAmt - voucherDiscount), reservedVoucherPts);
  if (allowedPts !== ptsInput) { $('#ptsUse').value = allowedPts; }
  const ptsRm = pointsToRM(allowedPts);

  // rounding (always)
  const preRound = Math.max(0, itemsAmt - voucherDiscount - ptsRm);
  const rounding = roundTo005Diff(preRound);

  // final total
  const total = Math.max(0, preRound + rounding);
  window.__co_total = Number(total.toFixed(2));

  // header + summary
  $('#hdrCount').textContent  = itemsQty + (itemsQty === 1 ? ' item' : ' items');
  $('#sumAmount').textContent = fmtRM(itemsAmt);
  $('#sumVoucher').textContent= '-' + fmtRM(voucherDiscount);
  $('#sumPoints').textContent = '-' + fmtRM(ptsRm);
  $('#sumRound').textContent  = fmtRM(rounding);
  $('#sumGrand').textContent  = fmtRM(total);
  $('#coTotal').textContent   = fmtRMnum(total);
  $('#ptsWorth').textContent  = fmtRMnum(ptsRm);
  $('#saveRM').textContent    = fmtRMnum(voucherDiscount);

  // points reserved badge
  const badge = $('#ptsReserved');
  if (reservedVoucherPts > 0) { badge.style.display='inline-block'; badge.textContent = `Reserved ${reservedVoucherPts} pts for voucher`; }
  else { badge.style.display='none'; }

  // wallet guard
  const balAttr = document.getElementById('payMethod')?.dataset?.walletBalance;
  const walletBal = balAttr ? parseFloat(balAttr) : null;
  document.getElementById('balWarn').style.display = (walletBal !== null && total > walletBal + 1e-6) ? '' : 'none';

  cachedTotals = {items:itemsAmt, voucher:voucherDiscount, pointsPts:allowedPts, pointsRm:ptsRm, round:rounding, total};
}
render();

window.addEventListener('storage', (e)=>{ if (e.key === LS_CART) render(); });
document.addEventListener('aiorders:cart-changed', render);
document.addEventListener('aiorders:cart-cleared', ()=>{
  selectedVoucher = null;
  $('#vSelected').hidden = true;
  render();
});

// qty/remove
$('#cartList').addEventListener('click', (e)=>{
  const btn = e.target.closest('button'); if(!btn) return;
  const i = Number(btn.dataset.i), act = btn.dataset.act;
  const list = cart.get(); if(isNaN(i)||i<0||i>=list.length) return;
  const q = Number(list[i].qty||1);
  if (act==='inc') cart.changeQty(i, q+1);
  if (act==='dec') cart.changeQty(i, Math.max(1, q-1));
  if (act==='rm')  cart.remove(i);
  render();
});

// Points UI
$('#ptsUse').addEventListener('input', render);
$('#btnUseAll').addEventListener('click', ()=>{
  const list = filterValidCart(cart.get());
  let itemsAmt = 0; list.forEach(it=> itemsAmt += (Number(it.qty||1) * guessUnitPrice(it)));
  const vd = selectedVoucher
    ? (selectedVoucher.type==='percent' ? Math.min(itemsAmt, itemsAmt*(Number(selectedVoucher.value||0)/100)) : Math.min(itemsAmt, Number(selectedVoucher.value||0)))
    : 0;
  const reservedVoucherPts = (selectedVoucher && !selectedVoucher.claimed) ? (Number(selectedVoucher.points_cost||0) || 0) : 0;
  const maxPts = capPointsByRules(POINTS.balance, Math.max(0, itemsAmt - vd), reservedVoucherPts);
  $('#ptsUse').value = maxPts; render();
});

// Place order
let __placing = false;
$('#orderNow').addEventListener('click', ()=>{
  if (__placing) return;

  const list = filterValidCart(cart.get());
  if(!list.length){ showToast('Your bag is empty'); return; }

  const storeTxt = $('#pdStore').textContent.trim();
  if (!storeTxt || storeTxt.toLowerCase().includes('select')) {
    showToast('Please select a pickup store first.');
    setTimeout(()=> location.href='<?= site_url('app/pickup-store') ?>', 600);
    return;
  }

  const name  = $('#inName').value.trim();
  const phone = $('#inPhone').value.trim();
  const note  = $('#inNote').value.trim();
  const timeTxt = ($('#pdTime').textContent.trim() || 'ASAP');

  const balAttr = document.getElementById('payMethod')?.dataset?.walletBalance;
  const walletBal = balAttr ? parseFloat(balAttr) : null;
  if (walletBal !== null && (window.__co_total || 0) > walletBal + 1e-6) {
    showToast('Insufficient wallet balance. Please top-up.');
    setTimeout(()=> location.href='<?= site_url('app/topup') ?>', 900);
    return;
  }

  const pts = Math.max(0, parseInt($('#ptsUse').value || '0', 10) || 0);

  if (!confirm(
`Place order?

Items: ${fmtRMnum(cachedTotals.items)}
Voucher: -${fmtRMnum(cachedTotals.voucher)}
Ai-Points: -${fmtRMnum(cachedTotals.pointsRm)} (${pts} pts)
Rounding: ${fmtRMnum(cachedTotals.round)}
Grand Total: RM ${fmtRMnum(cachedTotals.total)}

Store: ${storeTxt}
Pickup: ${timeTxt}${name?`\nName: ${name}`:''}${phone?`\nPhone: ${phone}`:''}`)) return;

  $('#f_items').value        = JSON.stringify(list);
  $('#f_voucher').value      = selectedVoucher ? selectedVoucher.code : '';
  $('#f_pickup_time').value  = timeTxt;
  $('#f_total').value        = Number((window.__co_total || 0)).toFixed(2);
  $('#f_points_spend_submit').value = String(pts);
  $('#f_pickup_name').value  = name;
  $('#f_pickup_phone').value = phone;
  $('#f_note').value         = note;

  try { sessionStorage.setItem('ai_cart_backup', JSON.stringify(list)); } catch(e){}
  selectedVoucher = null; $('#vSelected').hidden = true;
  clearCartEverywhere();

  const btn = $('#orderNow');
  __placing = true;
  btn.disabled = true; btn.textContent = 'Placing...';
  document.getElementById('checkoutForm').submit();
});

// header time
$('#pdDate').textContent = dmy();
const savedTime2 = sessionStorage.getItem('ai_pickup_time');
if (savedTime2) $('#pdTime').textContent = savedTime2;
</script>
</body>
</html>
