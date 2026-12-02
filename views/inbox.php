<?php /** talknook private messages. Author: Vaibhav. License: GPL-3.0. */ ?>
<section class="page-head">
  <div><h1>Inbox</h1><p class="muted">Private messages between members.</p></div>
</section>

<div class="inbox-grid">
  <section class="card">
    <h2>New message</h2>
    <form class="stack-form" action="/message" method="post">
      <?= csrf_field() ?>
      <label for="to">To <span class="hint">username</span></label>
      <input id="to" name="to" type="text" required maxlength="32" value="<?= h($_GET['to'] ?? '') ?>">
      <label for="subject">Subject</label>
      <input id="subject" name="subject" type="text" maxlength="200">
      <label for="body">Message</label>
      <textarea id="body" name="body" rows="4" maxlength="10000" required></textarea>
      <button class="btn btn-primary" type="submit">Send message</button>
    </form>
  </section>

  <section>
    <h2>Conversations</h2>
    <?php if (empty($messages)): ?>
      <div class="empty-state"><p>No messages yet.</p></div>
    <?php else: ?>
      <div class="message-list">
        <?php foreach ($messages as $m): ?>
          <a class="message-row <?= $opened !== null && (int)$opened['id'] === (int)$m['id'] ? 'active' : '' ?>" href="/inbox?view=<?= (int)$m['id'] ?>">
            <strong><?= h($m['from_name']) ?> → <?= h($m['to_name']) ?></strong>
            <span><?= h(mb_substr((string)$m['subject'] !== '' ? $m['subject'] : $m['body'], 0, 80)) ?></span>
            <time><?= h(ago((int)$m['created_at'])) ?></time>
            <?php if ($m['read_at'] === null && (int)$m['to_user_id'] === (int)Auth::id()): ?><span class="unread-dot" aria-label="Unread"></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
      <?php if ($opened !== null): ?>
        <article class="card message-open">
          <h3><?= h($opened['subject'] !== '' ? $opened['subject'] : 'Message') ?></h3>
          <p class="muted">From u/<?= h($opened['from_name']) ?> to u/<?= h($opened['to_name']) ?> · <?= h(ago((int)$opened['created_at'])) ?></p>
          <div class="post-prose"><?= format_body((string)$opened['body']) ?></div>
        </article>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</div>
