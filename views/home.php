<?php /** talknook home feed. Author: Vaibhav. License: GPL-3.0. */ ?>
<section class="page-head">
  <div>
    <h1>Home</h1>
    <p class="muted">Discussions from every community, ranked by what people are reading.</p>
  </div>
  <a class="btn btn-primary" href="/submit">Create post</a>
</section>

<nav class="tabs" aria-label="Sort feed">
  <a class="<?= $sort === 'hot' ? 'active' : '' ?>" href="/?sort=hot">Hot</a>
  <a class="<?= $sort === 'new' ? 'active' : '' ?>" href="/?sort=new">New</a>
  <a class="<?= $sort === 'top' ? 'active' : '' ?>" href="/?sort=top">Top</a>
</nav>

<div class="feed">
  <?php if (empty($posts)): ?>
    <div class="empty-state">
      <h2>Nothing here yet</h2>
      <p>Be the first to start a conversation.</p>
      <a class="btn btn-primary" href="/submit">Create the first post</a>
    </div>
  <?php else: ?>
    <?php foreach ($posts as $post): ?>
      <?php require __DIR__ . '/partial_post.php'; ?>
    <?php endforeach; ?>
    <?= pager((int)$page, (int)$pages) ?>
  <?php endif; ?>
</div>
