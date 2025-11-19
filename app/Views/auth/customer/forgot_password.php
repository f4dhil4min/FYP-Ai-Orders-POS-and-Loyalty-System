<?php helper(['form','url']); ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Ai-Order | Forgot password</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <link href="<?= base_url('assets/css/customer/customer-auth.css?v=4') ?>" rel="stylesheet">
</head>
<body>

  <header class="auth-header">
    <div class="container">
      <h1>Forgot password</h1>
      <p class="sub">Enter your email and we’ll send you a reset link.</p>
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
      <h2 class="card-title">Reset via Email</h2>

      <form method="post" action="<?= site_url('app/forgot-password') ?>" novalidate>
        <?= csrf_field() ?>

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
              required
              autocomplete="email"
              inputmode="email"
            >
          </div>
        </div>

        <button class="btn btn-red" type="submit">Send reset link</button>

        <p class="center mt-12">
          <a class="link" href="<?= site_url('app/login') ?>">Back to Login</a>
        </p>
      </form>
    </div>

    <p class="muted center mt-12">
      If you signed up with Google, use “Continue with Google” to sign in.
    </p>
  </main>

</body>
</html>
