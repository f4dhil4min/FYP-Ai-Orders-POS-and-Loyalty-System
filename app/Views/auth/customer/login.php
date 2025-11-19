<?php
helper(['form','url']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Ai-Order | Customer Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <link href="<?= base_url('assets/css/customer/customer-auth.css?v=4') ?>" rel="stylesheet">
</head>
<body>

  <!-- Gradient header -->
  <header class="auth-header">
    <div class="container">
      <h1><?= esc(session()->getFlashdata('welcome_title') ?? 'Welcome to Ai-Order!') ?></h1>
      <p class="sub">
        <?= esc(session()->getFlashdata('welcome_sub') ?? 'Sign in to order your favourite Ice Cream & Tea.') ?>
      </p>
    </div>
  </header>

  <!-- Hero image -->
  <section class="auth-hero">
    <img
      src="<?= base_url('assets/img/auth_hero.png') ?>"
      alt="Ai-Order hero"
      onerror="this.style.display='none';"
      loading="lazy"
      decoding="async"
    >
  </section>

  <main class="container main-pad">
    <?php if ($e = session()->getFlashdata('error')): ?>
      <div class="alert alert-error" role="alert"><?= esc($e) ?></div>
    <?php endif; ?>
    <?php if ($s = session()->getFlashdata('success')): ?>
      <div class="alert alert-success" role="alert"><?= esc($s) ?></div>
    <?php endif; ?>
    <?php if ($hint = session()->getFlashdata('portal_hint')): ?>
      <div class="alert alert-info" role="status"><?= esc($hint) ?></div>
    <?php endif; ?>

    <div class="auth-card">
      <h2 class="card-title">Welcome back !</h2>

      <form method="post" action="<?= site_url('app/login') ?>" novalidate>
        <?= csrf_field() ?>

        <!-- Email -->
        <div class="field">
          <label for="email">Email address</label>
          <div class="input-wrap">
            <span class="icon" aria-hidden="true"><i class="bi bi-at"></i></span>
            <input
              id="email"
              type="email"
              name="email"
              value="<?= esc(old('email') ?? '') ?>"
              placeholder="you@email.com"
              autocomplete="email"
              required
              inputmode="email"
            >
          </div>
        </div>

        <!-- Password -->
        <div class="field">
          <label for="password">Password</label>
          <div class="input-wrap">
            <span class="icon" aria-hidden="true"><i class="bi bi-lock"></i></span>
            <input id="password" type="password" name="password" placeholder="••••••••" required autocomplete="current-password">
            <button type="button" class="peek" id="togglePassword" aria-label="Show/Hide password">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>

        <!-- Remember + Forgot -->
        <div class="row-between">
          <label class="remember">
            <input type="checkbox" name="remember" value="1">
            <span>Remember me</span>
          </label>
          <a class="link" href="<?= site_url('app/forgot-password') ?>">Forgot password</a>
        </div>

        <!-- Submit -->
        <button class="btn btn-red" type="submit">Login</button>

        <!-- Switch mode -->
        <p class="muted center mt-12">
          Need an account?
          <a class="link-strong" href="<?= site_url('app/signup') ?>">Create one</a>
        </p>

        <hr class="divider">

        <!-- Google (stub) 
        <a class="btn btn-outline-red w-100" href="#" onclick="return false;">
          <i class="bi bi-google me-1"></i> Continue with Google
        </a> -->

      </form>
    </div>
  </main>

  <script>
    // Show/Hide password (toggle icon class)
    const toggle = document.getElementById('togglePassword');
    const pwd = document.getElementById('password');
    toggle?.addEventListener('click', () => {
      const isPw = pwd.getAttribute('type') === 'password';
      pwd.setAttribute('type', isPw ? 'text' : 'password');
      const icon = toggle.querySelector('i');
      icon?.classList.toggle('bi-eye');
      icon?.classList.toggle('bi-eye-slash');
    });
  </script>
</body>
</html>
