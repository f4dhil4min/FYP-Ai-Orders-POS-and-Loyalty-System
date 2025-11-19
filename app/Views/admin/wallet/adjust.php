<?= $this->include('layouts/header') ?>
<?= $this->include('layouts/sidebar') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/form.css') ?>">

<?php
// Prefill label from controller if provided
$pref = is_array($user_prefill ?? null) ? $user_prefill : null;
$prefLabel = $pref
  ? (trim((string)($pref['name'] ?? '')) !== '' ? ($pref['name'].' <'.$pref['email'].'> (ID: '.$pref['id'].')') : ($pref['email'].' (ID: '.$pref['id'].')'))
  : '';
$prefId = $pref['id'] ?? '';
?>

<div class="main-content">
  <div class="container-fluid mt-4">
    <div class="form-card">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-semibold mb-0">Adjust Wallet</h3>
        <a href="<?= site_url('admin/wallet/balances') ?>" class="btn btn-light btn-sm">
          <i class="bi bi-arrow-left"></i> Back to Balances
        </a>
      </div>

      <?php if ($err = session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= $err ?></div>
      <?php elseif ($ok = session()->getFlashdata('success')): ?>
        <div class="alert alert-success"><?= $ok ?></div>
      <?php endif; ?>

      <form action="<?= site_url('admin/wallet/adjust') ?>" method="post" novalidate id="adjustForm">
        <?= csrf_field() ?>

        <div class="row g-3 mb-3">
          <div class="col-lg-6">
            <label class="form-label">User (search by name or email)</label>

            <!-- Search input -->
            <div class="position-relative">
              <input type="text"
                    class="form-control"
                    id="userSearch"
                    name="user_search"
                    autocomplete="off"
                    placeholder="Search by email (preferred) or name…"
                    value="<?= old('user_search', $prefLabel) ?>">
              <!-- suggestions dropdown -->
              <div id="userSuggest"
                  class="border rounded-3 bg-white shadow-sm position-absolute w-100 mt-1 soft-hidden"
                  style="z-index:1000; max-height:260px; overflow:auto;"></div>
            </div>

            <!-- hidden field actually used by server -->
            <input type="hidden" id="userId" name="user_id" value="<?= esc(old('user_id', (string)$prefId)) ?>">

            <div class="form-text">
              Pick from suggestions to lock the user. If you type a full email and it matches exactly one user, we’ll auto-select it.
            </div>

          </div>

          <div class="col-lg-3">
            <label class="form-label">Amount (RM)</label>
            <input type="number" step="0.01" name="amount" value="<?= old('amount','0.00') ?>" class="form-control" required>
          </div>

          <div class="col-lg-3">
            <label class="form-label">Action</label>
            <?php $a = old('action','credit'); ?>
            <select name="action" class="form-select" required>
              <option value="credit" <?= $a==='credit'?'selected':'' ?>>Credit</option>
              <option value="debit"  <?= $a==='debit'?'selected':''  ?>>Debit</option>
            </select>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-12">
            <label class="form-label">Note (optional)</label>
            <input type="text" name="note" value="<?= old('note') ?>" class="form-control" maxlength="255">
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
          <a href="<?= site_url('admin/wallet/balances') ?>" class="btn btn-cancel">Cancel</a>
          <button type="submit" class="btn btn-submit"><i class="bi bi-check2-circle"></i> Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
const debounce = (fn, ms=250) => { let t; return (...a)=>{ clearTimeout(t); t=setTimeout(()=>fn(...a), ms); }; };

$(function(){
  const $input   = $('#userSearch');
  const $hidden  = $('#userId');
  const $suggest = $('#userSuggest');

  const hideList = () => $suggest.addClass('soft-hidden').empty();
  const showList = () => $suggest.removeClass('soft-hidden');

  function rowHtml(it){
    const bal = (typeof it.balance === 'number') ? it.balance.toFixed(2) : '0.00';
    const email = it.email ? it.email : '—';
    const name  = it.name  ? it.name  : ('User #'+it.id);
    return `
      <button type="button"
              class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
              data-id="${it.id}"
              data-label="${$('<div>').text(`${name} <${email}> (ID: ${it.id})`).html()}">
        <div class="text-start">
          <div class="fw-semibold">${$('<div>').text(name).html()}</div>
          <div class="small text-muted">${$('<div>').text(email).html()} &nbsp;•&nbsp; ID: ${it.id}</div>
        </div>
        <span class="badge bg-light text-dark">RM ${bal}</span>
      </button>`;
  }

  function render(items){
    if (!items || !items.length) { hideList(); return; }
    let html = '<div class="list-group list-group-flush">';
    items.forEach(it => html += rowHtml(it));
    html += '</div>';
    $suggest.html(html);
    showList();
  }

  const search = debounce(function(q){
    if (!q || q.length < 2) { hideList(); return; }
    $.getJSON('<?= site_url('admin/wallet/user-lookup') ?>', { q },
      function(resp){
        // If the input looks like an email and there is exactly one exact email match, auto-select it.
        const looksEmail = q.includes('@');
        if (looksEmail && Array.isArray(resp) && resp.length > 0) {
          const exact = resp.find(r => (r.email || '').toLowerCase() === q.toLowerCase());
          if (exact && resp.filter(r => (r.email || '').toLowerCase() === q.toLowerCase()).length === 1) {
            // auto-pick
            $hidden.val(exact.id);
            $input.val(`${exact.name ? exact.name : ('User #'+exact.id)} <${exact.email}> (ID: ${exact.id})`);
            hideList();
            return;
          }
        }
        render(resp || []);
      }
    ).fail(()=>hideList());
  }, 250);

  $input.on('input', function(){
    $hidden.val(''); // reset until a suggestion is chosen
    search(this.value.trim());
  });

  // Choose suggestion
  $suggest.on('click', '.list-group-item', function(){
    const id    = this.getAttribute('data-id');
    const label = this.getAttribute('data-label');
    $hidden.val(id);
    $input.val(label);
    hideList();
  });

  // Dismiss on outside / ESC
  $(document).on('click', function(e){
    if (!$(e.target).closest('#userSuggest, #userSearch').length) hideList();
  });
  $(document).on('keydown', function(e){
    if (e.key === 'Escape') hideList();
  });

  // Client nudge: must have user_id or a 2+ char search string (email preferred)
  $('#adjustForm').on('submit', function(){
    if (!$hidden.val() && $input.val().trim().length < 2) {
      alert('Please select a user from suggestions or enter a full email.');
      return false;
    }
  });
});
</script>


<?= $this->include('layouts/footer') ?>
