<?= $this->include('layouts/header') ?> 
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/form.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/table.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/counter/order.css') ?>">

<style>
/* scan area tiny tweaks just for this page */
.scan-wrap{border:1px dashed #ddd;border-radius:10px;padding:8px;background:#fff}
.scan-wrap video{width:100%;border-radius:8px}
</style>

<div class="main-content">
  <div class="container-fluid mt-3 mb-4">
    <h3 class="fw-semibold mb-3">New Counter Order</h3>

    <?php if (session()->getFlashdata('error')): ?>
      <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
    <?php elseif (session()->getFlashdata('success')): ?>
      <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
    <?php endif; ?>

    <div class="order-layout">
      <!-- CART / MEMBER (left ~40%) -->
      <div class="order-left">
        <!-- Membership -->
        <div class="card p-3 mb-3">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <div class="form-section-title mb-0">Membership</div>
            <div>
              <button id="btnOpenScanner" type="button" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-qr-code-scan"></i> Scan
              </button>
              <button id="btnCloseScanner" type="button" class="btn btn-outline-secondary btn-sm d-none">Close</button>
            </div>
          </div>

          <div class="row g-2 align-items-end">
            <div class="col-7">
              <label class="form-label">Display Code</label>
              <input id="memberCode" type="text" class="form-control" placeholder="Enter code (e.g. K3N8KNPT)">
            </div>
            <div class="col-5">
              <button id="btnLookup" type="button" class="btn btn-brand w-100">
                <i class="bi bi-search"></i> Lookup
              </button>
            </div>
          </div>

          <div class="mt-2 small text-muted" id="membershipInfo">No member selected.</div>

          <!-- Camera area -->
          <div id="scanWrap" class="scan-wrap d-none">
            <video id="video" muted playsinline></video>
            <canvas id="canvas" class="d-none"></canvas>
            <div class="small text-muted mt-1">
              Point the camera at the QR (token encoded). Autofocus will try to read continuously.
            </div>
          </div>
        </div>

        <!-- Vouchers -->
        <div class="card p-3 mb-3">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="form-section-title mb-0">Vouchers</div>
            <div class="d-flex align-items-center gap-2">
              <div class="small text-muted" id="pointsInfo"></div>
              <button id="btnClearVoucher" type="button" class="btn btn-outline-danger btn-sm d-none">
                Unuse
              </button>
            </div>
          </div>

          <div id="voucherList" class="voucher-list small text-muted">
            Select a member to load vouchers.
          </div>
        </div>

        <!-- Cart -->
        <div class="card p-3">
          <div class="form-section-title mb-2">Cart</div>
          <div id="cartEmpty" class="text-muted">Cart is empty.</div>
          <div id="cartTableWrap" class="table-responsive d-none">
            <table class="table table-sm align-middle">
              <thead>
                <tr>
                  <th>Item</th>
                  <th class="text-end">Price</th>
                  <th class="text-center">Qty</th>
                  <th class="text-end">Line</th>
                  <th></th>
                </tr>
              </thead>
              <tbody id="cartBody"></tbody>
            </table>
          </div>

          <div class="mt-2">
            <div class="d-flex justify-content-between"><div>Subtotal</div><div id="subtotalRM">RM 0.00</div></div>
            <div class="d-flex justify-content-between"><div>Discount</div><div id="discountRM">RM 0.00</div></div>
            <div class="d-flex justify-content-between fw-semibold"><div>Total</div><div id="totalRM">RM 0.00</div></div>
            <div class="d-flex justify-content-between fw-semibold"><div>Rounded Total (0.05)</div><div id="roundedRM">RM 0.00</div></div>
            <div class="d-flex justify-content-between"><div>Change</div><div id="changeRM">RM 0.00</div></div>
          </div>

          <div class="row g-2 mt-2">
            <div class="col-6">
              <label class="form-label">Payment</label>
              <select id="paymentMethod" class="form-select" disabled>
                <option value="cash" selected>Cash / Walk-in</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label">Amount Paid (RM)</label>
              <input id="amountPaid" type="number" step="0.05" min="0" class="form-control" placeholder="0.00">
            </div>
          </div>

          <div class="row g-2 mt-2">
            <div class="col-6">
              <label class="form-label">Pick-up Name</label>
              <input id="pickupName" type="text" class="form-control" placeholder="(optional)">
            </div>
            <div class="col-6">
              <label class="form-label">Pick-up Phone</label>
              <input id="pickupPhone" type="tel" class="form-control" placeholder="(optional)">
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2 mt-3">
            <button id="btnClear" type="button" class="btn btn-outline-secondary">Clear</button>
            <button id="btnSave" type="button" class="btn btn-submit">
              <i class="bi bi-check2-circle"></i> Confirm & Save
            </button>
          </div>
        </div>
      </div>

      <!-- MENUS (right ~60%)) -->
      <div class="order-right">
        <!-- Category buttons -->
        <div class="catbar mb-3" id="catBar">
          <button class="btn btn-cat active" data-cat="all">All</button>
          <?php foreach ($categories as $c): ?>
            <button class="btn btn-cat" data-cat="<?= (int)$c['id'] ?>"><?= esc($c['name']) ?></button>
          <?php endforeach; ?>
        </div>

        <div class="menu-grid" id="menuGrid">
          <?php foreach ($menus as $m): ?>
            <div class="menu-card" data-cat="<?= (int)$m['category_id'] ?>"
                 data-id="<?= (int)$m['id'] ?>"
                 data-name="<?= esc($m['name']) ?>"
                 data-price="<?= (float)$m['price'] ?>">
              <div class="img-wrap">
                <?php if (!empty($m['image_path'])): ?>
                  <img src="<?= base_url($m['image_path']) ?>" alt="<?= esc($m['name']) ?>">
                <?php else: ?>
                  <div class="img-ph">No Image</div>
                <?php endif; ?>
              </div>
              <div class="menu-info">
                <div class="menu-name"><?= esc($m['name']) ?></div>
                <div class="menu-price">RM <?= number_format((float)$m['price'], 2) ?></div>
              </div>

              <button class="btn btn-outline-secondary btn-sm btnCustomize" type="button">
                <i class="bi bi-sliders"></i> Customize
              </button>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- hidden form used to submit -->
    <form id="orderForm" action="<?= site_url('counter/orders/store') ?>" method="post" class="d-none">
      <?= csrf_field() ?>
      <input type="hidden" name="user_id" id="f_user_id">
      <input type="hidden" name="voucher_id" id="f_voucher_id">
      <input type="hidden" name="voucher_claim_id" id="f_voucher_claim_id">
      <input type="hidden" name="voucher_type" id="f_voucher_type">
      <input type="hidden" name="voucher_amount_rm" id="f_voucher_amount_rm">
      <input type="hidden" name="voucher_percent_off" id="f_voucher_percent_off">
      <input type="hidden" name="amount_paid_rm" id="f_amount_paid_rm">
      <input type="hidden" name="cart_json" id="f_cart_json">
      <input type="hidden" name="points_to_redeem" id="f_points_to_redeem">
      <input type="hidden" name="pickup_name" id="f_pickup_name">
      <input type="hidden" name="pickup_phone" id="f_pickup_phone">
    </form>
  </div>
