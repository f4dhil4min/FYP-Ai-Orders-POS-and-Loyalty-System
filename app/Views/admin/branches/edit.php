<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/form.css') ?>">

<div class="main-content">
  <div class="container-fluid mt-4">
    <div class="form-card">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-semibold mb-0">Edit Branch</h3> 
      </div>

      <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
      <?php endif; ?>

      <div class="alert alert-info small mb-3">
        <i class="bi bi-info-circle me-1"></i>
        Changing <strong>State</strong> will regenerate the Branch Code to that state's prefix and next sequence
        (e.g. <code>PHG0007</code> → change to Kuala Lumpur → <code>KUL00xx</code>). The code preview below updates when State changes.
      </div>

      <form action="<?= site_url('admin/branches/update/' . (int)$branch['id']) ?>" method="post" novalidate>
        <?= csrf_field() ?>

        <!-- Basic Info -->
        <div class="form-section-title">Basic Info</div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Name</label>
            <input type="text" name="name" value="<?= old('name', $branch['name'] ?? '') ?>" maxlength="100" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">State</label>
            <input type="text" name="state" id="stateInput" list="stateList"
                   value="<?= old('state', $branch['state'] ?? '') ?>" maxlength="100"
                   class="form-control" required autocomplete="off">
            <datalist id="stateList">
              <option>Johor</option><option>Kedah</option><option>Kelantan</option><option>Melaka</option>
              <option>Negeri Sembilan</option><option>Pahang</option><option>Perak</option><option>Perlis</option>
              <option>Pulau Pinang</option><option>Sabah</option><option>Sarawak</option><option>Selangor</option>
              <option>Terengganu</option><option>Kuala Lumpur</option><option>Labuan</option><option>Putrajaya</option>
            </datalist>
          </div>
        </div>

        <!-- Codes -->
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Branch Code (current)</label>
            <input type="text" id="codeCurrent" class="form-control" value="<?= esc($branch['code'] ?? '') ?>" readonly>
          </div>
          <div class="col-md-6">
            <label class="form-label">New Code after save (if State changes)</label>
            <input type="text" id="codePreview" class="form-control" value="" placeholder="Unchanged" readonly>
            <div class="form-text">Preview only. Final code is assigned on save.</div>
          </div>
        </div>

        <!-- Contact & Address -->
        <div class="form-section-title">Contact & Address</div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Phone (optional)</label>
            <input type="text" name="phone" value="<?= old('phone', $branch['phone'] ?? '') ?>" maxlength="30" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label">Address (optional)</label>
            <input type="text" id="addrInput" name="address" value="<?= old('address', $branch['address'] ?? '') ?>" maxlength="255" class="form-control">
          </div>
        </div>

        <!-- Location (Lat/Lng) -->
        <div class="form-section-title">Location (optional)</div>
        <div class="row g-3 mb-2">
          <div class="col-md-3">
            <label class="form-label">Latitude</label>
            <input type="number" step="0.000001" name="lat"
                   value="<?= esc(old('lat', $branch['lat'] ?? $branch['latitude'] ?? '')) ?>"
                   class="form-control" id="latInput" placeholder="e.g. 3.139003">
          </div>
          <div class="col-md-3">
            <label class="form-label">Longitude</label>
            <input type="number" step="0.000001" name="lng"
                   value="<?= esc(old('lng', $branch['lng'] ?? $branch['longitude'] ?? '')) ?>"
                   class="form-control" id="lngInput" placeholder="e.g. 101.686855">
          </div>
          <div class="col-md-6 d-flex align-items-end gap-2">
            <button type="button" class="btn btn-outline-secondary" id="btnUseMyLoc">
              <i class="bi bi-geo-alt"></i> Use my location
            </button>
            <button type="button" class="btn btn-outline-primary" id="btnFindFromAddress">
              <i class="bi bi-search"></i> Find via address
            </button>
            <a class="btn btn-outline-dark" id="btnOpenMap" href="#" target="_blank" rel="noopener">
              <i class="bi bi-map"></i> Open Map
            </a>
          </div>
        </div>
        <div class="form-text" id="geoNote"></div>

        <!-- Status -->
        <div class="form-section-title">Status</div>
        <div class="row g-3 mb-2">
          <div class="col-md-6">
            <?php $statusVal = (string)old('status', (string)($branch['status'] ?? '1')); ?>
            <label class="form-label">Branch Status</label>
            <select name="status" class="form-select" required>
              <option value="1" <?= $statusVal==='1'?'selected':'' ?>>Active</option>
              <option value="0" <?= $statusVal==='0'?'selected':'' ?>>Inactive</option>
            </select>
          </div>
        </div>

        <!-- Actions -->
        <div class="d-flex justify-content-end gap-2 mt-4">
          <a href="<?= site_url('admin/branches') ?>" class="btn btn-cancel">Cancel</a>
          <button type="submit" class="btn btn-submit">
            <i class="bi bi-save2"></i> Save Changes
          </button>
        </div>
      </form>

    </div>
  </div>
</div>

