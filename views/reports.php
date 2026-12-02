<?php /** talknook moderation queue. Author: Vaibhav. License: GPL-3.0. */ ?>
<section class="page-head">
  <div><h1>Moderation queue</h1><p class="muted">Reports for communities you moderate. No automatic filters - human review only.</p></div>
</section>

<section class="card admin-section">
  <?php if (empty($reports)): ?>
    <p class="muted">No open reports.</p>
  <?php else: ?>
    <div class="admin-list">
      <?php foreach ($reports as $r): ?>
        <div class="admin-row">
          <div>
            <strong>#<?= (int)$r['id'] ?> · <?= h($r['target_type']) ?></strong>
            <span class="muted">
              by u/<?= h($r['reporter']) ?>
              <?php if (!empty($r['community_slug'])): ?>· r/<?= h($r['community_slug']) ?><?php endif; ?>
              · <?= h(ago((int)$r['created_at'])) ?>
            </span>
            <p><?= h($r['reason']) ?></p>
            <p class="excerpt"><?= h(mb_substr((string)($r['excerpt'] ?? ''), 0, 180)) ?></p>
          </div>
          <div class="admin-actions">
            <?php if ($r['target_type'] === 'post' || $r['target_type'] === 'comment'): ?>
              <form action="/moderate" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="<?= h($r['target_type']) ?>">
                <input type="hidden" name="id" value="<?= (int)$r['target_id'] ?>">
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="return" value="/reports">
                <button class="btn btn-small" type="submit">Remove content</button>
              </form>
            <?php endif; ?>
            <form action="/moderate" method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="type" value="report">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <input type="hidden" name="action" value="resolve">
              <input type="hidden" name="return" value="/reports">
              <button class="btn btn-small" type="submit">Resolve</button>
            </form>
            <form action="/moderate" method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="type" value="report">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <input type="hidden" name="action" value="dismiss">
              <input type="hidden" name="return" value="/reports">
              <button class="btn btn-small" type="submit">Dismiss</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
