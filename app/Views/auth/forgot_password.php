<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Forgot Password | Ai-Orders</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= base_url('assets/css/login.css') ?>" rel="stylesheet">
</head>
<body>

  <div class="login-card">

    <div class="login-logo">
      <img src="<?= base_url('assets/img/logo.png') ?>" alt="Ai-Orders Logo">
    </div>

    <h4 class="login-title">Forgot Password</h4>
    <p class="text-muted mb-4">Enter your registered email address. We’ll send you a reset link.</p>

    <?php if (session()->getFlashdata('error')): ?>
      <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('success')): ?>
      <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
    <?php endif; ?>

    <form method="post" action="<?= site_url('forgot-password') ?>">
  <?= csrf_field() ?> <!-- REQUIRED -->
  <div class="mb-3 text-start">
    <label>Email Address</label>
    <input type="email" name="email" class="form-control" required>
  </div>

  <button type="submit" class="btn btn-brand mt-2">Send Reset Link</button>
</form>


    <a href="<?= site_url('login') ?>" class="forgot-link mt-3">Back to Login</a>
  </div>

</body>
</html>
