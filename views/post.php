<?php
/** talknook post detail. Author: Vaibhav. License: GPL-3.0. */
$viewer = Auth::user();
$myVote = isset($vote) ? (int)$vote : ($viewer !== null ? Store::userVote((int)$viewer['id'], 'post', (int)$post['id']) : 0);
$commentIds = array_map(static fn($c) => (int)$c['id'], $comments);
$commentVotes = $viewer !== null ? Store::userVotes((int)$viewer['id'], 'comment', $commentIds) : [];
$childrenMap = [];
foreach ($comments as $c) {
    $pid = (int)($c['parent_id'] ?? 0);
    $childrenMap[$pid][] = $c;
}

$renderComment = function (array $comment, int $depth = 0) use (&$renderComment, $viewer, $post, $moderator, $commentVotes, $childrenMap): void {
    $cid = (int)$comment['id'];
    $removed = (int)$comment['is_removed'] === 1;
    $canModerate = (bool)($moderator ?? false);
    $children = $childrenMap[$cid] ?? [];
    $vote = $commentVotes[$cid] ?? 0;
    ?>
    <div class="comment <?= $depth > 0 ? 'comment-reply' : '' ?>" id="comment-<?= $cid ?>" style="--depth: <?= min($depth, 6) ?>">
      <div class="comment-head">
        <?php if ($removed && !$canModerate): ?>
          <span class="muted">[removed]</span>
        <?php else: ?>
          <a href="/u/<?= h($comment['username']) ?>">u/<?= h($comment['username']) ?></a>
          <span class="dot">·</span><span><?= number_short((int)$comment['karma']) ?> karma</span>
        <?php endif; ?>
        <span class="dot">·</span><time><?= h(ago((int)$comment['created_at'])) ?></time>
        <?php if ($removed): ?><span class="removed-label">removed</span><?php endif; ?>
      </div>
      <div class="comment-text">
        <?php if ($removed && !$canModerate): ?>
          <span class="muted">This comment was removed by a moderator.</span>
        <?php else: ?>
          <?= format_body((string)$comment['body']) ?>
        <?php endif; ?>
      </div>
      <div class="comment-actions">
        <?php if ($viewer !== null && (!$removed || $canModerate)): ?>
          <?php foreach ([1, -1] as $dir): ?>
            <form class="inline-form" action="/vote" method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="type" value="comment">
              <input type="hidden" name="target_id" value="<?= $cid ?>">
              <input type="hidden" name="value" value="<?= $dir ?>">
              <input type="hidden" name="return" value="/p/<?= (int)$post['id'] ?>#comment-<?= $cid ?>">
              <button class="link-btn <?= $vote === $dir ? ($dir === 1 ? 'voted-up' : 'voted-down') : '' ?>" type="submit" aria-label="<?= $dir === 1 ? 'Upvote comment' : 'Downvote comment' ?>"><?= $dir === 1 ? '▲' : '▼' ?></button>
            </form>
          <?php endforeach; ?>
          <?php if (!$removed): ?>
            <a class="link-btn reply-btn" href="/p/<?= (int)$post['id'] ?>?reply=<?= $cid ?>#comment-form" data-reply="<?= $cid ?>">Reply</a>
            <a class="link-btn report-btn" href="/report?type=comment&id=<?= $cid ?>&return=<?= rawurlencode('/p/' . (int)$post['id'] . '#comment-' . $cid) ?>" data-report-type="comment" data-report-id="<?= $cid ?>">Report</a>
          <?php endif; ?>
          <?php if ($canModerate): ?>
            <form class="inline-form" action="/moderate" method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="type" value="comment"><input type="hidden" name="id" value="<?= $cid ?>">
              <input type="hidden" name="action" value="<?= $removed ? 'restore' : 'remove' ?>">
              <input type="hidden" name="return" value="/p/<?= (int)$post['id'] ?>#comment-<?= $cid ?>">
              <button class="link-btn" type="submit"><?= $removed ? 'Restore' : 'Remove' ?></button>
            </form>
          <?php endif; ?>
        <?php endif; ?>
      </div>
      <?php foreach ($children as $child): ?><?php $renderComment($child, $depth + 1); ?><?php endforeach; ?>
    </div>
    <?php
};
?>
<section class="post-detail">
  <div class="vote-col vote-col-detail">
    <?php if ($viewer !== null): ?>
      <form action="/vote" method="post" class="vote-form">
        <?= csrf_field() ?><input type="hidden" name="type" value="post"><input type="hidden" name="target_id" value="<?= (int)$post['id'] ?>"><input type="hidden" name="value" value="1"><input type="hidden" name="return" value="/p/<?= (int)$post['id'] ?>">
        <button class="vote-btn <?= $myVote === 1 ? 'voted-up' : '' ?>" type="submit" aria-label="Upvote">▲</button>
      </form>
      <span class="score <?= $myVote === 1 ? 'voted-up' : ($myVote === -1 ? 'voted-down' : '') ?>"><?= number_short((int)$post['score']) ?></span>
      <form action="/vote" method="post" class="vote-form">
        <?= csrf_field() ?><input type="hidden" name="type" value="post"><input type="hidden" name="target_id" value="<?= (int)$post['id'] ?>"><input type="hidden" name="value" value="-1"><input type="hidden" name="return" value="/p/<?= (int)$post['id'] ?>">
        <button class="vote-btn <?= $myVote === -1 ? 'voted-down' : '' ?>" type="submit" aria-label="Downvote">▼</button>
      </form>
    <?php else: ?>
      <span class="vote-placeholder">▲</span><span class="score"><?= number_short((int)$post['score']) ?></span><span class="vote-placeholder">▼</span>
    <?php endif; ?>
  </div>

  <div class="post-detail-body">
    <div class="post-meta">
      <a class="community-chip" href="/c/<?= h($post['community_slug']) ?>">r/<?= h($post['community_title']) ?></a>
      <span class="dot">·</span><a href="/u/<?= h($post['author']) ?>">u/<?= h($post['author']) ?></a>
      <span class="dot">·</span><time datetime="<?= date('c', (int)$post['created_at']) ?>"><?= h(ago((int)$post['created_at'])) ?></time>
      <?php if ((int)$post['is_removed'] === 1): ?><span class="removed-label">removed by moderator</span><?php endif; ?>
    </div>
    <h1><?= h($post['title']) ?></h1>

    <?php if (!empty($post['image_path'])): ?>
      <?php $img = media_url((string)$post['image_path']); ?>
      <?php if ($img !== null): ?><figure class="detail-media"><img src="<?= h($img) ?>" alt="<?= h($post['title']) ?>" loading="lazy"></figure><?php endif; ?>
    <?php endif; ?>

    <?php if ($embed !== null): ?>
      <div class="video-wrap"><iframe src="<?= h($embed) ?>" title="Video embed" loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>
      <p><a class="outbound" href="<?= h((string)$post['url']) ?>" rel="nofollow noopener noreferrer" target="_blank">Open original ↗</a></p>
    <?php elseif (!empty($post['url'])): ?>
      <p><a class="outbound" href="<?= h((string)$post['url']) ?>" rel="nofollow noopener noreferrer" target="_blank"><?= h((string)$post['url']) ?> ↗</a></p>
    <?php endif; ?>

    <div class="post-prose"><?= format_body((string)($post['body'] ?? '')) ?></div>

    <div class="post-actions">
      <?php if ($viewer !== null): ?>
        <form class="inline-form" action="/save" method="post"><?= csrf_field() ?><input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>"><input type="hidden" name="return" value="<?= h('/p/' . (int)$post['id']) ?>"><button class="link-btn" type="submit"><?= $saved ? 'Unsave' : 'Save' ?></button></form>
        <form class="inline-form" action="/hide" method="post"><?= csrf_field() ?><input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>"><input type="hidden" name="return" value="<?= h('/p/' . (int)$post['id']) ?>"><button class="link-btn" type="submit">Hide</button></form>
        <a class="link-btn report-btn" href="/report?type=post&id=<?= (int)$post['id'] ?>&return=<?= rawurlencode('/p/' . (int)$post['id']) ?>" data-report-type="post" data-report-id="<?= (int)$post['id'] ?>">Report</a>
        <?php if ($moderator): ?>
          <form class="inline-form" action="/moderate" method="post">
            <?= csrf_field() ?><input type="hidden" name="type" value="post"><input type="hidden" name="id" value="<?= (int)$post['id'] ?>"><input type="hidden" name="action" value="<?= (int)$post['is_removed'] === 1 ? 'restore' : 'remove' ?>"><input type="hidden" name="return" value="/p/<?= (int)$post['id'] ?>">
            <button class="link-btn" type="submit"><?= (int)$post['is_removed'] === 1 ? 'Restore post' : 'Remove post' ?></button>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<section id="comments" class="comments">
  <h2><?= (int)$post['comment_count'] ?> comments</h2>

  <?php if ($viewer !== null): ?>
    <?php $replyTo = max(0, (int)($_GET['reply'] ?? 0)); ?>
    <form class="comment-form" id="comment-form" action="/comment" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>">
      <input type="hidden" name="parent_id" value="<?= $replyTo ?>">
      <?php if ($replyTo > 0): ?><p class="reply-note">Replying to comment #<?= $replyTo ?> <a href="/p/<?= (int)$post['id'] ?>#comment-form">Cancel</a></p><?php endif; ?>
      <label for="comment-body">Join the discussion</label>
      <textarea id="comment-body" name="body" rows="4" maxlength="10000" required placeholder="Share a thought..."></textarea>
      <button class="btn btn-primary" type="submit">Comment</button>
    </form>
  <?php else: ?>
    <p class="muted"><a href="/login">Sign in</a> to join the discussion.</p>
  <?php endif; ?>

  <div class="comment-list">
    <?php
    $roots = $childrenMap[0] ?? [];
    if (empty($roots)):
      ?><p class="muted">No comments yet.</p><?php
    else:
      foreach ($roots as $comment):
        $renderComment($comment);
      endforeach;
    endif;
    ?>
  </div>
</section>
