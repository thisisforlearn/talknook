<?php /** talknook sign in. Author: Vaibhav. License: GPL-3.0. */ ?>
<div class="auth-wrap">
  <section class="auth-card">
    <h1>Sign in</h1>
    <p class="muted">Welcome back. Continue where you left off.</p>
    <form action="/login" method="post" class="stack-form">
      <?= csrf_field() ?>
      <label for="username">Username</label>
      <input id="username" name="username" type="text" autocomplete="username" required maxlength="32" value="<?= h($_POST['username'] ?? '') ?>">
      <label for="password">Password</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required>
      <button class="btn btn-primary" type="submit">Sign in</button>
    </form>
    <p class="auth-foot">New here? <a href="/register">Create an account</a></p>
  </section>
</div>
