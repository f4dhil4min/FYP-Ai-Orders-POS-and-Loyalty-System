<?php
declare(strict_types=1);
helper(['url']);
?>
<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/kitchen.css?v=3') ?>">

<style>
  /* --- Minimal styles for the details modal --- */
  .od-meta { display:grid; gap:.35rem; font-size:.95rem; }
  .od-meta .row { display:flex; gap:.5rem; align-items:center; flex-wrap:wrap; }
  .od-badge { display:inline-block; font-size:.75rem; padding:.2rem .45rem; border-radius:.35rem; background:#f2f2f2; }
  .od-items { margin-top:.5rem; border-top:1px solid #eee; padding-top:.75rem; }
  .od-item { padding:.6rem 0; border-bottom:1px dashed #eee; }
  .od-item:last-child { border-bottom:none; }
  .od-item .line1 { display:flex; justify-content:space-between; gap:8px; font-weight:600; }
  .od-item .line2 { display:flex; flex-wrap:wrap; gap:.35rem; margin-top:.25rem; }
  .od-pill { font-size:.72rem; border-radius:999px; background:#f6f6f6; padding:.2rem .55rem; border:1px solid #eee; }
  .od-note { font-size:.8rem; color:#8a5; margin-top:.25rem; }
  .od-summary { margin-top:.75rem; padding-top:.75rem; border-top:1px solid #eee; }
  .od-summary .row { display:flex; justify-content:space-between; margin:.15rem 0; }
  .od-summary .total { font-weight:700; font-size:1.05rem; }
  .kb-card { cursor: pointer; }      /* card opens modal (except action buttons) */
  .kb-card .actions .kbtn { cursor:auto; } /* prevent pointer on action buttons themselves */
  .modal-title small { font-size:.8rem; font-weight:600; opacity:.7; }
  .od-actions { display:flex; gap:.5rem; flex-wrap:wrap; }
</style>

<div class="main-content">
  <div class="container-fluid">

    <!-- Header controls -->
    <div class="kb-header">
      <div>
        <h3 class="m-0">Kitchen • Active Orders</h3>
        <div class="muted small">Only Pending/Confirmed, Preparing, and Ready are shown</div>
      </div>
      <div class="right">
        <button id="btnRefresh" class="btn">
          <i class="bi bi-arrow-clockwise me-1"></i> Refresh
        </button>

        <div class="form-check form-switch">
          <input class="form-check-input" type="checkbox" id="autoRefresh" checked>
          <label class="form-check-label muted small" for="autoRefresh">Auto refresh (5s)</label>
        </div>

        <button id="btnSound" class="btn" aria-pressed="true" title="Ringtone for new orders">
          <i class="bi bi-volume-up me-1"></i> Sound: <span id="soundState">On</span>
        </button>

        <button id="btnVoice" class="btn" aria-pressed="true" title="Voice announcements by Ai-CHA">
          <i class="bi bi-megaphone me-1"></i> Voice: <span id="voiceState">On</span>
        </button>
      </div>
    </div>

    <!-- Board -->
    <div class="kb-board kb-3">
      <div class="kb-col" id="colConfirmWrap">
        <div class="kb-col-title confirm d-flex align-items-center justify-content-between">
          <span>Confirm</span>
          <span class="small" id="countConfirm">0</span>
        </div>
        <div class="kb-col-body" id="colConfirm"></div>
      </div>

      <div class="kb-col" id="colPreparingWrap">
        <div class="kb-col-title preparing d-flex align-items-center justify-content-between">
          <span>Preparing</span>
          <span class="small" id="countPreparing">0</span>
        </div>
        <div class="kb-col-body" id="colPreparing"></div>
      </div>

      <div class="kb-col" id="colReadyWrap">
        <div class="kb-col-title ready d-flex align-items-center justify-content-between">
          <span>Ready</span>
          <span class="small" id="countReady">0</span>
        </div>
        <div class="kb-col-body" id="colReady"></div>
      </div>
    </div>

    <!-- CSRF seeds (rotated after each request) -->
    <input type="hidden" id="__csrfName" value="<?= csrf_token() ?>">
    <input type="hidden" id="__csrfHash" value="<?= csrf_hash() ?>">

    <!-- Ringtone audio (3s wav) -->
    <audio id="notiAudio" src="<?= base_url('assets/noti.wav') ?>" preload="auto"></audio>
  </div>
</div>

<!-- ===== Order Details Modal ===== -->
<div class="modal fade" id="orderModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <span id="omQueue" class="badge text-bg-dark me-2"></span>
          <span id="omOrderNo"></span>
          <small class="ms-2" id="omStatus"></small>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="od-meta mb-2">
          <div class="row">
            <span class="od-badge" id="omBranch"></span>
            <span class="od-badge" id="omSource"></span>
            <span class="od-badge" id="omMethod"></span>
            <span class="od-badge" id="omPayment"></span>
          </div>
          <div class="row">
            <span>Created: <strong id="omCreated"></strong></span>
            <span class="ms-3">Pickup: <strong id="omPickup"></strong></span>
          </div>
          <div class="row">
            <span>Customer: <strong id="omCustomer"></strong></span>
            <span class="ms-3">Contact: <strong id="omContact"></strong></span>
          </div>
          <div class="row">
            <span class="od-badge" id="omVoucher" style="display:none"></span>
            <span class="od-badge" id="omPoints" style="display:none"></span>
            <span class="od-badge" id="omNote" style="display:none"></span>
          </div>
        </div>

        <div class="od-items" id="omItems"></div>

        <div class="od-summary" id="omSummary"></div>
      </div>
      <div class="modal-footer">
        <div class="od-actions">
          <button type="button" class="btn btn-outline-secondary" id="btnPrint"><i class="bi bi-printer me-1"></i> Print chit</button>
          <button type="button" class="btn btn-warning"  id="btnStart"    style="display:none"><i class="bi bi-fire me-1"></i> Start Preparing</button>
          <button type="button" class="btn btn-info"     id="btnReady"    style="display:none"><i class="bi bi-check2-square me-1"></i> Mark Ready</button>
          <button type="button" class="btn btn-dark"     id="btnComplete" style="display:none"><i class="bi bi-flag me-1"></i> Complete</button>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
(function(){
  // ---- CSRF helpers ----
  const SEC = {
    headerName: '<?= esc(config('Security')->csrfHeaderName ?? 'X-CSRF-TOKEN') ?>',
    tokenName:  '<?= esc(config('Security')->csrfTokenName  ?? 'csrf_test_name') ?>',
    cookieName: '<?= esc(config('Security')->csrfCookieName ?? 'csrf_cookie_name') ?>',
    hash:       '<?= csrf_hash() ?>'
  };
  const readCookie = (name) => {
    const parts = document.cookie.split(';');
    for (let p of parts) {
      const [k, ...rest] = p.trim().split('=');
      if (k === name) return decodeURIComponent(rest.join('=') || '');
    }
    return '';
  };
  const getCsrf = () => ({ name: SEC.tokenName, hash: (readCookie(SEC.cookieName) || SEC.hash) });
  const rotateCsrf = (j) => { if (j && j.csrf && j.csrf.hash) SEC.hash = j.csrf.hash; };

  // ---- DOM refs ----
  const colConfirm   = document.getElementById('colConfirm');
  const colPreparing = document.getElementById('colPreparing');
  const colReady     = document.getElementById('colReady');

  const countConfirm   = document.getElementById('countConfirm');
  const countPreparing = document.getElementById('countPreparing');
  const countReady     = document.getElementById('countReady');

  const btnSound   = document.getElementById('btnSound');
  const soundState = document.getElementById('soundState');

  const btnVoice   = document.getElementById('btnVoice');
  const voiceState = document.getElementById('voiceState');

  const notiEl = document.getElementById('notiAudio');

  // Modal + fields
  const om = {
    el:         document.getElementById('orderModal'),
    queue:      document.getElementById('omQueue'),
    orderNo:    document.getElementById('omOrderNo'),
    status:     document.getElementById('omStatus'),
    branch:     document.getElementById('omBranch'),
    source:     document.getElementById('omSource'),
    method:     document.getElementById('omMethod'),
    payment:    document.getElementById('omPayment'),
    created:    document.getElementById('omCreated'),
    pickup:     document.getElementById('omPickup'),
    customer:   document.getElementById('omCustomer'),
    contact:    document.getElementById('omContact'),
    voucher:    document.getElementById('omVoucher'),
    points:     document.getElementById('omPoints'),
    note:       document.getElementById('omNote'),
    items:      document.getElementById('omItems'),
    summary:    document.getElementById('omSummary'),
    btnPrint:   document.getElementById('btnPrint'),
    btnStart:   document.getElementById('btnStart'),
    btnReady:   document.getElementById('btnReady'),
    btnComplete:document.getElementById('btnComplete'),
  };
  const bsModal = new bootstrap.Modal(om.el, { backdrop: 'static' });

  // ---- State ----
  let soundEnabled = true;
  let audioCtx = null; // for tiny UI beeps only
  let timer = null;
  let firstLoadDone = false;
  let prevStatus = new Map(); // id -> status (lowercase)
  let lastRingAt = 0;

  // Keep the last-loaded detail for print/actions
  let LAST_DETAIL = null;

  // ===== Ai-CHA Voice (Web Speech API) =====
  let voiceEnabled = true;
  let aiVoice = null;
  let voicesReady = false;

  function initVoice(){
    if (!('speechSynthesis' in window)) return;
    const pick = () => {
      const list = window.speechSynthesis.getVoices() || [];
      if (!list.length) { voicesReady = false; return; }
      voicesReady = true;
      const by = (fn) => list.find(fn);
      aiVoice =
        by(v => /en-MY|ms-MY/i.test(v.lang)) ||
        by(v => /en-GB/i.test(v.lang)) ||
        by(v => /en-US/i.test(v.lang)) ||
        by(v => /^en/i.test(v.lang)) ||
        list[0];
    };
    pick();
    window.speechSynthesis.onvoiceschanged = pick;
  }

  function speakAiCha(text, opts = {}){
    if (!voiceEnabled || !('speechSynthesis' in window)) return;
    if (!voicesReady) initVoice();
    const u = new SpeechSynthesisUtterance(text);
    if (aiVoice) u.voice = aiVoice;
    u.lang  = (aiVoice && aiVoice.lang) ? aiVoice.lang : 'en-GB';
    u.rate  = opts.rate  ?? 1.0;
    u.pitch = opts.pitch ?? 1.03;
    u.volume= opts.volume?? 1.0;

    const qLen = window.speechSynthesis.pending + window.speechSynthesis.speaking + window.speechSynthesis.paused;
    if (qLen > 6) window.speechSynthesis.cancel();
    try { window.speechSynthesis.speak(u); } catch(e) {}
  }

  function sayNewConfirmed(o){
    const q = (o.queue || '').toString().trim();
    const total = Number(o.total_rm || 0).toFixed(2).replace(/\.00$/, '');
    const branch = (o.branch_name || '').toString().trim();
    const parts = [];
    parts.push('New order confirmed.');
    if (q) parts.push('Queue ' + q + '.');
    if (branch) parts.push('Branch ' + branch + '.');
    parts.push('Total ' + total + ' ringgit');
    speakAiCha(parts.join(' '), { rate: 1.0 });
  }

  // ---- Tiny UI beep for toggle feedback ----
  function ensureAudioCtx(){
    try{
      if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
      if (audioCtx.state === 'suspended') audioCtx.resume();
    }catch(e){}
  }
  function beepShort(freq=880, duration=140){
    if (!soundEnabled) return;
    ensureAudioCtx();
    if (!audioCtx) return;
    const osc = audioCtx.createOscillator();
    const gain = audioCtx.createGain();
    osc.type = 'sine';
    osc.frequency.value = freq;
    gain.gain.value = 0.0001;
    osc.connect(gain).connect(audioCtx.destination);
    const t = audioCtx.currentTime;
    gain.gain.exponentialRampToValueAtTime(0.18, t + 0.02);
    gain.gain.exponentialRampToValueAtTime(0.0001, t + duration/1000);
    osc.start(t);
    osc.stop(t + duration/1000 + 0.02);
  }

  // ---- Use your 3s ringtone file ----
  function ring3s() {
    if (!soundEnabled || !notiEl) return;
    const now = performance.now();
    if (now - lastRingAt < 2500) return;
    lastRingAt = now;
    try {
      notiEl.currentTime = 0;
      notiEl.volume = 1.0;
      const p = notiEl.play();
      if (p && typeof p.catch === 'function') p.catch(()=>{});
    } catch(e) {}
  }

  // ---- Utilities ----
  const esc = (s) => (s ?? '').toString()
    .replaceAll('&','&amp;').replaceAll('<','&lt;')
    .replaceAll('>','&gt;').replaceAll('"','&quot;')
    .replaceAll("'",'&#039;');

  const fmtRM = (n) => (parseFloat(n||0)).toFixed(2);
  const isNewCard = (created_ts) => {
    const now = Math.floor(Date.now()/1000);
    return created_ts && (now - created_ts) <= 90;
  };

  function pill(text){ return `<span class="od-pill">${esc(text)}</span>`; }
  
  function cleanName(s){
  // extra defense: strip a leading code like "[X1] " or "X1 - "
  return (s||'')
    .replace(/^\s*(?:\[[^\]]+\]|[A-Z0-9]{1,6}(?:-[A-Z0-9]{1,6})?)\s*(?:[-:–]\s*|\]\s*)/u, '')
    .replace(/\s*\(ID[:#]?\s*\d+\)\s*$/i, '')
    .trim();
}


  // ---- Render a single order card ----
  function cardHtml(o){
    const queue = esc(o.queue || '-');
    const ono   = esc(o.order_no || '');
    const cust  = esc(o.customer_name || 'Walk-in');
    const br    = esc(o.branch_name || '-');
    const tot   = fmtRM(o.total_rm || 0);
    const meth  = esc(o.method || '-');
    const pay   = esc(o.payment || '-');
    const when  = esc(o.created_at || '-');

    let actions = '';
    const st = (o.status||'').toLowerCase();
    if (st === 'preparing') {
      actions = `<button class="kbtn kbtn-info act" data-id="${o.id}" data-next="ready">
                   <i class="bi bi-check2-square me-1"></i> Mark Ready
                 </button>`;
    } else if (st === 'ready') {
      actions = `<button class="kbtn kbtn-dark act" data-id="${o.id}" data-next="completed">
                   <i class="bi bi-flag me-1"></i> Complete
                 </button>`;
    } else {
      actions = `<button class="kbtn kbtn-warn act" data-id="${o.id}" data-next="preparing">
                   <i class="bi bi-fire me-1"></i> Start Preparing
                 </button>`;
    }

    const newCls = isNewCard(o.created_ts) ? ' is-new' : '';

    return `
      <div class="kb-card${newCls}" data-id="${o.id}">
        <div class="row1">
          <div class="queue">${queue || '&nbsp;'}</div>
          <div class="meta">
            <div class="ono">#${ono}</div>
            <div class="sub">RM ${tot} • ${meth} • ${pay}</div>
            <div class="sub">Branch: ${br} • ${when}</div>
            <div class="sub">Customer: ${cust}</div>
          </div>
        </div>
        <div class="actions">
          ${actions}
        </div>
      </div>`;
  }

  // ---- Load + render board ----
  async function loadBoard(){
    try{
      const r = await fetch('<?= site_url('kitchen/orders/list') ?>', { credentials:'same-origin', cache:'no-store' });
      const j = await r.json();
      rotateCsrf(j);
      if (!j.ok) throw new Error(j.error || 'Failed to load');

      const rows = Array.isArray(j.rows) ? j.rows : [];

      const confirmRows   = rows.filter(x => ['pending','confirmed'].includes((x.status||'').toLowerCase()));
      const preparingRows = rows.filter(x => (x.status||'').toLowerCase() === 'preparing');
      const readyRows     = rows.filter(x => (x.status||'').toLowerCase() === 'ready');

      colConfirm.innerHTML   = confirmRows.map(cardHtml).join('') || '<div class="muted small px-2">No orders.</div>';
      colPreparing.innerHTML = preparingRows.map(cardHtml).join('') || '<div class="muted small px-2">No orders.</div>';
      colReady.innerHTML     = readyRows.map(cardHtml).join('') || '<div class="muted small px-2">No orders.</div>';

      countConfirm.textContent   = confirmRows.length;
      countPreparing.textContent = preparingRows.length;
      countReady.textContent     = readyRows.length;

      const curStatus = new Map(rows.map(r => [String(r.id), (r.status||'').toLowerCase()]));

      // Detect new confirmed orders
      if (firstLoadDone) {
        const newConfirmed = rows.filter(r => {
          const id = String(r.id);
          const nowSt = (r.status||'').toLowerCase();
          const wasSt = prevStatus.get(id);
          return nowSt === 'confirmed' && wasSt !== 'confirmed';
        });

        if (newConfirmed.length) {
          ring3s(); // play your noti.wav
          if (newConfirmed.length > 3) {
            speakAiCha(`Ai-CHA: ${newConfirmed.length} new orders confirmed.`, { rate: 1.0 });
          }
          newConfirmed.slice(0, 5).forEach(sayNewConfirmed);
        }
      }

      prevStatus = curStatus;
      firstLoadDone = true;

    }catch(e){
      console.error(e);
    }
  }

  // ---- Status update ----
  async function postStatus(id, next){
    const { name, hash } = getCsrf();
    const fd = new URLSearchParams();
    fd.append('status', next);
    fd.append(name, hash);

    const headers = {
      'Accept': 'application/json',
      'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
      'X-Requested-With': 'XMLHttpRequest'
    };
    headers['<?= esc(config('Security')->csrfHeaderName ?? 'X-CSRF-TOKEN') ?>'] = hash;

    const resp = await fetch('<?= site_url('kitchen/orders/update-status') ?>/' + id, {
      method: 'POST',
      body: fd,
      headers,
      credentials: 'same-origin'
    });

    const text = await resp.text();
    let j = null; try { j = JSON.parse(text); } catch {}
    rotateCsrf(j);

    if (!resp.ok || !(j && j.ok)) {
      const msg = (j && j.error) ? j.error : `HTTP ${resp.status}`;
      throw new Error(msg);
    }
  }

  // ---- Fetch details ----
  async function fetchDetail(id){
    const r = await fetch('<?= site_url('kitchen/orders/detail') ?>/' + id, { credentials:'same-origin', cache:'no-store' });
    const j = await r.json();
    rotateCsrf(j);
    if (!j.ok) throw new Error(j.error || 'Failed to load order');
    return j;
  }

  function renderDetail(d){
    LAST_DETAIL = d;

    // Header bits
    om.queue.textContent   = d.queue || '';
    om.orderNo.textContent = d.order_no ? ('#'+d.order_no) : '';
    om.status.textContent  = d.status ? ('['+d.status.toUpperCase()+']') : '';

    om.branch.textContent  = 'Branch: ' + (d.branch_name || '-');
    om.source.textContent  = 'Source: ' + (d.source || '-');
    om.method.textContent  = 'Method: ' + (d.payment_method || '-');
    om.payment.textContent = 'Payment: ' + (d.payment_status || '-');

    om.created.textContent = d.created_at || '-';
    om.pickup.textContent  = d.pickup_label || (d.pickup_at || '-');
    om.customer.textContent= d.customer_name || 'Walk-in';
    om.contact.textContent = [d.pickup_name, d.pickup_phone].filter(Boolean).join(' / ') || '-';

    // Optional badges
    if (d.voucher_code || d.voucher_name) {
      om.voucher.style.display = '';
      om.voucher.textContent = 'Voucher: ' + (d.voucher_code || d.voucher_name);
    } else om.voucher.style.display = 'none';

    if (typeof d.points_spent !== 'undefined' || typeof d.points_awarded !== 'undefined') {
      om.points.style.display = '';
      const spent = d.points_spent ? (`-${d.points_spent} pts`) : '';
      const got   = d.points_awarded ? (`+${d.points_awarded} pts`) : '';
      om.points.textContent = 'Points: ' + [spent,got].filter(Boolean).join(' ');
    } else om.points.style.display = 'none';

    if (d.note) {
      om.note.style.display = '';
      om.note.textContent = 'Note: ' + d.note;
    } else om.note.style.display = 'none';

    // Items
    om.items.innerHTML = (d.items || []).map(it => {
  const opts = [];
  if (it.size)  opts.push(pill(it.size));
  if (it.sugar) opts.push(pill(it.sugar));
  (it.toppings || []).forEach(t => opts.push(pill(t)));
  const note = it.note ? `<div class="od-note"><i class="bi bi-chat-left-text me-1"></i>${esc(it.note)}</div>` : '';
  return `
    <div class="od-item">
      <div class="line1">
        <div>${esc(it.qty)} × ${esc(cleanName(it.name))}</div>
      </div>
      <div class="line2">${opts.join('')}</div>
      ${note}
    </div>`;
}).join('') || '<div class="small text-muted">No items</div>';


    // Summary
    const rows = [];
    const addRow = (label, val, cls='') => rows.push(
      `<div class="row ${cls}">
         <div>${label}</div>
         <div>RM ${fmtRM(val)}</div>
       </div>`
    );

    if (typeof d.subtotal_rm !== 'undefined') addRow('Items Subtotal', d.subtotal_rm);
    if (d.packaging_fee_rm)                   addRow('Packaging Fee', d.packaging_fee_rm);
    if (d.discount_rm)                        addRow('Discount', -Math.abs(d.discount_rm));
    if (typeof d.rounding_rm !== 'undefined' && d.rounding_rm !== 0) addRow('Rounding', d.rounding_rm);
    addRow('Total', d.total_rm, 'total');

    om.summary.innerHTML = rows.join('');

    // Footer action buttons
    om.btnStart.style.display    = (d.status === 'pending' || d.status === 'confirmed') ? '' : 'none';
    om.btnReady.style.display    = (d.status === 'preparing') ? '' : 'none';
    om.btnComplete.style.display = (d.status === 'ready') ? '' : 'none';
    om.btnStart.dataset.id = om.btnReady.dataset.id = om.btnComplete.dataset.id = d.id;
  }

  // ---- Print chit ----
  function printChit(d){
    const w = window.open('', '_blank', 'width=420,height=600');
    if (!w) return;
    const itemsHtml = (d.items||[]).map(it=>{
      const optBits = [];
      if (it.size) optBits.push(it.size);
      if (it.sugar) optBits.push(it.sugar);
      (it.toppings||[]).forEach(t=>optBits.push(t));
      const opts = optBits.length ? ` <small>(${esc(optBits.join(', '))})</small>` : '';
      const note = it.note ? `<div style="margin:.15rem 0 0 .5rem;font-size:.8rem;color:#080;">• ${esc(it.note)}</div>` : '';
      return `<div>
        <div><strong>${esc(it.qty)} × ${esc(it.name)}</strong>${opts}</div>
        ${note}
      </div>`;
    }).join('');

    const html = `
      <html>
        <head>
          <meta charset="utf-8">
          <title>Order ${d.order_no || ''}</title>
          <style>
            body{ font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; font-size:12px; }
            .head{ text-align:center; margin-bottom:.5rem; }
            .row{ display:flex; justify-content:space-between; }
            hr{ border:0; border-top:1px dashed #000; margin:.5rem 0; }
          </style>
        </head>
        <body onload="window.print(); setTimeout(()=>window.close(), 300);">
          <div class="head">
            <div><strong><?= esc(site_url()) ?></strong></div>
            <div>Branch: ${esc(d.branch_name || '-')}</div>
          </div>
          <div class="row"><div>Queue</div><div><strong>${esc(d.queue||'-')}</strong></div></div>
          <div class="row"><div>Order</div><div>#${esc(d.order_no||'-')}</div></div>
          <div class="row"><div>Created</div><div>${esc(d.created_at||'-')}</div></div>
          <div class="row"><div>Pickup</div><div>${esc(d.pickup_label || d.pickup_at || '-')}</div></div>
          <hr>
          ${itemsHtml}
          <hr>
          <div class="row"><div>Subtotal</div><div>RM ${fmtRM(d.subtotal_rm||0)}</div></div>
          ${d.packaging_fee_rm ? `<div class="row"><div>Packaging</div><div>RM ${fmtRM(d.packaging_fee_rm)}</div></div>`:''}
          ${d.discount_rm ? `<div class="row"><div>Discount</div><div>- RM ${fmtRM(Math.abs(d.discount_rm))}</div></div>`:''}
          ${(typeof d.rounding_rm!=='undefined' && d.rounding_rm!==0) ? `<div class="row"><div>Rounding</div><div>RM ${fmtRM(d.rounding_rm)}</div></div>`:''}
          <div class="row"><div><strong>Total</strong></div><div><strong>RM ${fmtRM(d.total_rm||0)}</strong></div></div>
          <hr>
          <div>Method: ${esc(d.payment_method||'-')} • ${esc(d.payment_status||'-')}</div>
          <div>Customer: ${esc(d.customer_name||'Walk-in')}</div>
          <div>Contact: ${esc([d.pickup_name,d.pickup_phone].filter(Boolean).join(' / ')||'-')}</div>
        </body>
      </html>`;
    w.document.write(html);
    w.document.close();
  }

  // ---- Events ----
  document.getElementById('btnRefresh').addEventListener('click', () => {
    try { notiEl.play().then(()=>{ notiEl.pause(); notiEl.currentTime = 0; }).catch(()=>{}); } catch(e) {}
    ensureAudioCtx();
    initVoice();
    loadBoard();
  });

  btnSound.addEventListener('click', () => {
    soundEnabled = !soundEnabled;
    soundState.textContent = soundEnabled ? 'On' : 'Off';
    btnSound.setAttribute('aria-pressed', soundEnabled ? 'true' : 'false');
    if (soundEnabled) { ensureAudioCtx(); beepShort(880, 140); }
  });

  btnVoice.addEventListener('click', () => {
    voiceEnabled = !voiceEnabled;
    voiceState.textContent = voiceEnabled ? 'On' : 'Off';
    btnVoice.setAttribute('aria-pressed', voiceEnabled ? 'true' : 'false');
    if (voiceEnabled) { initVoice(); speakAiCha('Ai-CHA online.', { rate: 1.0 }); }
    else if ('speechSynthesis' in window) window.speechSynthesis.cancel();
  });

  // Delegated click for action buttons (with queue-aware voice lines)
  document.addEventListener('click', async (ev) => {
    const act = ev.target.closest('.act');
    if (act) {
      const id   = act.dataset.id;
      const next = act.dataset.next;

      const card        = act.closest('.kb-card');
      const queueText   = card?.querySelector('.queue')?.textContent?.trim() || '';
      const orderNoText = (card?.querySelector('.ono')?.textContent || '').replace(/^#/, '').trim();
      const refText     = queueText ? `Queue ${queueText}` : (orderNoText ? `Order ${orderNoText}` : 'Order');

      if (next === 'completed' && !confirm(`Mark this ${refText} as COMPLETED?`)) return;

      act.disabled = true;
      try {
        await postStatus(id, next);
        await loadBoard();
        if (next === 'ready')     speakAiCha(`Order number for ${refText} marked ready. Please take your orders.`, { rate: 1.0 });
        if (next === 'completed') speakAiCha(`Order number for ${refText} completed.Thank you`,     { rate: 1.0 });
      } catch (e) {
        alert('Update failed: ' + e.message);
      } finally {
        act.disabled = false;
      }
      return;
    }

    // Card click (open details), but ignore clicks inside actions area
    const card = ev.target.closest('.kb-card');
    if (card && !ev.target.closest('.actions')) {
      try{
        const id = card.getAttribute('data-id');
        const d  = await fetchDetail(id);
        renderDetail(d);
        bsModal.show();
      }catch(e){
        alert('Failed to load details: ' + (e?.message || e));
      }
    }
  });

  // Footer action buttons in modal
  om.btnStart.addEventListener('click', async ()=>{
    try{
      await postStatus(om.btnStart.dataset.id, 'preparing');
      await loadBoard();
      bsModal.hide();
    }catch(e){ alert('Update failed: ' + e.message); }
  });
  om.btnReady.addEventListener('click', async ()=>{
    try{
      await postStatus(om.btnReady.dataset.id, 'ready');
      await loadBoard();
      bsModal.hide();
      if (LAST_DETAIL?.queue) speakAiCha(`Queue ${LAST_DETAIL.queue} is ready for pickup.`, { rate: 1.0 });
    }catch(e){ alert('Update failed: ' + e.message); }
  });
  om.btnComplete.addEventListener('click', async ()=>{
    try{
      if (!confirm('Complete this order?')) return;
      await postStatus(om.btnComplete.dataset.id, 'completed');
      await loadBoard();
      bsModal.hide();
    }catch(e){ alert('Update failed: ' + e.message); }
  });

  om.btnPrint.addEventListener('click', ()=> { if (LAST_DETAIL) printChit(LAST_DETAIL); });

  // Auto-refresh every 5s
  function startTimer(){
    if (timer) clearInterval(timer);
    timer = setInterval(loadBoard, 5000);
  }
  startTimer();

  document.getElementById('autoRefresh').addEventListener('change', function(){
    if (this.checked) startTimer();
    else if (timer) clearInterval(timer);
  });

  // Initial load
  initVoice();
  loadBoard();
})();
</script>

<?= $this->include('layouts/footer') ?>
