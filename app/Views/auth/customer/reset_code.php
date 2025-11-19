<?php helper(['form','url']); ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Ai-Order | Enter reset code</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="<?= base_url('assets/css/customer/customer-auth.css?v=4') ?>" rel="stylesheet">
</head>
<body>

<header class="auth-header">
  <div class="container">
    <h1>Enter reset code</h1>
    <p class="sub">We sent a 6-digit code to your email. It expires in 10 minutes.</p>
  </div>
</header>

<main class="container main-pad">
  <?php if ($e = session()->getFlashdata('error')): ?>
    <div class="alert alert-error"><?= esc($e) ?></div>
  <?php endif; ?>
  <?php if ($s = session()->getFlashdata('success')): ?>
    <div class="alert alert-success"><?= esc($s) ?></div>
  <?php endif; ?>

  <div class="auth-card">
    <h2 class="card-title">Verify code</h2>

    <form method="post" action="<?= site_url('app/reset-code') ?>">
      <?= csrf_field() ?>

      <div class="field">
        <label for="email">Email address</label>
        <div class="input-wrap">
          <span class="icon">@</span>
          <input id="email" type="email" name="email" value="<?= esc($email ?? old('email') ?? '') ?>" placeholder="you@email.com" required>
        </div>
      </div>

      <div class="field">
        <label for="code">6-digit code</label>
        <div class="input-wrap">
          <span class="icon">#</span>
          <input id="code" type="text" name="code" maxlength="6" pattern="\d{6}" inputmode="numeric" placeholder="123456" required>
        </div>
      </div>

      <button class="btn btn-red" type="submit">Continue</button>

      <p class="center mt-12">
        Didn’t get the code? <a class="link" href="<?= site_url('app/forgot-password') ?>">Resend</a>
      </p>
    </form>
  </div>
</main>

</body>
</html>
