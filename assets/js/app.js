/* talknook - tiny progressive enhancement layer. Author: Vaibhav. GPL-3.0.
   No polling, no background requests, no external scripts. */

(function () {
  'use strict';
  document.documentElement.classList.remove('no-js');
  document.documentElement.classList.add('js');

  function initKindPicker() {
    var radios = document.querySelectorAll('.kind-picker input[name="kind"]');
    if (!radios.length) return;
    var panels = document.querySelectorAll('.kind-panel');
    function sync() {
      var selected = document.querySelector('.kind-picker input[name="kind"]:checked');
      var kind = selected ? selected.value : 'text';
      panels.forEach(function (panel) {
        var active = panel.dataset.kind === kind;
        panel.classList.toggle('active', active);
        panel.querySelectorAll('input, textarea, select').forEach(function (field) {
          field.disabled = !active;
        });
      });
    }
    radios.forEach(function (radio) { radio.addEventListener('change', sync); });
    sync();
  }

  function initReportDialog() {
    var dialog = document.getElementById('report-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') return;

    document.addEventListener('click', function (event) {
      var button = event.target.closest('.report-btn');
      if (!button) return;
      event.preventDefault();
      document.getElementById('report-type').value = button.dataset.reportType || 'post';
      document.getElementById('report-target').value = button.dataset.reportId || '0';
      document.getElementById('report-return').value = window.location.pathname + window.location.search + window.location.hash;
      dialog.showModal();
    });

    dialog.querySelectorAll('[data-close-dialog]').forEach(function (button) {
      button.addEventListener('click', function () { dialog.close(); });
    });
  }

  function initReplies() {
    document.addEventListener('click', function (event) {
      var button = event.target.closest('.reply-btn');
      if (!button) return;
      event.preventDefault();
      var id = button.dataset.reply;
      var form = document.querySelector('.comment-form');
      if (!form) return;
      var parent = form.querySelector('input[name="parent_id"]');
      if (parent) parent.value = id;
      var existing = form.querySelector('.reply-note');
      if (existing) existing.remove();
      var note = document.createElement('p');
      note.className = 'reply-note';
      var cancel = document.createElement('a');
      cancel.href = window.location.pathname + '#comment-form';
      cancel.textContent = 'Cancel';
      cancel.addEventListener('click', function (e) {
        e.preventDefault();
        if (parent) parent.value = '0';
        note.remove();
        history.replaceState(null, '', window.location.pathname + window.location.search + '#comment-form');
      });
      note.appendChild(document.createTextNode('Replying to comment #' + id + ' '));
      note.appendChild(cancel);
      var body = form.querySelector('textarea[name="body"]');
      form.insertBefore(note, body ? body.parentNode.querySelector('label[for="comment-body"]') || body : form.firstChild);
      history.replaceState(null, '', window.location.pathname + '?reply=' + encodeURIComponent(id) + '#comment-form');
      if (body) body.focus();
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initKindPicker();
    initReportDialog();
    initReplies();
  });
})();
