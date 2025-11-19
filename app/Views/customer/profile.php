<?php
declare(strict_types=1);

helper(['url','form','html']);

/** ----- Safe inputs / defaults ----- */
$u = is_array($user ?? null) ? $user : [];
$displayName = trim((string)($u['name'] ?? '')) !== '' ? (string)$u['name'] : 'Your Name';
$email       = (string)($u['email'] ?? '-');
$phone       = (string)($u['phone'] ?? '');

$m = is_array($membership ?? null) ? $membership : [];
$memCard     = $m['card_no']      ?? null;
$memDisp     = $m['display_code'] ?? null;
$memberBadge = $memCard ?: $memDisp;

$points      = (int)($points ?? 0);
$balance     = (float)($walletBalance ?? 0.00);

$fallbackAvatar = base_url('assets/img/placeholder/user.svg');
$avatarPath = $fallbackAvatar;
if (!empty($u['profile_image'])) {
  $avatarPath = preg_match('~^https?://~i', (string)$u['profile_image'])
    ? (string)$u['profile_image']
    : base_url((string)$u['profile_image']);
}

/** CSRF */
$csrfName = csrf_token();   // input name
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Profile</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Single global theme -->
  <link rel="stylesheet" href="<?= base_url('assets/css/customer/customer-theme.css') ?>">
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
      <div class="c-hero__kicker">Account</div>
      <h1 class="c-hero__h1">Profile</h1>
    </div>
    <a class="c-right" href="<?= site_url('app/logout') ?>" aria-label="Logout">
      <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
    </a>
  </div>
</header>

<main class="pf-wrap">
  <?php if (session()->getFlashdata('success')): ?>
    <div class="flash ok"><?= esc(session()->getFlashdata('success')) ?></div>
  <?php elseif (session()->getFlashdata('error')): ?>
    <div class="flash err"><?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <!-- Hero -->
  <section class="pf-card pf-hero" aria-label="Profile summary">
    <div class="avatar">
      <img id="avatarImg" src="<?= esc($avatarPath) ?>" alt="Your avatar"
           loading="lazy"
           onerror="this.onerror=null;this.src='<?= esc($fallbackAvatar) ?>'">
      <!-- No overlay camera button; hidden input for uploads -->
      <input type="file" id="avatarInput" accept="image/*" hidden>
    </div>
    <div class="meta" style="min-width:0;">
      <div class="nm"><?= esc($displayName) ?></div>
      <div class="em" title="<?= esc($email) ?>"><?= esc($email) ?></div>
      <?php if ($memberBadge): ?>
        <div class="sub" title="Membership"><?= 'Member • ' . esc($memberBadge) ?></div>
      <?php endif; ?>
    </div>
  </section>

  <!-- Stats -->
  <section class="pf-stats" aria-label="Points and balance">
    <div class="pf-stat" role="link" tabindex="0"
         onclick="location.href='<?= site_url('app/rewards') ?>'"
         onkeydown="if(event.key==='Enter' || event.key===' ') this.click();">
      <div class="pf-ic gold"><i class="bi bi-stars" aria-hidden="true"></i></div>
      <div class="pf-meta">
        <div class="k">My Points</div>
        <div class="v"><?= number_format($points) ?></div>
      </div>
    </div>

    <a class="pf-stat" href="<?= site_url('app/topup') ?>">
      <div class="pf-ic"><i class="bi bi-wallet2" aria-hidden="true"></i></div>
      <div class="pf-meta">
        <div class="k">My Balance</div>
        <div class="v">RM <?= number_format($balance, 2) ?></div>
      </div>
    </a>
  </section>

  <!-- Tiles -->
  <section class="pf-grid" aria-label="Profile actions">
    <!-- Change Photo -->
    <a href="javascript:void(0)" class="pf-tile" id="openPhotoTile">
      <div class="ti"><i class="bi bi-camera" aria-hidden="true"></i></div>
      <div class="tx">
        <div class="t1">Change Photo</div>
        <div class="t2">Upload a new image</div>
      </div>
      <i class="bi bi-chevron-right chev" aria-hidden="true"></i>
    </a>

    <a href="javascript:void(0)" class="pf-tile" id="openEditTile" aria-controls="editDialog">
      <div class="ti"><i class="bi bi-person-gear" aria-hidden="true"></i></div>
      <div class="tx">
        <div class="t1">Edit Profile</div>
        <div class="t2">Name, phone</div>
      </div>
      <i class="bi bi-chevron-right chev" aria-hidden="true"></i>
    </a>

    <a href="javascript:void(0)" class="pf-tile" id="openPwdTile" aria-controls="pwdDialog">
      <div class="ti"><i class="bi bi-shield-lock" aria-hidden="true"></i></div>
      <div class="tx">
        <div class="t1">Change Password</div>
        <div class="t2">Update your password</div>
      </div>
      <i class="bi bi-chevron-right chev" aria-hidden="true"></i>
    </a>

    <a class="pf-tile" href="<?= site_url('app/rewards') ?>">
      <div class="ti"><i class="bi bi-gift" aria-hidden="true"></i></div>
      <div class="tx">
        <div class="t1">My Rewards</div>
        <div class="t2">Points & vouchers</div>
      </div>
      <i class="bi bi-chevron-right chev" aria-hidden="true"></i>
    </a>

    <a class="pf-tile" href="<?= site_url('app/feedback') ?>">
      <div class="ti"><i class="bi bi-chat-dots" aria-hidden="true"></i></div>
      <div class="tx">
        <div class="t1">My Feedback</div>
        <div class="t2">Share review / issue</div>
      </div>
      <i class="bi bi-chevron-right chev" aria-hidden="true"></i>
    </a>

    <a class="pf-tile" href="<?= site_url('app/wallet') ?>">
      <div class="ti"><i class="bi bi-wallet" aria-hidden="true"></i></div>
      <div class="tx">
        <div class="t1">My Balance</div>
        <div class="t2">Top up & history</div>
      </div>
      <i class="bi bi-chevron-right chev" aria-hidden="true"></i>
    </a>
  </section>
