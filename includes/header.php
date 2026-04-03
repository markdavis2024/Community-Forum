<?php
// includes/header.php
if (!isset($pageTitle)) $pageTitle = SITE_NAME;
$user    = auth();
$flash   = flashGet();
$current = basename($_SERVER['PHP_SELF']);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= e($pageTitle) ?> — <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<header class="topbar">
  <div class="topbar-inner">
    <!-- Logo -->
    <a href="<?= BASE_URL ?>/index.php" class="logo">
      <div class="logo-mark">NF</div>
      <span class="logo-text">Nexus<strong>Forum</strong></span>
    </a>

    <!-- Nav -->
    <nav class="main-nav" id="mainNav">
      <a href="<?= BASE_URL ?>/index.php"   class="nav-link <?= $current==='index.php'  ?'active':'' ?>">Home</a>
      <a href="<?= BASE_URL ?>/threads.php" class="nav-link <?= $current==='threads.php'?'active':'' ?>">Discussions</a>
      <?php if($user && $user['role']==='admin'): ?>
      <a href="<?= BASE_URL ?>/admin.php"   class="nav-link <?= $current==='admin.php'  ?'active':'' ?>">Admin</a>
      <?php endif; ?>
    </nav>

    <!-- Right side -->
    <div class="topbar-right" id="topbarRight">
      <?php if($user): ?>
        <a href="<?= BASE_URL ?>/new-thread.php" class="btn btn-primary btn-sm">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          New Thread
        </a>
        <div class="user-menu" id="userMenu">
          <button class="user-menu-trigger" onclick="toggleUserMenu()" aria-label="Account menu">
            <img src="<?= avatarUrl($user['avatar'],$user['username']) ?>" class="topbar-avatar" alt="">
            <span class="topbar-name"><?= e($user['username']) ?></span>
            <svg class="chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
          </button>
          <div class="user-dropdown" id="userDropdown">
            <div class="dropdown-header">
              <img src="<?= avatarUrl($user['avatar'],$user['username']) ?>" class="dropdown-avatar" alt="">
              <div>
                <div class="dropdown-name"><?= e($user['username']) ?></div>
                <div class="dropdown-email"><?= e($user['email']) ?></div>
              </div>
            </div>
            <div class="dropdown-divider"></div>
            <a href="<?= BASE_URL ?>/profile.php?id=<?= $user['id'] ?>" class="dropdown-item">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>My Profile
            </a>
            <a href="<?= BASE_URL ?>/profile-edit.php" class="dropdown-item">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4z"/></svg>Edit Profile
            </a>
            <div class="dropdown-divider"></div>
            <a href="<?= BASE_URL ?>/logout.php" class="dropdown-item danger">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>Sign Out
            </a>
          </div>
        </div>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/login.php"    class="btn btn-ghost btn-sm">Sign In</a>
        <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary btn-sm">Register Free</a>
      <?php endif; ?>
    </div>

    <!-- Hamburger -->
    <button class="hamburger" id="hamburger" onclick="toggleMobileMenu()" aria-label="Toggle menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</header>

<?php if($flash): ?>
<div class="flash-bar flash-<?= e($flash['type']) ?>" id="flashBar">
  <?php if($flash['type']==='success'): ?>
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
  <?php else: ?>
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
  <?php endif; ?>
  <span><?= e($flash['msg']) ?></span>
  <button class="flash-close" onclick="document.getElementById('flashBar').remove()">✕</button>
</div>
<?php endif; ?>

<main class="page-main">
