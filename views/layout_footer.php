<?php /** talknook layout footer. Author: Vaibhav. License: GPL-3.0. */ ?>
  </main>
</div>

<footer class="footer">
  <div class="footer-inner">
    <span>talknook - built for fast, open discussion.</span>
    <span>Author: Vaibhav · <a href="https://github.com/thisisforlearn" rel="noopener" target="_blank">GitHub</a> · <a href="https://gitlab.com/neko-meow" rel="noopener" target="_blank">GitLab</a> · <a href="https://huggingface.co/neko-i-am-a-cat" rel="noopener" target="_blank">Hugging Face</a></span>
    <span><a href="https://www.gnu.org/licenses/gpl-3.0.en.html" rel="noopener" target="_blank">GNU GPL v3</a> · © <?= date('Y') ?> Vaibhav</span>
  </div>
</footer>

<dialog id="report-dialog" class="report-dialog" aria-labelledby="report-dialog-title">
  <form action="/report" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="type" id="report-type" value="post">
    <input type="hidden" name="target_id" id="report-target" value="0">
    <input type="hidden" name="return" id="report-return" value="<?= h(request_path()) ?>">
    <h2 id="report-dialog-title">Report to moderators</h2>
    <p class="muted">No automatic filters. A human moderator will review this.</p>
    <label for="report-reason">Reason</label>
    <textarea id="report-reason" name="reason" maxlength="300" required rows="3"></textarea>
    <div class="dialog-actions">
      <button type="button" class="btn" data-close-dialog>Cancel</button>
      <button type="submit" class="btn btn-primary">Send report</button>
    </div>
  </form>
</dialog>
</body>
</html>
