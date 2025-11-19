<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?= esc($title ?? 'Ai-Order') ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body{margin:0;background:#fff;color:#222;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Poppins,sans-serif}
    a{color:#E84B5F}
  </style>
</head>
<body>
  <?= $this->renderSection('content') ?>
</body>
</html>
