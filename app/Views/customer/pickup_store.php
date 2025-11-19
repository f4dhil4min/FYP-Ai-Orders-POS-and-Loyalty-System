<?php
// app/Views/customer/pickup_store.php
declare(strict_types=1);

helper(['url','form']);

$q         = (string)($q ?? '');
$storeName = (string)($storeName ?? '');
$stores    = is_array($stores ?? null) ? $stores : [];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Ai-Orders | Select Pickup Store</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- keep version aligned with other pages to bust cache -->
  <link rel="stylesheet" href="<?= base_url('assets/css/customer/customer-theme.css?v=3') ?>">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

  <!-- Header -->
  <header class="c-hero c-hero--tall">
    <div class="c-hero__inner">
      <button class="c-back" onclick="history.back()" aria-label="Back">
        <i class="bi bi-chevron-left"></i>
      </button>
      <div class="c-hero__title">
        <div class="c-hero__kicker">Choose where to pick up</div>
        <h1 class="c-hero__h1">Select Pickup Store</h1>
      </div>
      <div class="c-right c-right--ghost" aria-hidden="true"></div>
    </div>

    <?php if ($storeName): ?>
      <div class="ps-current">
        <i class="bi bi-shop" aria-hidden="true"></i>
        <span class="ps-current__lbl">Current:</span>
        <strong class="ps-current__name"><?= esc($storeName) ?></strong>
      </div>
    <?php endif; ?>
  </header>

  <!-- Page -->
  <main class="page">

    <!-- Search + Near me (chip-style) -->
    <section class="ps-row" aria-label="Search and locate">
      <div class="chip-input" role="search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input id="q" type="search" placeholder="Search name, state, phone or address"
               value="<?= esc($q) ?>" autocomplete="off" aria-label="Search stores">
      </div>

      <button id="btnSearch" class="chip-btn brand" type="button" aria-label="Search">
        <i class="bi bi-search"></i> Search
      </button>

      <button id="btnLocate" class="chip-btn" type="button" title="Use my location">
        <i class="bi bi-geo-alt"></i> Near me
      </button>
    </section>
    <div class="ps-note" id="locNote" hidden></div>

    <!-- Results -->
    <section id="storeList" class="ps-list" aria-live="polite">
      <?= view('customer/partials/store_list', ['stores' => $stores]) ?>
    </section>

    <div class="ps-spacer"></div>
  </main>

  <!-- Tabbar -->
  <?= view('customer/partials/tabbar', ['active' => 'menu']) ?>

<script>
const listEl  = document.getElementById('storeList');
const inputEl = document.getElementById('q');
const btnLoc  = document.getElementById('btnLocate');
const btnSrch = document.getElementById('btnSearch');
const noteEl  = document.getElementById('locNote');

let debounceTimer = null;
function setNote(msg){
  if(!msg){ noteEl.hidden=true; noteEl.textContent=''; }
  else { noteEl.hidden=false; noteEl.textContent=msg; }
}

function fetchHTML(url){
  return fetch(url, { headers: { 'X-Requested-With':'XMLHttpRequest' }, credentials:'same-origin' })
    .then(r => r.text());
}

function fetchResults(){
  const q = inputEl.value.trim();
  const url = '<?= site_url('app/pickup-store/search') ?>?q=' + encodeURIComponent(q);
  fetchHTML(url)
    .then(html => { listEl.innerHTML = html; })
    .catch(() => { listEl.innerHTML = '<div class="pf-card">Failed to load results.</div>'; });
}

// Debounced live search
inputEl.addEventListener('input', () => {
  clearTimeout(debounceTimer);
  debounceTimer = setTimeout(fetchResults, 220);
});

// Enter triggers immediate search
inputEl.addEventListener('keydown', e => { if(e.key === 'Enter'){ e.preventDefault(); fetchResults(); } });

// Click on Search chip
btnSrch.addEventListener('click', fetchResults);

/* ---------- Locate Me → Nearby ---------- */
function fetchNearby(lat,lng){
  const q = inputEl.value.trim();
  const url = '<?= site_url('app/pickup-store/nearby') ?>?lat=' + encodeURIComponent(lat) + '&lng=' + encodeURIComponent(lng) + '&q=' + encodeURIComponent(q);
  return fetchHTML(url).then(html => { listEl.innerHTML = html; });
}

function locate(){
  if(!navigator.geolocation){ setNote('Geolocation not supported on this device.'); return; }
  btnLoc.classList.add('is-loading'); setNote('Finding stores near you…');
  navigator.geolocation.getCurrentPosition(
    pos => {
      const { latitude:lat, longitude:lng } = pos.coords;
      fetchNearby(lat,lng).then(() => {
        setNote('Showing stores closest to you.'); setTimeout(()=>setNote(''), 2600);
      }).catch(() => setNote('Could not load nearby stores.'))
        .finally(()=> btnLoc.classList.remove('is-loading'));
    },
    err => {
      btnLoc.classList.remove('is-loading');
      setNote(err.code === err.PERMISSION_DENIED
        ? 'Location permission denied. You can still search by name or address.'
        : 'Unable to get your location. Please try again.');
    },
    { enableHighAccuracy:true, timeout:10000, maximumAge:60000 }
  );
}
btnLoc.addEventListener('click', locate);

// Auto-run if already granted
if (navigator.permissions && navigator.permissions.query) {
  try { navigator.permissions.query({ name: 'geolocation' }).then(p => { if (p.state === 'granted') locate(); }); } catch {}
}

/* Persist chosen store name (works with various partial implementations)
   Expect buttons/links inside #storeList to carry one of:
   data-store-name, data-name, or data-branch-name. */
listEl.addEventListener('click', (e)=>{
  const el = e.target.closest('[data-store-name], [data-name], [data-branch-name]');
  if(!el) return;
  const nm = el.dataset.storeName || el.dataset.name || el.dataset.branchName || '';
  if (nm) { sessionStorage.setItem('ai_branch_name', nm); }
});
</script>
</body>
</html>
