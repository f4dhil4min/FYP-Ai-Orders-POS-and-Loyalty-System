<?php
/** @var string $title */
/** @var string $message */
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>404 Not Found</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  body{margin:0;background:#fafafa;font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;display:flex;align-items:center;justify-content:center;height:100%}
  .card{background:#fff;max-width:560px;width:92%;padding:24px;border-radius:16px;box-shadow:0 1px 0 rgba(0,0,0,.06),0 12px 24px -20px rgba(0,0,0,.15);text-align:center}
  h1{margin:6px 0 8px;font-size:28px}
  .muted{color:#667085;font-size:14px}
  .btn{display:inline-block;margin-top:14px;background:#e84b5f;color:#fff;padding:10px 14px;border-radius:10px;text-decoration:none;font-weight:700}
</style>
</head>
<body>
  <div class="card">
    <h1>Page Not Found</h1>
    <div class="muted"><?= esc($message ?? 'The page you requested could not be found.') ?></div>
    <a class="btn" href="<?= esc(site_url('/')) ?>">Go Home</a>
  </div>
</body>
</html>