</main>

<!-- Bottom Tabs -->
<?= view('customer/partials/tabbar', ['active' => 'profile']) ?>

<!-- Edit Profile dialog -->
<dialog id="editDialog" class="dlg" aria-labelledby="editProfileHeading">
  <form method="post" action="<?= site_url('app/profile/save') ?>" class="dlg-card" id="editForm" autocomplete="on" novalidate>
    <?= csrf_field() ?>
    <div class="d-h" id="editProfileHeading">Edit Profile</div>

    <label class="fi">
      <span>Name</span>
      <input type="text" name="name" value="<?= esc($displayName) ?>" autocomplete="name"
             minlength="2" maxlength="100" required>
    </label>

    <label class="fi">
      <span>Phone</span>
      <input type="tel" name="phone" value="<?= esc($phone) ?>" autocomplete="tel"
             inputmode="tel" pattern="[0-9+\-\s()]{6,30}" maxlength="30" placeholder="e.g. 01126325201">
    </label>

    <div class="d-actions">
      <button type="button" class="btn btn-ghost" id="closeEdit">Cancel</button>
      <button type="submit" class="btn btn-red">Save</button>
    </div>
  </form>
</dialog>

<!-- Change Password dialog -->
<dialog id="pwdDialog" class="dlg" aria-labelledby="changePasswordHeading">
  <form method="post" action="<?= site_url('app/profile/password') ?>" class="dlg-card" id="pwdForm" autocomplete="off" novalidate>
    <?= csrf_field() ?>
    <div class="d-h" id="changePasswordHeading">Change Password</div>

    <label class="fi">
      <span>Current Password</span>
      <div class="pw-wrap">
        <input type="password" name="current_password" minlength="1" required>
        <button class="pw-eye" type="button" data-eye aria-label="Show/Hide current password">
          <i class="bi bi-eye-slash" aria-hidden="true"></i>
        </button>
      </div>
    </label>

    <label class="fi">
      <span>New Password</span>
      <div class="pw-wrap">
        <input type="password" name="new_password" minlength="6" maxlength="72" required>
        <button class="pw-eye" type="button" data-eye aria-label="Show/Hide new password">
          <i class="bi bi-eye-slash" aria-hidden="true"></i>
        </button>
      </div>
    </label>

    <label class="fi">
      <span>Confirm New Password</span>
      <div class="pw-wrap">
        <input type="password" name="new_password_confirm" minlength="6" maxlength="72" required>
        <button class="pw-eye" type="button" data-eye aria-label="Show/Hide confirm password">
          <i class="bi bi-eye-slash" aria-hidden="true"></i>
        </button>
      </div>
    </label>

    <div class="d-actions">
      <button type="button" class="btn btn-ghost" id="closePwd">Cancel</button>
      <button type="submit" class="btn btn-red">Update</button>
    </div>
  </form>
