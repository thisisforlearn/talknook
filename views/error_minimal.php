<?php /** Minimal error page - no database or session work. Author: Vaibhav. GPL-3.0. */ ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light">
  <title><?= (int)$code ?> - talknook</title>
  <link rel="stylesheet" href="<?= h(function_exists('asset') ? asset('/assets/css/app.css') : '/assets/css/app.css') ?>">
</head>
<body class="installer">
  <main class="auth-wrap">
    <section class="auth-card error-state">
      <a class="brand" href="/">talknook<span class="brand-dot">.</span></a>
      <span class="error-code"><?= (int)$code ?></span>
      <h1><?= h($message) ?></h1>
      <p><a class="btn btn-primary" href="/">Back home</a></p>
    </section>
  </main>
</body>
</html>
