<?php /** talknook search results. Author: Vaibhav. License: GPL-3.0. */ ?>
<section class="page-head">
  <div><h1>Search</h1><p class="muted"><?= $query !== '' ? 'Results for “' . h($query) . '”' : 'Enter a search term above.' ?></p></div>
</section>

<div class="feed">
  <?php if ($query === ''): ?>
    <div class="empty-state"><p>Search by post title or text.</p></div>
  <?php elseif (empty($posts)): ?>
    <div class="empty-state"><h2>No results</h2><p>Try different words.</p></div>
  <?php else: ?>
    <?php foreach ($posts as $post): ?><?php require __DIR__ . '/partial_post.php'; ?><?php endforeach; ?>
  <?php endif; ?>
</div>