</div>

<!-- ===== Customize Modal HTML ===== -->
<div id="custModal" class="cmodal" aria-hidden="true">
  <div class="cm-backdrop" data-close></div>
  <div class="cm-panel" role="dialog" aria-modal="true" aria-labelledby="cmTitle">
    <div class="cm-head">
      <div class="cm-title" id="cmTitle">Customize</div>
      <button type="button" class="btn-close-x" title="Close" data-close>&times;</button>
    </div>
    <div class="cm-body" id="cmBody">
      <div class="small text-muted" data-state="loading">Loading options…</div>
    </div>
    <div class="cm-foot">
      <button type="button" class="btn btn-outline-secondary" data-close>Close</button>
      <button type="button" class="btn btn-brand" id="cmAddBtn">Add to Cart</button>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
<script>
(() => {
  const catBar   = document.getElementById('catBar');
  const menuGrid = document.getElementById('menuGrid');
  const cartBody = document.getElementById('cartBody');
  const cartEmpty= document.getElementById('cartEmpty');
  const cartWrap = document.getElementById('cartTableWrap');

  const subtotalRM = document.getElementById('subtotalRM');
  const discountRM = document.getElementById('discountRM');
  const totalRM    = document.getElementById('totalRM');
  const roundedRM  = document.getElementById('roundedRM');
  const changeRM   = document.getElementById('changeRM');
  const amountPaid = document.getElementById('amountPaid');

  const voucherList = document.getElementById('voucherList');
  const pointsInfo  = document.getElementById('pointsInfo');
  const membershipInfo = document.getElementById('membershipInfo');

  const fUserId   = document.getElementById('f_user_id');
  const fVid      = document.getElementById('f_voucher_id');
  const fVcid     = document.getElementById('f_voucher_claim_id');
  const fVtype    = document.getElementById('f_voucher_type');
  const fVamount  = document.getElementById('f_voucher_amount_rm');
  const fVpercent = document.getElementById('f_voucher_percent_off');
  const fPaid     = document.getElementById('f_amount_paid_rm');
  const fCart     = document.getElementById('f_cart_json');

  const fRedeem   = document.getElementById('f_points_to_redeem');
  const fPickName = document.getElementById('f_pickup_name');
  const fPickPhone= document.getElementById('f_pickup_phone');

  const pickupName = document.getElementById('pickupName');
  const pickupPhone= document.getElementById('pickupPhone');
  const redeemPts  = document.getElementById('redeemPts');

  const btnClearVoucher = document.getElementById('btnClearVoucher');

  /* ===== Modal refs ===== */
  const modal   = document.getElementById('custModal');
  const cmBody  = document.getElementById('cmBody');
  const cmTitle = document.getElementById('cmTitle');
  const cmAdd   = document.getElementById('cmAddBtn');

  let cart = [];
  let selectedVoucher = null;
  let member = null;

  const fmt = n => 'RM ' + (Number(n).toFixed(2));
  function escapeHtml(s){ return String(s||'').replace(/[&<>"']/g, m=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;' }[m])); }

  /* ===== Modal helpers ===== */
  function openModal(){
    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
    modal.setAttribute('aria-hidden','false');
  }
  function closeModal(){
    modal.classList.remove('open');
    document.body.style.overflow = '';
    modal.setAttribute('aria-hidden','true');
  }
  modal.addEventListener('click', (e)=>{
    if (e.target.closest('[data-close]')) closeModal();
  });
  window.addEventListener('keydown', (e)=>{ if (e.key === 'Escape' && modal.classList.contains('open')) closeModal(); });

  /* ===== Totals / vouchers ===== */
  const computeTotals = () => {
    const freeCounts = {}; const freeRows = [];
    if (selectedVoucher && selectedVoucher.type === 'menu') {
      const wantFree = Number(selectedVoucher.menu_free_qty || 0);
      const eligibleIds = Array.isArray(selectedVoucher.menu_ids)
        ? selectedVoucher.menu_ids.map(n => Number(n)).filter(n => !isNaN(n))
        : [];
      if (wantFree > 0 && eligibleIds.length > 0) {
        let remaining = wantFree;
        cart.forEach((it, idx) => {
          if (remaining <= 0) return;
          if (!eligibleIds.includes(Number(it.menu_id))) return;
          const qty  = Number(it.qty);
          const give = Math.min(qty, remaining);
          if (give > 0) {
            freeCounts[idx] = (freeCounts[idx] || 0) + give;
            for (let i=0;i<give;i++) freeRows.push({ name: it.name });
            remaining -= give;
          }
        });
      }
    }
    let subtotal = 0;
    cart.forEach(it => { subtotal += Number(it.price) * Number(it.qty); });
    subtotal = Math.round(subtotal * 100) / 100;

    let discount = 0;
    if (selectedVoucher) {
      if (selectedVoucher.type === 'amount'  && Number(selectedVoucher.amount_rm)  > 0) discount = Math.min(subtotal, Number(selectedVoucher.amount_rm));
      if (selectedVoucher.type === 'percent' && Number(selectedVoucher.percent_off) > 0) discount = subtotal * (Number(selectedVoucher.percent_off) / 100);
      if (selectedVoucher.type === 'menu') {
        for (const [idx, freeQty] of Object.entries(freeCounts)) {
          const i = Number(idx), give = Number(freeQty);
          const basePerItem = Number(cart[i].base_component || 0);
          discount += basePerItem * give;
        }
      }
    }
    discount = Math.round(discount * 100) / 100;
    const total   = Math.max(0, Math.round((subtotal - discount) * 100) / 100);
    const rounded = Math.round(total * 20) / 20;
    return { subtotal, discount, total, rounded, freeCounts, freeRows };
  };

  function updateVoucherClearBtn() {
    if (selectedVoucher) btnClearVoucher.classList.remove('d-none');
    else btnClearVoucher.classList.add('d-none');
  }
  function clearVoucher() {
    selectedVoucher = null;
    fVid.value = ''; fVcid.value = ''; fVtype.value=''; fVamount.value=''; fVpercent.value='';
    updateVoucherClearBtn(); loadVouchers(); renderCart(); recalc();
  }
  btnClearVoucher.addEventListener('click', clearVoucher);

  const recalc = () => {
    const { subtotal, discount, total, rounded } = computeTotals();
    subtotalRM.textContent = fmt(subtotal);
    discountRM.textContent = fmt(discount);
    totalRM.textContent    = fmt(total);
    roundedRM.textContent  = fmt(rounded);
    if (!amountPaid.value) amountPaid.value = rounded.toFixed(2);
    amountPaid.min = rounded.toFixed(2);
    const paid = parseFloat(amountPaid.value || '0');
    const change = Math.max(0, Math.round((paid - rounded) * 100) / 100);
    changeRM.textContent = fmt(change);
  };

  const renderCart = () => {
    if (cart.length === 0) {
      cartWrap.classList.add('d-none'); cartEmpty.classList.remove('d-none');
      subtotalRM.textContent=fmt(0); discountRM.textContent=fmt(0);
      totalRM.textContent=fmt(0); roundedRM.textContent=fmt(0); changeRM.textContent=fmt(0);
      return;
    }
    cartWrap.classList.remove('d-none'); cartEmpty.classList.add('d-none');
    cartBody.innerHTML = '';
    const totals = computeTotals();
    const { freeCounts, freeRows, subtotal, discount, total, rounded } = totals;

    cart.forEach((it, idx) => {
      const price = Number(it.price), qty = Number(it.qty);
      const line = Math.round(price * qty * 100) / 100;
      const freeBase = Math.min(Number(freeCounts[idx] || 0), qty);
      const freeBadge = freeBase > 0 ? `<div class="small text-success">Free base: ${freeBase}</div>` : '';

      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>
          ${escapeHtml(it.name)}
          ${it.note ? '<div class="small text-muted">'+escapeHtml(it.note)+'</div>' : ''}
          ${freeBadge}
        </td>
        <td class="text-end">${fmt(price)}</td>
        <td class="text-center">
          <div class="qtybox">
            <button class="btn btn-sm btn-outline-secondary btnMinus" data-i="${idx}" type="button">-</button>
            <span class="mx-2">${qty}</span>
            <button class="btn btn-sm btn-outline-secondary btnPlus" data-i="${idx}" type="button">+</button>
          </div>
        </td>
        <td class="text-end">${fmt(line)}</td>
        <td class="text-end">
          <button class="btn btn-sm btn-outline-danger btnDel" data-i="${idx}" type="button">
            <i class="bi bi-x-lg"></i>
          </button>
        </td>`;
      cartBody.appendChild(tr);
    });

    if (selectedVoucher && selectedVoucher.type === 'menu' && freeRows.length > 0) {
      freeRows.forEach(fr => {
        const vtr = document.createElement('tr');
        vtr.innerHTML = `
          <td class="text-muted">Voucher (Free base): ${escapeHtml(fr.name)}</td>
          <td class="text-end text-muted">—</td>
          <td class="text-center text-muted">1</td>
          <td class="text-end text-muted">RM 0.00</td>
          <td></td>`;
        cartBody.appendChild(vtr);
      });
    }

    subtotalRM.textContent = fmt(subtotal);
    discountRM.textContent = fmt(discount);
    totalRM.textContent    = fmt(total);
    roundedRM.textContent  = fmt(rounded);
    if (!amountPaid.value) amountPaid.value = rounded.toFixed(2);
    amountPaid.min = rounded.toFixed(2);
    const paid = parseFloat(amountPaid.value || '0');
    const change = Math.max(0, Math.round((paid - rounded) * 100) / 100);
    changeRM.textContent = fmt(change);
  };

  const addToCart = (menu_id, name, price, qty=1, note=null, meta={}) => {
    cart.push({
      menu_id, name, price:Number(price), qty:Number(qty||1), note:note||null,
      size_id:  meta.size_id ?? null,
      sugar_id: meta.sugar_id ?? null,
      toppings: Array.isArray(meta.toppings) ? meta.toppings : [],
      base_component: Number(meta.base_component || 0),
      tops_component: Number(meta.tops_component || 0),
    });
    renderCart();
  };

  /* ===== Customize (modal) ===== */
  async function openCustomizeFor(card){
    const id        = Number(card.dataset.id);
    const name      = String(card.dataset.name || 'Item');
    const basePrice = Number(card.dataset.price || 0);

    cmTitle.textContent = 'Customize · ' + name;
    cmBody.innerHTML = `<div class="small text-muted" data-state="loading">Loading options…</div>`;
    modal.dataset.menuId = id;
    modal.dataset.menuName = name;
    modal.dataset.basePrice = String(basePrice);
    modal.dataset.loaded = '0';
    openModal();

    try {
      const res = await fetch('<?= site_url('counter/orders/options') ?>/'+id);
      const data = await res.json();

      const sizes  = Array.isArray(data.sizes)  ? data.sizes  : [];
      const sugars = Array.isArray(data.sugars) ? data.sugars : [];
      const tops   = Array.isArray(data.toppings) ? data.toppings : [];

      let html = '';

      // Size
      html += `<div class="cust-row"><div class="lbl">Size</div><div class="cust-opt" data-role="sizes">`;
      if (sizes.length){
        sizes.forEach((s,i)=>{
          const delta = Number(s.price_delta ?? 0);
          const label = (s.label ?? s.name ?? ('Option '+(i+1)));
          html += `<label class="cust-chip${i===0?' active':''}">
            <input type="radio" name="sz-${id}" value="${s.id}" data-delta="${delta}" data-label="${escapeHtml(label)}" ${i===0?'checked':''}>
            ${escapeHtml(label)}${delta?` (+RM ${delta.toFixed(2)})`:''}
          </label>`;
        });
      } else {
        html += `<span class="badge-na">No size options</span>`;
      }
      html += `</div></div>`;

      // Sugar
      html += `<div class="cust-row"><div class="lbl">Sugar</div><div class="cust-opt" data-role="sugars">`;
      if (sugars.length){
        sugars.forEach((s,i)=>{
          const label = s.label ?? s.name ?? ('Option '+(i+1));
          html += `<label class="cust-chip${i===0?' active':''}">
            <input type="radio" name="sg-${id}" value="${s.id}" data-label="${escapeHtml(label)}" ${i===0?'checked':''}>
            ${escapeHtml(label)}
          </label>`;
        });
      } else {
        html += `<span class="badge-na">No sugar options</span>`;
      }
      html += `</div></div>`;

      // Toppings
      html += `<div class="cust-row"><div class="lbl">Toppings</div><div class="cust-opt" data-role="toppings">`;
      if (tops.length){
        tops.forEach(t=>{
          const priceT = Number(t.price ?? 0);
          const label  = t.name ?? t.label ?? 'Topping';
          html += `<label class="cust-topping">
            <input type="checkbox" value="${t.id}" data-price="${priceT}" data-label="${escapeHtml(label)}">
            <span>${escapeHtml(label)}${priceT?` (+RM ${priceT.toFixed(2)})`:''}</span>
          </label>`;
        });
      } else {
        html += `<span class="badge-na">No toppings</span>`;
      }
      html += `</div></div>`;

      // Qty + Note + live price
      html += `<div class="cust-row">
        <div class="lbl">Quantity</div>
        <div class="cust-qty">
          <button type="button" class="btn btn-sm btn-outline-secondary btnQty" data-op="-">-</button>
          <input type="number" class="form-control" min="1" step="1" value="1" data-role="qty">
          <button type="button" class="btn btn-sm btn-outline-secondary btnQty" data-op="+">+</button>
          <div class="ms-auto small text-muted" data-role="pricePreview">Item: RM ${basePrice.toFixed(2)}</div>
        </div>
      </div>
      <div class="cust-row">
        <div class="lbl">Note</div>
        <div><input type="text" class="form-control" placeholder="(optional)" data-role="note"></div>
      </div>`;

      cmBody.innerHTML = html;
      modal.dataset.loaded = '1';
      modal.dataset.calcBaseComponent = String(basePrice);
      modal.dataset.calcTopsComponent = '0';
      modal.dataset.calcPrice = String(basePrice);

      hookModalInteractions();     // bind events
      updatePriceFromModal();      // initial price
    } catch(err){
      cmBody.innerHTML = `<div class="text-danger small">Failed to load options.</div>`;
    }
  }

  function hookModalInteractions(){
    cmBody.addEventListener('click', modalChipHandler, { once:true, capture:false });
    cmBody.addEventListener('change', modalChangeHandler);
    cmBody.addEventListener('click', qtyHandler);
    cmAdd.onclick = addFromModal;
  }

  function modalChipHandler(e){
    // delegate ONCE to allow toggling within modal
    cmBody.addEventListener('click', (ev)=>{
      const chip = ev.target.closest('.cust-chip');
      if (!chip) return;
      const wrap = chip.parentElement;
      wrap.querySelectorAll('.cust-chip').forEach(c=>c.classList.remove('active'));
      chip.classList.add('active');
      const r = chip.querySelector('input[type="radio"]'); if (r) r.checked = true;
      updatePriceFromModal();
    });
  }
  function modalChangeHandler(e){
    if (e.target.matches('[data-role="toppings"] input[type="checkbox"], [data-role="toppings"] input[type="checkbox"] *')) {
      updatePriceFromModal();
    }
  }
  function qtyHandler(e){
    const btn = e.target.closest('.btnQty'); if (!btn) return;
    const inp = cmBody.querySelector('[data-role="qty"]');
    let v = parseInt(inp.value || '1', 10);
    v = btn.dataset.op === '+' ? (v+1) : Math.max(1, v-1);
    inp.value = v;
  }

  function updatePriceFromModal(){
    const base = Number(modal.dataset.basePrice || 0);
    const sz = cmBody.querySelector('input[name^="sz-"]:checked');
    const delta = sz ? Number(sz.dataset.delta || 0) : 0;
    let tops = 0;
    cmBody.querySelectorAll('[data-role="toppings"] input[type="checkbox"]:checked').forEach(c => tops += Number(c.dataset.price || 0));
    const perItem = Math.round((base + delta + tops) * 100) / 100;
    modal.dataset.calcPrice = String(perItem);
    modal.dataset.calcBaseComponent = String(Math.round((base + delta) * 100) / 100);
    modal.dataset.calcTopsComponent = String(Math.round(tops * 100) / 100);
    const preview = cmBody.querySelector('[data-role="pricePreview"]');
    if (preview) preview.textContent = 'Item: RM ' + perItem.toFixed(2);
  }

  function addFromModal(){
    const id   = Number(modal.dataset.menuId);
    const name = String(modal.dataset.menuName || 'Item');
    const qty  = Math.max(1, parseInt(cmBody.querySelector('[data-role="qty"]')?.value || '1',10));
    const note = cmBody.querySelector('[data-role="note"]')?.value.trim() || null;

    let display = name;

    const sz = cmBody.querySelector('input[name^="sz-"]:checked');
    const size_id    = sz ? Number(sz.value) : null;
    const size_label = sz && sz.dataset.label ? String(sz.dataset.label) : null;
    if (size_label) display += ' (' + size_label + ')';

    const sg = cmBody.querySelector('input[name^="sg-"]:checked');
    const sugar_id    = sg ? Number(sg.value) : null;
    const sugar_label = sg && sg.dataset.label ? String(sg.dataset.label) : null;
    if (sugar_label) display += ' • ' + sugar_label;

    const toppings = []; const toppingNames = [];
    cmBody.querySelectorAll('[data-role="toppings"] input[type="checkbox"]:checked').forEach(c=>{
      const tid = Number(c.value);
      if (!isNaN(tid) && tid > 0) {
        toppings.push({ topping_id: tid, qty: 1 });
        if (c.dataset.label) toppingNames.push(c.dataset.label);
      }
    });
    if (toppingNames.length) display += ' • +' + toppingNames.join(', ');

    const price = Number(modal.dataset.calcPrice || modal.dataset.basePrice || 0);
    const base_component = Number(modal.dataset.calcBaseComponent || 0);
    const tops_component = Number(modal.dataset.calcTopsComponent || 0);

    addToCart(id, display, price, qty, note, { size_id, sugar_id, toppings, base_component, tops_component });
    closeModal();
  }

  // Open modal from card
  menuGrid.addEventListener('click', async (e)=>{
    const btn = e.target.closest('.btnCustomize'); if (!btn) return;
    const card = btn.closest('.menu-card');
    openCustomizeFor(card);
  });

  // qty / delete in cart
  cartBody.addEventListener('click', e => {
    if (e.target.closest('.btnMinus')) {
      const i = Number(e.target.closest('.btnMinus').dataset.i);
      cart[i].qty = Math.max(1, Number(cart[i].qty) - 1);
      renderCart();
    } else if (e.target.closest('.btnPlus')) {
      const i = Number(e.target.closest('.btnPlus').dataset.i);
      cart[i].qty = Number(cart[i].qty) + 1;
      renderCart();
    } else if (e.target.closest('.btnDel')) {
      const i = Number(e.target.closest('.btnDel').dataset.i);
      cart.splice(i,1);
      renderCart();
    }
  });

  // category filter
  catBar.addEventListener('click', e => {
    const btn = e.target.closest('.btn-cat'); if (!btn) return;
    catBar.querySelectorAll('.btn-cat').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const cat = btn.dataset.cat;
    menuGrid.querySelectorAll('.menu-card').forEach(card => {
      card.style.display = (cat === 'all' || card.dataset.cat === cat) ? '' : 'none';
    });
  });

  // clear cart
  document.getElementById('btnClear').addEventListener('click', () => {
    if (!confirm('Clear cart?')) return;
    cart = []; selectedVoucher = null;
    fVid.value = ''; fVcid.value = ''; fVtype.value=''; fVamount.value=''; fVpercent.value='';
    voucherList.innerHTML = '<span class="text-muted small">No voucher selected.</span>';
    renderCart(); recalc();
  });

  // member lookup (manual code)
  document.getElementById('btnLookup').addEventListener('click', async () => {
    const code = document.getElementById('memberCode').value.trim();
    if (!code) { alert('Enter display code.'); return; }
    await doMemberLookup({code});
  });

  async function doMemberLookup(params) {
    const qs = new URLSearchParams(params).toString();
    const res = await fetch('<?= site_url('counter/orders/member-lookup') ?>?'+qs);
    const data = await res.json();
    if (!data.ok) { alert(data.error || 'Lookup failed'); return; }

    member = data;
    fUserId.value = data.user.id || '';
    const nm = data.user.name || ('User #'+(data.user.id || ''));
    const em = data.user.email || 'no email';
    const card = (data.membership && data.membership.card_no) ? data.membership.card_no : '-';
    const dc   = (data.membership && data.membership.display_code) ? data.membership.display_code : '-';
    membershipInfo.textContent = `Member: ${nm} (${em}) | Card: ${card} | Code: ${dc}`;

    loadVouchers();
  }

  function benefitText(v) {
    if (v.type === 'amount' && Number(v.amount_rm) > 0) return `RM ${Number(v.amount_rm).toFixed(2)} off`;
    if (v.type === 'percent' && Number(v.percent_off) > 0) return `${Number(v.percent_off)}% off`;
    if (v.type === 'menu' && Number(v.menu_free_qty) > 0) return `Free item x${Number(v.menu_free_qty)}`;
    return 'Voucher';
  }

  async function loadVouchers() {
    if (!fUserId.value) { voucherList.textContent = 'Select a member to load vouchers.'; return; }
    voucherList.textContent = 'Loading...';
    pointsInfo.textContent = '';

    try {
      const res = await fetch('<?= site_url('counter/orders/eligible-vouchers') ?>?user_id=' + encodeURIComponent(fUserId.value));
      const data = await res.json();
      if (!data.ok) { voucherList.textContent = data.error || 'Failed to load'; return; }

      pointsInfo.textContent = `Points: ${data.points}`;
      if (!data.items.length) {
        voucherList.innerHTML = '<span class="text-muted">No eligible vouchers.</span>';
        updateVoucherClearBtn();
        return;
      }

      voucherList.innerHTML = '';
      data.items.forEach(v => {
        const benefit   = benefitText(v);
        const statusStr = v.claim_id ? 'Claimed' : (v.points_cost ? `Cost: ${v.points_cost} pts` : '');
        const isSelected = selectedVoucher && selectedVoucher.id === Number(v.id);
        const btnLabel   = isSelected ? 'Unuse' : 'Use';
        const btnClass   = isSelected ? 'btn-outline-danger' : 'btn-outline-primary';
        const menusAttr  = (Array.isArray(v.menu_ids) ? v.menu_ids : []).join(',');

        const div = document.createElement('div');
        div.className = 'voucher-item d-flex justify-content-between align-items-center py-1';
        div.innerHTML = `
          <div>
            <div class="fw-semibold">${escapeHtml(v.name)} <span class="text-muted">(${escapeHtml(v.code)})</span></div>
            <div class="small text-muted">${escapeHtml(benefit)}${statusStr ? ` &middot; ${escapeHtml(statusStr)}` : ''}</div>
          </div>
          <div>
            <button class="btn btn-sm ${btnClass} btnUseVoucher"
              data-id="${v.id}" data-claim="${v.claim_id || ''}"
              data-type="${v.type}" data-amount="${v.amount_rm || ''}"
              data-percent="${v.percent_off || ''}" data-free="${v.menu_free_qty || ''}"
              data-menuids="${menusAttr}" type="button">
              ${btnLabel}
            </button>
          </div>`;
        voucherList.appendChild(div);
      });

      updateVoucherClearBtn();
      recalc();
    } catch (e) {
      voucherList.textContent = 'Failed to load';
    }
  }

  voucherList.addEventListener('click', e => {
    const btn = e.target.closest('.btnUseVoucher'); 
    if (!btn) return;
    if (!fUserId.value) { alert('Select member first.'); return; }

    const id = Number(btn.dataset.id);
    if (selectedVoucher && selectedVoucher.id === id) { clearVoucher(); return; }

    selectedVoucher = {
      id: id,
      claim_id: btn.dataset.claim ? Number(btn.dataset.claim) : null,
      type: btn.dataset.type,
      amount_rm: btn.dataset.amount ? Number(btn.dataset.amount) : 0,
      percent_off: btn.dataset.percent ? Number(btn.dataset.percent) : 0,
      menu_free_qty: btn.dataset.free ? Number(btn.dataset.free) : 0,
      menu_ids: (btn.dataset.menuids || '').split(',').map(x => parseInt(x,10)).filter(n => !isNaN(n))
    };

    fVid.value      = selectedVoucher.id;
    fVcid.value     = selectedVoucher.claim_id || '';
    fVtype.value    = selectedVoucher.type;
    fVamount.value  = selectedVoucher.amount_rm || '';
    fVpercent.value = selectedVoucher.percent_off || '';

    updateVoucherClearBtn();
    loadVouchers();
    renderCart();
  });

  amountPaid.addEventListener('input', recalc);

  document.getElementById('btnSave').addEventListener('click', () => {
    if (cart.length === 0) { alert('Cart is empty.'); return; }
    const totals = computeTotals();
    const rounded = totals.rounded;
    const paid    = parseFloat(amountPaid.value || '0');
    if (paid < rounded) { alert('Amount paid is not enough to cover the total.'); amountPaid.focus(); return; }

    fCart.value = JSON.stringify(cart);
    fPaid.value = paid.toFixed(2);
    fPickName.value  = (pickupName.value || '').trim();
    fPickPhone.value = (pickupPhone.value || '').trim();
    fRedeem.value    = Math.max(0, parseInt((redeemPts?.value || '0'), 10)) || '';
    document.getElementById('orderForm').submit();
  });

  // ====== Camera QR scan ======
  const btnOpenScanner = document.getElementById('btnOpenScanner');
  const btnCloseScanner = document.getElementById('btnCloseScanner');
  const scanWrap = document.getElementById('scanWrap');
  const video = document.getElementById('video');
  const canvas = document.getElementById('canvas');
  const ctx = canvas.getContext('2d');
  let stream = null, rafId = null;

  async function startScan() {
    try {
      stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
      video.srcObject = stream;
      await video.play();
      scanWrap.classList.remove('d-none');
      btnOpenScanner.classList.add('d-none');
      btnCloseScanner.classList.remove('d-none');
      tick();
    } catch (err) {
      alert('Unable to access camera: ' + (err && err.message ? err.message : err));
    }
  }
  function stopScan() {
    if (rafId) cancelAnimationFrame(rafId);
    if (stream) stream.getTracks().forEach(t => t.stop());
    stream = null;
    btnOpenScanner.classList.remove('d-none');
    btnCloseScanner.classList.add('d-none');
    scanWrap.classList.add('d-none');
  }
  async function tick() {
    if (!video.videoWidth) { rafId = requestAnimationFrame(tick); return; }
    canvas.width = video.videoWidth; canvas.height = video.videoHeight;
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    const img = ctx.getImageData(0,0,canvas.width,canvas.height);
    const code = jsQR(img.data, img.width, img.height);
    if (code && code.data) { stopScan(); await doMemberLookup({token: code.data.trim()}); }
    else { rafId = requestAnimationFrame(tick); }
  }
  btnOpenScanner.addEventListener('click', startScan);
  btnCloseScanner.addEventListener('click', stopScan);

  // preload from flashdata (legacy)
  <?php if (!empty($cartAdd)): ?>
  try {
    const preload = <?= json_encode($cartAdd) ?>;
    if (preload && typeof preload === 'object') {
      addToCart(
        Number(preload.menu_id || 0),
        String(preload.name || 'Item'),
        Number(preload.price || 0),
        Number(preload.qty || 1),
        preload.note ? String(preload.note) : null,
        { base_component: Number(preload.price || 0), tops_component: 0 }
      );
    }
  } catch (e) { /* no-op */ }
  <?php endif; ?>

  renderCart();
})();
</script>

<?= $this->include('layouts/footer') ?>
