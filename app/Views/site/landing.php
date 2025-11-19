<?php $brandRed = '#E84B5F'; $brandRedDark = '#CB3B4C'; ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Ai-Order</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <style>
    :root { --brand: <?= $brandRed ?>; --brand2: #FF9F6E; --brand-dark: <?= $brandRedDark ?>; }
    * { box-sizing: border-box; }
    body { margin:0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, Poppins, sans-serif; background:#fff; color:#222; }

    .header {
      background: linear-gradient(180deg, var(--brand) 0%, var(--brand2) 100%);
      color:#fff; padding:32px 18px 24px; text-align:center;
    }
    .header h1 { margin:0 0 6px; font-size:28px; font-weight:800; }
    .sub { opacity:.95; font-size:14px; }

    .wrap { max-width:920px; margin:0 auto; padding:18px; }

    .card {
      margin-top:-30px; background:#fff; border-radius:18px; padding:22px;
      box-shadow: 0 10px 20px rgba(0,0,0,.08);
      display:grid; gap:18px; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    }

    .tile {
      border:1px solid #f1f1f1; border-radius:14px; padding:18px;
    }
    .tile h3 { margin:0 0 8px; font-size:18px; }
    .tile p { margin:0 14px 14px 0; color:#555; font-size:14px; }

    .btn {
      display:inline-block; text-decoration:none; padding:12px 16px; border-radius:12px;
      background:var(--brand); color:#fff; text-align:center; width:100%;
      transition: transform .05s ease-in-out, filter .15s;
    }
    .btn:hover { filter: brightness(1.05); }
    .btn:active { transform: scale(.98); }

    .muted { font-size:13px; color:#666; margin-top:10px; text-align:center; }
    .muted a { color: var(--brand); font-weight: 600; text-decoration: none; }
    .muted a:hover { text-decoration: underline; }
  </style>
</head>
<body>
  <div class="header">
    <h1>Welcome to Ai-Order</h1>
    <div class="sub">Choose how you want to sign in</div>
  </div>

  <div class="wrap">
    <div class="card">
      <!-- Staff portal -->
      <div class="tile">
        <h3>Staff Portal</h3>
        <p>For Admin, Branch, Counter and Kitchen.</p>
        <a class="btn" href="<?= site_url('login') ?>">Go to Staff Login</a>
      </div>

      <!-- Customer app -->
      <div class="tile">
        <h3>Customer App</h3>
        <p>Order, earn Ai-Points, manage vouchers &amp; wallet.</p>
        <a class="btn" href="<?= site_url('app/login') ?>">Go to Customer Login</a>
        <div class="muted">New here? <a href="<?= site_url('app/signup') ?>">Create Account</a>.</div>
      </div>
    </div>
  </div>
</body>
</html>
