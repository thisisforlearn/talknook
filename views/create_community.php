<?php /** talknook community creator. Author: Vaibhav. License: GPL-3.0. */ ?>
<section class="page-head">
  <div><h1>Create a community</h1><p class="muted">You become its first moderator. No automatic content filters are applied.</p></div>
</section>

<form class="card stack-form" action="/new" method="post">
  <?= csrf_field() ?>
  <label for="title">Community name</label>
  <input id="title" name="title" type="text" required minlength="3" maxlength="120" value="<?= h($_POST['title'] ?? '') ?>" placeholder="e.g. Blacksmithing">
  <label for="slug">Address <span class="hint">3-48 lowercase letters, numbers, dashes</span></label>
  <input id="slug" name="slug" type="text" required pattern="[a-z0-9][a-z0-9-]{2,47}" maxlength="48" value="<?= h($_POST['slug'] ?? '') ?>" placeholder="blacksmithing">
  <label for="description">Description</label>
  <textarea id="description" name="description" rows="3" maxlength="500"><?= h($_POST['description'] ?? '') ?></textarea>
  <div class="form-actions">
    <button class="btn btn-primary" type="submit">Create community</button>
    <a class="btn" href="/">Cancel</a>
  </div>
</form>
