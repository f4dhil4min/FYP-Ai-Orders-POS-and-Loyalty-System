<?php helper(['form','url']); ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Ai-Order | Create account</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <link href="<?= base_url('assets/css/customer/customer-auth.css?v=4') ?>" rel="stylesheet">
</head>
<body>

  <header class="auth-header">
    <div class="container">
      <h1>Create account</h1>
      <p class="sub">Join Ai-Order to earn Ai-Points, manage vouchers & wallet.</p>
    </div>
  </header>

  <main class="container main-pad">
    <?php if ($e = session()->getFlashdata('error')): ?>
      <div class="alert alert-error" role="alert"><?= esc($e) ?></div>
    <?php endif; ?>
    <?php if ($s = session()->getFlashdata('success')): ?>
      <div class="alert alert-success" role="alert"><?= esc($s) ?></div>
    <?php endif; ?>

    <div class="auth-card">
      <h2 class="card-title">Sign up with email</h2>

      <!-- ✅ Post to /app/register (the controller method) -->
      <form method="post" action="<?= site_url('app/register') ?>" id="signupForm" novalidate>
        <?= csrf_field() ?>

        <div class="field">
          <label for="name">Full name</label>
          <div class="input-wrap">
            <span class="icon" aria-hidden="true"><i class="bi bi-person"></i></span>
            <input id="name" type="text" name="name" value="<?= esc(old('name') ?? '') ?>" placeholder="Your name" required autocomplete="name">
          </div>
        </div>

        <div class="field">
          <label for="email">Email address</label>
          <div class="input-wrap">
            <span class="icon" aria-hidden="true"><i class="bi bi-at"></i></span>
            <input id="email" type="email" name="email" value="<?= esc(old('email') ?? '') ?>" placeholder="you@email.com" required autocomplete="email" inputmode="email">
          </div>
        </div>

        <div class="field">
          <label for="phone">Phone</label>
          <div class="input-wrap">
            <span class="icon" aria-hidden="true"><i class="bi bi-telephone"></i></span>
            <input id="phone" type="tel" name="phone" value="<?= esc(old('phone') ?? '') ?>" placeholder="e.g. 0123456789" autocomplete="tel">
          </div>
        </div>

        <div class="field">
          <label for="password">Password</label>
          <div class="input-wrap">
            <span class="icon" aria-hidden="true"><i class="bi bi-lock"></i></span>
            <input id="password" type="password" name="password" minlength="6" placeholder="••••••••" required autocomplete="new-password">
            <button type="button" class="peek" data-target="password" aria-label="Show/Hide password">
              <i class="bi bi-eye"></i>
            </button>
          </div>
          <small class="muted">At least 6 characters.</small>
        </div>

        <div class="field">
          <label for="confirm_password">Confirm password</label>
          <div class="input-wrap">
            <span class="icon" aria-hidden="true"><i class="bi bi-lock"></i></span>
            <!-- ✅ Add name so server receives it -->
            <input id="confirm_password" name="confirm_password" type="password" placeholder="••••••••" required autocomplete="new-password">
            <button type="button" class="peek" data-target="confirm_password" aria-label="Show/Hide password">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>

        <button class="btn btn-red" type="submit">Create Account</button>

        <p class="center mt-12">
          Already have an account?
          <a class="link" href="<?= site_url('app/login') ?>">Login</a>
        </p>
      </form>
    </div>
  </main>

  <script>
    document.querySelectorAll('.peek').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-target');
        const el = document.getElementById(id);
        if (!el) return;
        const isPw = el.type === 'password';
        el.type = isPw ? 'text' : 'password';
        const icon = btn.querySelector('i');
        icon?.classList.toggle('bi-eye');
        icon?.classList.toggle('bi-eye-slash');
        btn.classList.toggle('on');
      });
    });

    // basic client check for confirm-password
    document.getElementById('signupForm').addEventListener('submit', function (e) {
      const p = document.getElementById('password').value;
      const c = document.getElementById('confirm_password').value;
      if (p !== c) {
        e.preventDefault();
        alert('Passwords do not match.');
        document.getElementById('confirm_password').focus();
      }
    });
  </script>
</body>
</html>
