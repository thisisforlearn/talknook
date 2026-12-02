<?php /** talknook post composer. Author: Vaibhav. License: GPL-3.0. */ ?>
<section class="page-head">
  <div><h1>Create a post</h1><p class="muted">Pick a community, choose a format, and share it.</p></div>
</section>

<form class="composer card" action="/submit" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>

  <label for="community_id">Community</label>
  <select id="community_id" name="community_id" required>
    <option value="">Choose a community</option>
    <?php foreach ($communities as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= ($preset ?? '') === $c['slug'] ? 'selected' : '' ?>>r/<?= h($c['title']) ?></option>
    <?php endforeach; ?>
  </select>

  <label for="title">Title <span class="hint">at least 5 characters</span></label>
  <input id="title" name="title" type="text" required minlength="5" maxlength="300" value="<?= h($_POST['title'] ?? '') ?>">

  <fieldset class="kind-picker">
    <legend>Post type</legend>
    <?php foreach (['text' => 'Text', 'image' => 'Image', 'link' => 'Link / video'] as $key => $label): ?>
      <label class="kind-option">
        <input type="radio" name="kind" value="<?= $key ?>" <?= ($_POST['kind'] ?? 'text') === $key ? 'checked' : '' ?>>
        <span><?= $label ?></span>
      </label>
    <?php endforeach; ?>
  </fieldset>

  <div class="kind-panel" data-kind="text">
    <label for="body_text">Your post</label>
    <textarea id="body_text" name="body_text" rows="10" maxlength="40000" placeholder="Write your post. Links in your text become clickable."><?= h($_POST['body_text'] ?? $_POST['body'] ?? '') ?></textarea>
  </div>

  <div class="kind-panel" data-kind="image">
    <label for="image">Upload an image <span class="hint">JPG, PNG, GIF or WebP, up to 4 MB</span></label>
    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/gif,image/webp">
    <label for="image_url">Or paste an image link</label>
    <input id="image_url" name="image_url" type="url" placeholder="https://example.com/photo.jpg" value="<?= h($_POST['image_url'] ?? '') ?>">
    <label for="body_image">Caption <span class="hint">optional</span></label>
    <textarea id="body_image" name="body_image" rows="3" maxlength="40000"><?= h($_POST['body_image'] ?? '') ?></textarea>
  </div>

  <div class="kind-panel" data-kind="link">
    <label for="url">Link or video URL</label>
    <input id="url" name="url" type="url" placeholder="https://..." value="<?= h($_POST['url'] ?? '') ?>">
    <p class="hint">YouTube and Vimeo links become safe embedded players. Other links become link cards. No external API calls are made.</p>
    <label for="body_link">A few words about it <span class="hint">optional</span></label>
    <textarea id="body_link" name="body_link" rows="4" maxlength="40000"><?= h($_POST['body_link'] ?? '') ?></textarea>
  </div>

  <div class="form-actions">
    <button class="btn btn-primary" type="submit">Publish</button>
    <a class="btn" href="/">Cancel</a>
  </div>
</form>
