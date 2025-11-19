<?php
/**
 * Production error page: never throws.
 * Variables may or may not be provided by the exception handler.
 *
 * @var string $title
 * @var string $message
 * @var int    $statusCode
 * @var string $ref
 */
helper('url');

// Safe defaults
$title      = isset($title)      && $title      !== '' ? (string) $title      : 'Whoops!';
$message    = isset($message)    && $message    !== '' ? (string) $message    : 'We seem to have hit a snag. Please try again later.';
$statusCode = isset($statusCode) && is_numeric($statusCode) ? (int) $statusCode : 500;
$ref        = isset($ref)        ? (string) $ref : '';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?= esc($title) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  :root{--fg:#222;--muted:#667085;--accent:#e84b5f}
  html,body{height:100%}
  body{margin:0;background:#fafafa;color:var(--fg);font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;display:flex;align-items:center;justify-content:center}
  .card{background:#fff;max-width:560px;width:92%;padding:24px;border-radius:16px;box-shadow:0 1px 0 rgba(0,0,0,.06),0 12px 24px -20px rgba(0,0,0,.15);text-align:center}
  h1{margin:6px 0 8px;font-size:28px}
  .muted{color:var(--muted);font-size:14px}
  .row{display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:16px}
  .btn{display:inline-block;padding:10px 14px;border-radius:10px;text-decoration:none;background:var(--accent);color:#fff;font-weight:700}
  code{background:#f1f1f1;padding:4px 6px;border-radius:6px}
</style>
</head>
<body>
  <div class="card" role="alert">
    <div class="muted">HTTP <?= (int) $statusCode ?></div>
    <h1><?= esc($title) ?></h1>
    <div class="muted" style="margin-bottom:12px"><?= esc($message) ?></div>
    <div class="muted">Error Reference: <code><?= esc($ref) ?></code></div>
    <div class="row">
      <a class="btn" href="javascript:location.reload()">Refresh</a>
      <a class="btn" href="<?= esc(site_url('/')) ?>">Go Home</a>
    </div>
  </div>
</body>
</html>