<script>
(() => {
  const PREVIEW_URL = "<?= site_url('admin/branches/preview-code') ?>";
  const BRANCH_ID   = <?= (int)($branch['id'] ?? 0) ?>;
  const $ = s => document.querySelector(s);

  // Code preview (unchanged from your version)
  const STATE_PREFIX = {"Johor":"JHR","Kedah":"KDH","Kelantan":"KTN","Melaka":"MLK",
    "Negeri Sembilan":"NSN","Pahang":"PHG","Perak":"PRK","Perlis":"PLS",
    "Pulau Pinang":"PNG","Sabah":"SBH","Sarawak":"SWK","Selangor":"SGR",
    "Terengganu":"TGG","Kuala Lumpur":"KUL","Labuan":"LBN","Putrajaya":"PJY"};
  const ORIG_STATE = "<?= esc($branch['state'] ?? '') ?>";
  const stateEl    = $('#stateInput');
  const previewEl  = $('#codePreview');
  const addrEl     = $('#addrInput');
  const latEl      = $('#latInput');
  const lngEl      = $('#lngInput');
  const geoNote    = $('#geoNote');
  const mapBtn     = $('#btnOpenMap');

  const debounce = (fn, ms=300) => { let t; return (...a)=>{ clearTimeout(t); t=setTimeout(()=>fn(...a), ms); }; };

  function localGuess(state) {
    state = (state || '').trim();
    if (!state) return '';
    const prefix = STATE_PREFIX[state] || (state.replace(/[\s\-.&,]+/g,'').toUpperCase().slice(0,3) || 'UNK').padEnd(3,'X');
    return prefix + '????';
  }

  async function updatePreview() {
    const s = (stateEl.value || '').trim();
    if (s === '' || s.toLowerCase() === ORIG_STATE.toLowerCase()) {
      previewEl.value = '';
      previewEl.placeholder = 'Unchanged';
      return;
    }
    try {
      const res = await fetch(PREVIEW_URL + '?state=' + encodeURIComponent(s), { headers: { 'Accept':'application/json' } });
      if (res.ok) {
        const data = await res.json();
        if (data && data.code) { previewEl.value = data.code; return; }
      }
      previewEl.value = localGuess(s);
    } catch {
      previewEl.value = localGuess(s);
    }
  }
  stateEl.addEventListener('input', debounce(updatePreview, 250));
  updatePreview();

  // Map button updates
  function updateMapHref(){
    const lat = latEl.value.trim(), lng = lngEl.value.trim();
    if (lat && lng) {
      mapBtn.href = 'https://www.google.com/maps?q=' + encodeURIComponent(lat + ',' + lng);
    } else {
      const q = ['<?= addslashes($branch['name'] ?? '') ?>', addrEl.value.trim(), stateEl.value.trim(), 'Malaysia'].filter(Boolean).join(' ');
      mapBtn.href = 'https://www.google.com/maps?q=' + encodeURIComponent(q);
    }
  }
  [latEl,lngEl,addrEl,stateEl].forEach(el => el.addEventListener('input', updateMapHref));
  updateMapHref();

  // Use my location (browser)
  $('#btnUseMyLoc')?.addEventListener('click', () => {
    geoNote.textContent = 'Getting your location…';
    if (!navigator.geolocation) { geoNote.textContent = 'Geolocation not supported.'; return; }
    navigator.geolocation.getCurrentPosition(
      pos => {
        latEl.value = (pos.coords.latitude).toFixed(6);
        lngEl.value = (pos.coords.longitude).toFixed(6);
        geoNote.textContent = 'Location filled.';
        updateMapHref();
      },
      err => { geoNote.textContent = err.code === err.PERMISSION_DENIED ? 'Permission denied.' : 'Unable to get location.'; },
      { enableHighAccuracy:true, timeout:10000, maximumAge:60000 }
    );
  });

  // Find via address (server first for proper UA; fallback to public OSM)
  async function nominatim(q){
    const url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=my&q=' + encodeURIComponent(q);
    const res = await fetch(url, { headers: { 'Accept':'application/json' } });
    if (!res.ok) throw new Error('OSM error');
    const data = await res.json();
    if (!data || !data[0]) throw new Error('No match');
    return { lat: parseFloat(data[0].lat).toFixed(6), lng: parseFloat(data[0].lon).toFixed(6) };
  }

  $('#btnFindFromAddress')?.addEventListener('click', async () => {
    geoNote.textContent = 'Finding coordinates…';
    // Try server endpoint if available (uses DB row by ID)
    try {
      const url = "<?= site_url('admin/branches/geocode-one/' . (int)$branch['id']) ?>";
      const res = await fetch(url, { method: 'POST', headers: { 'Accept':'application/json' } });
      if (res.ok) {
        const data = await res.json();
        if (data?.ok && data.lat && data.lng) {
          latEl.value = (+data.lat).toFixed(6);
          lngEl.value = (+data.lng).toFixed(6);
          geoNote.textContent = 'Coordinates updated (server).';
          updateMapHref();
          return;
        }
      }
    } catch (_) {}

    // Fallback: query OSM directly using current fields
    try {
      const q = ['<?= addslashes($branch['name'] ?? '') ?>', addrEl.value.trim(), stateEl.value.trim(), 'Malaysia'].filter(Boolean).join(' ');
      const { lat, lng } = await nominatim(q);
      latEl.value = lat; lngEl.value = lng; updateMapHref();
      geoNote.textContent = 'Coordinates updated.';
    } catch (e) {
      geoNote.textContent = 'No match from address.';
    }
  });
})();
</script>

<?= $this->include('layouts/footer') ?>
