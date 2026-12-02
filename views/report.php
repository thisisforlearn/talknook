<?php /** talknook report form. Author: Vaibhav. License: GPL-3.0. */ ?>
<section class="page-head">
  <div><h1>Report to moderators</h1><p class="muted">No automatic filters. A human moderator will review this.</p></div>
</section>

<form class="card stack-form" action="/report" method="post">
  <?= csrf_field() ?>
  <input type="hidden" name="type" value="<?= h($type) ?>">
  <input type="hidden" name="target_id" value="<?= (int)$targetId ?>">
  <input type="hidden" name="return" value="<?= h($return) ?>">
  <label for="reason">Reason</label>
  <textarea id="reason" name="reason" maxlength="300" required rows="4" placeholder="What should moderators know?"></textarea>
  <div class="form-actions">
    <button class="btn btn-primary" type="submit">Send report</button>
    <a class="btn" href="<?= h($return) ?>">Cancel</a>
  </div>
</form>
