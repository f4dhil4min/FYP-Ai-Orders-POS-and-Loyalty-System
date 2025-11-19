<?php
// $title and $subtitle should be passed from controller or view.
$title    = $title    ?? ($isLogin ?? false ? 'Welcome to Ai-Order!' : 'Join the Ai-Order Family 🎉');
$subtitle = $subtitle ?? (($isLogin ?? false)
    ? 'Sign in to order your favourite Ice Cream & Tea.'
    : 'Create your account to start earning Ai-Points.');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?= esc($title) ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Poppins -->
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root{
      --brand-red:#E84B5F;
      --brand-red-dark:#CB3B4C;
      --header-start:#E84B5F;
      --header-end:#FF9F6E;
      --bg-input:#F7F7F7;
    }
    *{box-sizing:border-box}
    body{
      margin:0;
      font-family:Poppins, system-ui, -apple-system, Segoe UI, Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif;
      color:#222;
      background:#fff;
    }
    .header{
      width:100%;
      color:#fff;
      text-align:center;
      padding:calc(env(safe-area-inset-top) + 18px) 16px 18px;
      background:linear-gradient(180deg, var(--header-start), var(--header-end));
    }
    .header h1{margin:0 0 6px; font-size:22px; font-weight:800}
    .header p{margin:0; font-size:13px}
    .hero{
      width:100%;
      height:36vh;
      object-fit:cover;
      display:block;
    }
    .wrap{padding:16px}
    .center{max-width:420px; margin:0 auto}
    .card{
      background:#fff;
      border-radius:18px;
      padding:20px 18px;
      box-shadow:0 10px 20px rgba(0,0,0,.08);
    }
    form .field{margin-bottom:12px}
    .input{
      width:100%;
      background:var(--bg-input);
      border:1px solid transparent;
      border-radius:14px;
      padding:14px 16px;
      outline:0;
      font:inherit;
    }
    .input:focus{border-color:var(--brand-red); background:#fff}
    .row-inline{display:flex; align-items:center; justify-content:space-between; gap:10px}
    .checkbox{display:flex; align-items:center; gap:8px; font-size:14px}
    .btn{
      width:100%;
      display:inline-flex; align-items:center; justify-content:center;
      padding:14px; border-radius:12px; border:0; cursor:pointer; font-weight:600
    }
    .btn-primary{background:var(--brand-red); color:#fff}
    .btn-outline{background:#fff; color:var(--brand-red); border:1.2px solid var(--brand-red)}
    .btn[disabled]{opacity:.7; cursor:not-allowed}
    .muted{font-size:13px; color:#666}
    .link{color:var(--brand-red); text-decoration:none}
    .alert{padding:10px 12px; border-radius:10px; margin-bottom:10px}
    .alert-error{background:#ffe6ea; color:#9b2132}
    .alert-success{background:#e9fff3; color:#105c36}
    .pwd-wrap{position:relative}
    .pwd-toggle{
      position:absolute; right:10px; top:50%; transform:translateY(-50%);
      background:transparent; border:0; cursor:pointer; color:#666
    }
  </style>
</head>
<body>
  <div class="header">
    <h1><?= esc($title) ?></h1>
    <p><?= esc($subtitle) ?></p>
  </div>

  <!-- Put your hero at: public/assets/customer/auth_hero.png -->
  <img class="hero" src="/assets/customer/auth_hero.png" alt="Ai-Order">

  <div class="wrap">
    <div class="center">
      <div class="card">
        <?= $this->renderSection('form') ?>
      </div>
    </div>
  </div>

  <script>
    // simple show/hide password toggles
    document.addEventListener('click', (e)=>{
      const btn = e.target.closest('[data-pwd-toggle]');
      if(!btn) return;
      const id = btn.getAttribute('data-for');
      const input = document.getElementById(id);
      if(!input) return;
      const isPwd = input.getAttribute('type') === 'password';
      input.setAttribute('type', isPwd ? 'text' : 'password');
      btn.innerText = isPwd ? 'Hide' : 'Show';
    });
  </script>
</body>
</html>
