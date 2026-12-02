<?php /** talknook user profile. Author: Vaibhav. License: GPL-3.0. */ ?>
<section class="profile-head">
  <div class="avatar" aria-hidden="true"><?= h(strtoupper(mb_substr((string)$profile['username'], 0, 1))) ?></div>
  <div>
    <h1>u/<?= h($profile['username']) ?></h1>
    <p class="muted">Joined <?= h(date('M Y', (int)$profile['created_at'])) ?> · <?= number_short((int)$profile['karma']) ?> karma · <?= h(ucfirst((string)$profile['role'])) ?></p>
    <?php if ((string)$profile['bio'] !== ''): ?><p class="profile-bio"><?= h($profile['bio']) ?></p><?php endif; ?>
  </div>
  <?php if (Auth::id() !== null && (int)Auth::id() !== (int)$profile['id']): ?>
    <a class="btn btn-small" href="/inbox?to=<?= h($profile['username']) ?>">Message</a>
  <?php endif; ?>
</section>

<h2 class="section-heading">Posts by u/<?= h($profile['username']) ?></h2>
<div class="feed">
  <?php if (empty($posts)): ?>
    <div class="empty-state"><p>No posts yet.</p></div>
  <?php else: ?>
    <?php foreach ($posts as $post): ?><?php require __DIR__ . '/partial_post.php'; ?><?php endforeach; ?>
    <?= pager((int)($page ?? 1), (int)($pages ?? 1)) ?>
  <?php endif; ?>
</div>
