<?php
/** Reusable post card. Author: Vaibhav. License: GPL-3.0. */
$viewer = Auth::user();
$myVote = array_key_exists('my_vote', $post)
    ? (int)($post['my_vote'] ?? 0)
    : ($viewer !== null ? Store::userVote((int)$viewer['id'], 'post', (int)$post['id']) : 0);
$isSaved = array_key_exists('saved', $post)
    ? (int)$post['saved'] === 1
    : ($viewer !== null && Store::isSaved((int)$viewer['id'], (int)$post['id']));
$isImage = ($post['kind'] ?? '') === 'image' && !empty($post['image_path']);
$isLink = ($post['kind'] ?? '') === 'link' && !empty($post['url']);
$return = request_path() . (isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
?>
<article class="post-card" id="post-<?= (int)$post['id'] ?>">
  <div class="vote-col">
    <?php if ($viewer !== null): ?>
      <form action="/vote" method="post" class="vote-form">
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="post">
        <input type="hidden" name="target_id" value="<?= (int)$post['id'] ?>">
        <input type="hidden" name="value" value="1">
        <input type="hidden" name="return" value="<?= h($return) ?>">
        <button class="vote-btn <?= $myVote === 1 ? 'voted-up' : '' ?>" type="submit" aria-label="Upvote">▲</button>
      </form>
      <span class="score <?= $myVote === 1 ? 'voted-up' : ($myVote === -1 ? 'voted-down' : '') ?>"><?= number_short((int)$post['score']) ?></span>
      <form action="/vote" method="post" class="vote-form">
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="post">
        <input type="hidden" name="target_id" value="<?= (int)$post['id'] ?>">
        <input type="hidden" name="value" value="-1">
        <input type="hidden" name="return" value="<?= h($return) ?>">
        <button class="vote-btn <?= $myVote === -1 ? 'voted-down' : '' ?>" type="submit" aria-label="Downvote">▼</button>
      </form>
    <?php else: ?>
      <span class="vote-placeholder">▲</span>
      <span class="score"><?= number_short((int)$post['score']) ?></span>
      <span class="vote-placeholder">▼</span>
    <?php endif; ?>
  </div>

  <div class="post-body">
    <div class="post-meta">
      <a class="community-chip" href="/c/<?= h($post['community_slug']) ?>">r/<?= h($post['community_title']) ?></a>
      <span class="dot">·</span>
      <a href="/u/<?= h($post['author']) ?>">u/<?= h($post['author']) ?></a>
      <span class="dot">·</span>
      <time datetime="<?= date('c', (int)$post['created_at']) ?>"><?= h(ago((int)$post['created_at'])) ?></time>
      <?php if ((int)$post['is_removed'] === 1): ?><span class="removed-label">removed</span><?php endif; ?>
    </div>

    <h2 class="post-title"><a href="/p/<?= (int)$post['id'] ?>"><?= h($post['title']) ?></a></h2>

    <?php if ($isImage): ?>
      <?php $img = media_url((string)$post['image_path']); ?>
      <?php if ($img !== null): ?>
        <a class="post-image-link" href="/p/<?= (int)$post['id'] ?>"><img class="post-image" src="<?= h($img) ?>" alt="<?= h($post['title']) ?>" loading="lazy"></a>
      <?php endif; ?>
    <?php elseif ($isLink): ?>
      <a class="post-link-card" href="<?= h((string)$post['url']) ?>" rel="nofollow noopener noreferrer" target="_blank">
        <span class="link-host"><?= h(parse_url((string)$post['url'], PHP_URL_HOST) ?: 'link') ?></span>
        <span class="link-arrow">↗</span>
      </a>
    <?php else: ?>
      <p class="post-excerpt"><?= h(mb_substr((string)($post['body'] ?? ''), 0, 300)) ?><?= mb_strlen((string)($post['body'] ?? '')) > 300 ? '…' : '' ?></p>
    <?php endif; ?>

    <div class="post-actions">
      <a href="/p/<?= (int)$post['id'] ?>#comments"><?= (int)$post['comment_count'] ?> comments</a>
      <?php if ($viewer !== null): ?>
        <form class="inline-form" action="/save" method="post">
          <?= csrf_field() ?><input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>"><input type="hidden" name="return" value="<?= h($return) ?>">
          <button class="link-btn" type="submit"><?= $isSaved ? 'Unsave' : 'Save' ?></button>
        </form>
        <form class="inline-form" action="/hide" method="post">
          <?= csrf_field() ?><input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>"><input type="hidden" name="return" value="<?= h($return) ?>">
          <button class="link-btn" type="submit">Hide</button>
        </form>
        <a class="link-btn report-btn" href="/report?type=post&id=<?= (int)$post['id'] ?>&return=<?= rawurlencode($return) ?>" data-report-type="post" data-report-id="<?= (int)$post['id'] ?>">Report</a>
      <?php endif; ?>
    </div>
  </div>
</article>
