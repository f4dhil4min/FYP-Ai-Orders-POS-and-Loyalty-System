<?php
helper(['form','url']); // csrf_field(), base_url(), site_url()
$email = session()->get('reset_email'); // set during /app/reset-code verification
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Ai-Order | Set New Password</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Customer auth CSS + Bootstrap Icons -->
  <link href="<?= base_url('assets/css/customer/customer-auth.css?v=4') ?>" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

  <!-- Header -->
  <header class="auth-header">
    <div class="container">
      <h1>Set a new password</h1>
      <p class="sub">
        <?php if ($email): ?>
          For <strong><?= esc($email) ?></strong>
        <?php else: ?>
          Enter a strong password you can remember.
        <?php endif; ?>
      </p>
    </div>
  </header>

  <main class="container main-pad">

    <!-- Flash messages -->
    <?php if ($e = session()->getFlashdata('error')): ?>
      <div class="alert alert-error"><?= esc($e) ?></div>
    <?php endif; ?>
    <?php if ($s = session()->getFlashdata('success')): ?>
      <div class="alert alert-success"><?= esc($s) ?></div>
    <?php endif; ?>

    <div class="auth-card">
      <h2 class="card-title">Create new password</h2>

      <form method="post" action="<?= site_url('app/new-password') ?>" id="newPwdForm" novalidate>
        <?= csrf_field() ?>

        <!-- New Password -->
        <div class="field">
          <label for="password">New password</label>
          <div class="input-wrap">
            <span class="icon"><i class="bi bi-lock"></i></span>
            <input id="password" type="password" name="password" minlength="6" placeholder="••••••••" required>
            <button type="button" class="peek" data-target="password" aria-label="Show/Hide password">
              <i class="bi bi-eye"></i>
            </button>
          </div>
          <small class="muted">At least 6 characters.</small>
        </div>

      <!-- Confirm Password -->
<div class="field">
  <label for="confirm_password">Confirm password</label>
  <div class="input-wrap">
    <span class="icon"><i class="bi bi-lock"></i></span>
    <!-- ADD name="confirm_password" and (optionally) minlength="6" -->
    <input id="confirm_password"
           type="password"
           name="confirm_password"
           minlength="6"
           placeholder="••••••••"
           required>
    <button type="button" class="peek" data-target="confirm_password" aria-label="Show/Hide password">
      <i class="bi bi-eye"></i>
    </button>
  </div>
</div>


        <button class="btn btn-red" type="submit">Update Password</button>

        <p class="center mt-12">
          <a class="link" href="<?= site_url('app/login') ?>">Back to Login</a>
        </p>
      </form>
    </div>
  </main>

  <script>
    // Toggle eye icons (Bootstrap Icons) for each peek button
    document.querySelectorAll('.peek').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-target');
        const el = document.getElementById(id);
        if (!el) return;
        el.type = (el.type === 'password') ? 'text' : 'password';
        const icon = btn.querySelector('i');
        icon.classList.toggle('bi-eye');
        icon.classList.toggle('bi-eye-slash');
      });
    });

    // Client check: confirm password matches
    document.getElementById('newPwdForm').addEventListener('submit', function (e) {
      const p = document.getElementById('password').value;
      const c = document.getElementById('confirm_password').value;
      if (p.length < 6) {
        e.preventDefault();
        alert('Password must be at least 6 characters.');
        document.getElementById('password').focus();
        return;
      }
      if (p !== c) {
        e.preventDefault();
        alert('Passwords do not match.');
        document.getElementById('confirm_password').focus();
      }
    });
  </script>
</body>
</html>
