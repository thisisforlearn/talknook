<?php /** talknook community page. Author: Vaibhav. License: GPL-3.0. */ ?>
<section class="community-banner">
  <div class="community-banner-head">
    <div>
      <h1>r/<?= h($community['title']) ?></h1>
      <p><?= h($community['description']) ?></p>
    </div>
    <?php if (Auth::id() !== null): ?>
      <form action="/subscribe" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="community_id" value="<?= (int)$community['id'] ?>">
        <input type="hidden" name="action" value="<?= $subscribed ? 'unsubscribe' : 'subscribe' ?>">
        <button class="btn <?= $subscribed ? '' : 'btn-primary' ?>" type="submit"><?= $subscribed ? 'Joined' : 'Join community' ?></button>
      </form>
    <?php else: ?>
      <a class="btn btn-primary" href="/register">Join to subscribe</a>
    <?php endif; ?>
  </div>
  <div class="community-tools">
    <a class="btn btn-small" href="/submit?community=<?= h($community['slug']) ?>">+ Post here</a>
    <?php if ($moderator): ?><span class="mod-tag">You moderate this community</span><?php endif; ?>
  </div>
</section>

<nav class="tabs" aria-label="Sort community feed">
  <a class="<?= $sort === 'hot' ? 'active' : '' ?>" href="/c/<?= h($community['slug']) ?>?sort=hot">Hot</a>
  <a class="<?= $sort === 'new' ? 'active' : '' ?>" href="/c/<?= h($community['slug']) ?>?sort=new">New</a>
  <a class="<?= $sort === 'top' ? 'active' : '' ?>" href="/c/<?= h($community['slug']) ?>?sort=top">Top</a>
</nav>

<div class="feed">
  <?php if (empty($posts)): ?>
    <div class="empty-state">
      <h2>Quiet here</h2>
      <p>Start the first discussion in r/<?= h($community['title']) ?>.</p>
    </div>
  <?php else: ?>
    <?php foreach ($posts as $post): ?><?php require __DIR__ . '/partial_post.php'; ?><?php endforeach; ?>
    <?= pager((int)$page, (int)$pages) ?>
  <?php endif; ?>
</div>
