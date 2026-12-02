<?php /** talknook error page. Author: Vaibhav. License: GPL-3.0. */ ?>
<section class="empty-state error-state">
  <span class="error-code"><?= (int)$code ?></span>
  <h1><?= h($message) ?></h1>
  <p>The page you asked for is not available.</p>
  <a class="btn btn-primary" href="/">Back home</a>
</section>