</dialog>

<script>
(function(){
  const $ = (s, el=document) => el.querySelector(s);

  // Forms & CSRF helpers (refresh after avatar upload if server rotates)
  const editForm = $('#editForm');
  const pwdForm  = $('#pwdForm');
  const csrfName = '<?= esc($csrfName) ?>';

  function setCsrfOn(form, next) {
    if (!form || !next) return;
    const input = form.querySelector(`input[name="${csrfName}"]`);
    if (input) input.value = next;
  }
  function maybeRefreshCsrf(payload){
    // Accept CI-style { csrf: { hash } } or { token } or { csrf_hash }
    const next = payload?.csrf?.hash ?? payload?.token ?? payload?.csrf_hash ?? null;
    if (next) { setCsrfOn(editForm, next); setCsrfOn(pwdForm, next); }
  }

  // Avatar upload via tile
  const openPhotoTile = $('#openPhotoTile');
  const avatarInput   = $('#avatarInput');
  const avatarImg     = $('#avatarImg');

  openPhotoTile?.addEventListener('click', () => avatarInput?.click());

  avatarInput?.addEventListener('change', async () => {
    const f = avatarInput.files?.[0]; if (!f) return;

    // Client guards: image/* & <=5MB
    if (!/^image\//i.test(f.type)) { alert('Please choose an image file.'); avatarInput.value=''; return; }
    if (f.size > 5 * 1024 * 1024) { alert('Image too large (max 5MB).'); avatarInput.value=''; return; }

    const fd = new FormData();
    fd.append('avatar', f);
    fd.append(csrfName, editForm.querySelector(`input[name="${csrfName}"]`)?.value || '');

    try {
      const res = await fetch('<?= site_url('app/profile/avatar') ?>', {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
      });

      let data = {};
      if (res.headers.get('content-type')?.includes('application/json')) {
        data = await res.json();
      } else {
        const txt = await res.text();
        try { data = JSON.parse(txt); } catch (_) { data = { ok:false, msg: txt || 'Upload failed' }; }
      }

      if (data?.ok && data?.url) {
        avatarImg.src = data.url + (data.url.includes('?') ? '&' : '?') + '_=' + Date.now();
        maybeRefreshCsrf(data);
        alert('Avatar updated.');
      } else {
        maybeRefreshCsrf(data);
        alert(data?.msg || 'Upload failed.');
      }
    } catch (e) {
      alert('Upload error.');
    } finally {
      avatarInput.value = '';
    }
  });

  // Dialogs
  const dlgEdit = $('#editDialog');
  const dlgPwd  = $('#pwdDialog');
  $('#openEditTile')?.addEventListener('click', () => dlgEdit?.showModal && dlgEdit.showModal());
  $('#closeEdit')?.addEventListener('click', () => dlgEdit?.close && dlgEdit.close());
  $('#openPwdTile')?.addEventListener('click', () => dlgPwd?.showModal && dlgPwd.showModal());
  $('#closePwd')?.addEventListener('click', () => dlgPwd?.close && dlgPwd.close());

  // Keep dialogs modal (ignore Esc default close)
  [dlgEdit, dlgPwd].forEach(d => d?.addEventListener('cancel', (e)=>e.preventDefault()));

  // Toggle show/hide password
  document.querySelectorAll('[data-eye]').forEach(btn=>{
    btn.addEventListener('click', ()=>{
      const input = btn.closest('.pw-wrap')?.querySelector('input');
      if (!input) return;
      const showing = input.type === 'text';
      input.type = showing ? 'password' : 'text';
      btn.innerHTML = showing ? '<i class="bi bi-eye-slash" aria-hidden="true"></i>' : '<i class="bi bi-eye" aria-hidden="true"></i>';
    });
  });
})();
</script>
</body>
</html>
