<?php
// Make sure helpers are available for csrf_field(), base_url(), site_url()
helper(['form', 'url']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Ai-Orders | Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap & your CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= base_url('assets/css/login.css?v=1') ?>" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://kit.fontawesome.com/a2d9b5cfd9.js" crossorigin="anonymous"></script>
</head>
<body>

  <div class="login-card">

    <div class="login-logo">
      <img src="<?= base_url('assets/img/logo.png') ?>" alt="Ai-Orders Logo">
    </div>

    <h4 class="login-title">Welcome to Ai-Orders</h4>

    <?php if ($err = session()->getFlashdata('error')): ?>
      <div class="alert alert-danger mb-3"><?= esc($err) ?></div>
    <?php endif; ?>

    <?php if ($ok = session()->getFlashdata('success')): ?>
      <div class="alert alert-success mb-3"><?= esc($ok) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= site_url('login') ?>" novalidate>
      <?= csrf_field() ?>

      <div class="mb-3 text-start">
        <label class="form-label">Email</label>
        <input type="email"
               name="email"
               class="form-control"
               value="<?= esc(old('email') ?? '') ?>"
               placeholder="Enter your email"
               required>
      </div>

      <div class="mb-3 text-start position-relative">
        <label class="form-label">Password</label>
        <input type="password"
               name="password"
               id="password"
               class="form-control"
               placeholder="Enter your password"
               required>
        <button type="button" class="toggle-btn" id="togglePassword" tabindex="-1" title="Show/Hide Password" aria-label="Show/Hide Password">
          <i class="fa-solid fa-eye"></i>
        </button>
      </div>

      <button type="submit" class="btn btn-brand mt-2 w-100">Login</button>
    </form>

    <a href="<?= site_url('forgot-password') ?>" class="forgot-link">Forgot Password?</a>

    <!-- Optional shortcuts -->
    <div class="mt-3 small text-center">
      <a href="<?= site_url('/') ?>" class="text-decoration-none">Back to Landing Page</a>
    </div>
  </div>

  <script>
    // Show/Hide Password
    const togglePassword = document.querySelector('#togglePassword');
    const passwordField = document.querySelector('#password');

    togglePassword.addEventListener('click', () => {
      const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
      passwordField.setAttribute('type', type);

      const icon = togglePassword.querySelector('i');
      icon.classList.toggle('fa-eye');
      icon.classList.toggle('fa-eye-slash');
    });
  </script>

</body>
</html>
