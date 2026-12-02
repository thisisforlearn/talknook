<?php /** talknook registration. Author: Vaibhav. License: GPL-3.0. */ ?>
<div class="auth-wrap">
  <section class="auth-card">
    <h1>Create an account</h1>
    <p class="muted">A username, a password, and you are in. No email verification service required.</p>
    <form action="/register" method="post" class="stack-form">
      <?= csrf_field() ?>
      <label for="username">Username <span class="hint">3-32 letters, numbers, underscore</span></label>
      <input id="username" name="username" type="text" autocomplete="username" required minlength="3" maxlength="32" pattern="[A-Za-z0-9_]{3,32}" value="<?= h($_POST['username'] ?? '') ?>">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" autocomplete="email" required maxlength="190" value="<?= h($_POST['email'] ?? '') ?>">
      <label for="password">Password <span class="hint">at least 10 characters</span></label>
      <input id="password" name="password" type="password" autocomplete="new-password" required minlength="10">
      <button class="btn btn-primary" type="submit">Create account</button>
    </form>
    <p class="auth-foot">Already have an account? <a href="/login">Sign in</a></p>
  </section>
</div>
