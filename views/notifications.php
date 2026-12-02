<?php /** talknook notifications. Author: Vaibhav. License: GPL-3.0. */ ?>
<section class="page-head">
  <div><h1>Notifications</h1><p class="muted">Replies, comments and messages.</p></div>
  <form action="/notifications" method="post"><?= csrf_field() ?><button class="btn btn-small" type="submit">Mark all read</button></form>
</section>

<div class="feed">
  <?php if (empty($notifications)): ?>
    <div class="empty-state"><p>Nothing new.</p></div>
  <?php else: ?>
    <?php foreach ($notifications as $n): ?>
      <article class="notification-row <?= $n['read_at'] === null ? 'unread' : '' ?>">
        <span class="notification-type"><?= h($n['type']) ?></span>
        <span><?= h($n['text']) ?></span>
        <a href="<?= h($n['link']) ?>">View</a>
        <time><?= h(ago((int)$n['created_at'])) ?></time>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
