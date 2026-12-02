<?php /** talknook saved posts. Author: Vaibhav. License: GPL-3.0. */ ?>
<section class="page-head"><div><h1>Saved posts</h1><p class="muted">Your personal reading list.</p></div></section>
<div class="feed">
  <?php if (empty($posts)): ?>
    <div class="empty-state"><p>You have not saved any posts.</p></div>
  <?php else: ?>
    <?php foreach ($posts as $post): ?><?php require __DIR__ . '/partial_post.php'; ?><?php endforeach; ?>
    <?= pager((int)($page ?? 1), (int)($pages ?? 1)) ?>
  <?php endif; ?>
</div>
