<?php /** talknook account settings. Author: Vaibhav. License: GPL-3.0. */ ?>
<?php $user = Auth::user(); ?>
<section class="page-head">
  <div><h1>Settings</h1><p class="muted">Update your profile and change your password.</p></div>
</section>

<div class="settings-grid">
  <form class="card stack-form" action="/settings" method="post">
    <?= csrf_field() ?>
    <h2>Profile</h2>
    <label for="bio">About you</label>
    <textarea id="bio" name="bio" rows="4" maxlength="500"><?= h($user['bio']) ?></textarea>
    <button class="btn btn-primary" type="submit">Save profile</button>
  </form>

  <form class="card stack-form" action="/settings" method="post">
    <?= csrf_field() ?>
    <h2>Change password</h2>
    <label for="current_password">Current password</label>
    <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
    <label for="new_password">New password <span class="hint">at least 10 characters</span></label>
    <input id="new_password" name="new_password" type="password" autocomplete="new-password" minlength="10" required>
    <label for="confirm_password">Confirm new password</label>
    <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" minlength="10" required>
    <button class="btn btn-primary" type="submit">Update password</button>
  </form>
</div>
