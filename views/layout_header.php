<?php
/** talknook layout header. Author: Vaibhav. License: GPL-3.0. */
$configured = is_array($GLOBALS['talknook_config'] ?? null);
$user = $configured ? Auth::user() : null;
$sidebarCommunities = $configured ? ($communities ?? Store::communities()) : [];
$unreadMessages = 0;
$unreadNotes = 0;
if ($configured && $user !== null) {
    $uid = (int)$user['id'];
    $cache = $_SESSION['unread_cache'] ?? null;
    $fresh = is_array($cache) && ($cache['uid'] ?? 0) === $uid && ((int)($cache['at'] ?? 0)) > (time() - 60);
    if ($fresh) {
        $unreadMessages = (int)($cache['messages'] ?? 0);
        $unreadNotes = (int)($cache['notes'] ?? 0);
    } else {
        $unreadMessages = Store::unreadMessages($uid);
        $unreadNotes = Store::unreadNotifications($uid);
        $_SESSION['unread_cache'] = ['uid' => $uid, 'at' => time(), 'messages' => $unreadMessages, 'notes' => $unreadNotes];
    }
}
?>
<!doctype html>
<html lang="en" class="no-js">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="talknook - fast, community-driven discussions.">
  <meta name="theme-color" content="#f6f2e9">
  <meta name="color-scheme" content="light">
  <title><?= h($page_title ?? 'talknook') ?></title>
  <link rel="icon" href="<?= h(asset('/assets/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= h(asset('/assets/css/app.css')) ?>">
  <script src="<?= h(asset('/assets/js/app.js')) ?>" defer></script>
</head>
<body>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="/">talknook<span class="brand-dot">.</span></a>

    <form class="searchbox" action="/search" method="get" role="search">
      <input type="search" name="q" placeholder="Search posts" value="<?= h($_GET['q'] ?? '') ?>" aria-label="Search posts">
      <button type="submit" class="search-btn" aria-label="Submit search">Go</button>
    </form>

    <nav class="topnav" aria-label="Account">
      <?php if ($user !== null): ?>
        <a class="nav-link" href="/submit">+ Post</a>
        <a class="nav-link icon-link" href="/notifications" title="Notifications">Notes<?php if ($unreadNotes > 0): ?><span class="badge"><?= $unreadNotes ?></span><?php endif; ?></a>
        <a class="nav-link icon-link" href="/inbox" title="Inbox">Inbox<?php if ($unreadMessages > 0): ?><span class="badge"><?= $unreadMessages ?></span><?php endif; ?></a>
        <a class="nav-user" href="/u/<?= h($user['username']) ?>"><?= h($user['username']) ?> <span class="karma"><?= number_short((int)$user['karma']) ?></span></a>
        <?php if ($user['role'] === 'admin'): ?><a class="nav-link" href="/admin">Admin</a><?php endif; ?>
        <form class="inline-form" action="/logout" method="post"><?= csrf_field() ?><button class="link-btn" type="submit">Sign out</button></form>
      <?php else: ?>
        <a class="nav-link" href="/login">Sign in</a>
        <a class="btn btn-primary btn-small" href="/register">Create account</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<div class="shell">
  <?php if ($configured): ?>
  <aside class="sidebar" aria-label="Communities">
    <section class="side-card">
      <h2 class="side-title">Communities</h2>
      <ul class="community-list">
        <?php if (empty($sidebarCommunities)): ?>
          <li class="muted">No communities yet.</li>
        <?php else: ?>
          <?php foreach ($sidebarCommunities as $c): ?>
            <li><a href="/c/<?= h($c['slug']) ?>">r/<?= h($c['title']) ?><?php if (isset($c['members'])): ?><span class="side-count"><?= number_short((int)$c['members']) ?></span><?php endif; ?></a></li>
          <?php endforeach; ?>
        <?php endif; ?>
      </ul>
      <?php if ($user !== null): ?><a class="side-action" href="/new">+ Create community</a><?php else: ?><a class="side-action" href="/register">Join to create one</a><?php endif; ?>
    </section>

    <section class="side-card side-links">
      <a href="/">Home</a>
      <a href="/?sort=new">New</a>
      <a href="/?sort=top">Top</a>
      <?php if ($user !== null): ?><a href="/saved">Saved</a><?php endif; ?>
      <a href="/settings">Settings</a>
    </section>

    <section class="side-card side-meta">
      <p>Author: <strong>Vaibhav</strong></p>
      <p><a href="https://github.com/thisisforlearn" rel="noopener" target="_blank">GitHub</a> · <a href="https://gitlab.com/neko-meow" rel="noopener" target="_blank">GitLab</a></p>
      <p class="muted">GPL-3.0 · © <?= date('Y') ?></p>
    </section>
  </aside>
  <?php endif; ?>

  <main class="main">
    <?php foreach (take_flashes() as $flash): ?>
      <?php $isAlert = in_array($flash['type'], ['error', 'warn'], true); ?>
      <div class="flash flash-<?= h($flash['type']) ?>" role="<?= $isAlert ? 'alert' : 'status' ?>"><?= h($flash['message']) ?></div>
    <?php endforeach; ?>
