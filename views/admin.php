<?php /** talknook admin panel. Author: Vaibhav. License: GPL-3.0. */ ?>
<section class="page-head">
  <div><h1>Admin</h1><p class="muted">Site totals, reports and account roles.</p></div>
</section>

<div class="stat-grid">
  <?php foreach ($stats as $key => $value): ?>
    <div class="stat-card"><span class="stat-value"><?= number_short((int)$value) ?></span><span class="stat-label"><?= h($key) ?></span></div>
  <?php endforeach; ?>
</div>

<section class="card admin-section">
  <h2>Reports</h2>
  <?php if (empty($reports)): ?>
    <p class="muted">No reports.</p>
  <?php else: ?>
    <div class="admin-list">
      <?php foreach ($reports as $r): ?>
        <div class="admin-row">
          <div>
            <strong>#<?= (int)$r['id'] ?> · <?= h($r['target_type']) ?></strong>
            <span class="muted">by u/<?= h($r['reporter']) ?> · <?= h(ago((int)$r['created_at'])) ?></span>
            <p><?= h($r['reason']) ?></p>
            <p class="excerpt"><?= h(mb_substr((string)($r['excerpt'] ?? ''), 0, 140)) ?></p>
          </div>
          <div class="admin-actions">
            <form action="/moderate" method="post">
              <?= csrf_field() ?><input type="hidden" name="type" value="report"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="resolve">
              <button class="btn btn-small" type="submit">Resolve</button>
            </form>
            <form action="/moderate" method="post">
              <?= csrf_field() ?><input type="hidden" name="type" value="report"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="dismiss">
              <button class="btn btn-small" type="submit">Dismiss</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section class="card admin-section">
  <h2>Accounts</h2>
  <div class="table-scroll">
    <table class="data-table">
      <thead><tr><th>ID</th><th>User</th><th>Email</th><th>Karma</th><th>Role</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= (int)$u['id'] ?></td>
          <td><a href="/u/<?= h($u['username']) ?>">u/<?= h($u['username']) ?></a></td>
          <td><?= h($u['email']) ?></td>
          <td><?= number_short((int)$u['karma']) ?></td>
          <td>
            <form class="inline-form" action="/moderate" method="post">
              <?= csrf_field() ?><input type="hidden" name="type" value="user"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
              <select name="role">
                <?php foreach (['user', 'moderator', 'admin'] as $role): ?><option value="<?= $role ?>" <?= $u['role'] === $role ? 'selected' : '' ?>><?= $role ?></option><?php endforeach; ?>
              </select>
              <button class="btn btn-small" type="submit">Set</button>
            </form>
          </td>
          <td><?= h(ago((int)$u['created_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="card admin-section">
  <h2>Communities</h2>
  <ul class="admin-communities">
    <?php foreach ($communities as $c): ?><li><a href="/c/<?= h($c['slug']) ?>">r/<?= h($c['title']) ?></a> <span class="muted">/<?= h($c['slug']) ?></span></li><?php endforeach; ?>
  </ul>
</section>
