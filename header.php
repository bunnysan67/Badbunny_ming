<?php
// includes/header.php
if (!defined('IN_APP')) {
    // Determine base path depth for relative paths
}
$current_page = basename($_SERVER['PHP_SELF'], '.php');
$user = getCurrentUser($conn);
$unread = 0;
if ($user) {
    $uid  = (int)$user['id'];
    $r    = $conn->query("SELECT COUNT(*) as c FROM notifications WHERE user_id=$uid AND is_read=0");
    $unread = $r ? (int)$r->fetch_assoc()['c'] : 0;
}
$flash = getFlash();

// Detect if we're in /pages/ subfolder
$in_pages = strpos($_SERVER['PHP_SELF'], '/pages/') !== false;
$base     = $in_pages ? '../' : '';
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= isset($page_title) ? $page_title . ' — ' . SITE_NAME : SITE_NAME ?></title>
  <meta name="description" content="<?= isset($page_desc) ? $page_desc : 'Neon Dynasty — Where student talent meets enterprise demand.' ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="<?= $base ?>css/style.css">
  <link rel="stylesheet" href="<?= $base ?>css/animations.css">
  <style>
    /* Extra inline animations for header */
    @keyframes borderFlow {
      0%   { background-position:0% 50%; }
      50%  { background-position:100% 50%; }
      100% { background-position:0% 50%; }
    }
    .nav-logo { animation: none; }
    .nav-glow-line {
      position:absolute;bottom:0;left:0;right:0;height:1px;
      background:linear-gradient(90deg,transparent,#00ffcc,transparent);
      background-size:200% 100%;
      animation:borderFlow 3s linear infinite;
      opacity:.5;
    }
  </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
  <div class="container nav-inner">

    <!-- Logo -->
    <a href="<?= $base ?>index.php" class="nav-logo" style="text-decoration:none;">
      <span class="logo-char">龍</span>
      <span><?= SITE_NAME ?></span>
    </a>

    <!-- Desktop Links -->
    <div class="nav-links" id="nav-links">
      <a href="<?= $base ?>index.php"                              class="<?= $current_page=='index'        ?'active':'' ?>">Home</a>
      <a href="<?= $base ?>pages/gigs.php"                         class="<?= $current_page=='gigs'         ?'active':'' ?>">Browse</a>
      <a href="<?= $base ?>pages/freelancers.php"                  class="<?= $current_page=='freelancers'  ?'active':'' ?>">Talents</a>
      <a href="<?= $base ?>pages/categories.php"                   class="<?= $current_page=='categories'   ?'active':'' ?>">Categories</a>
      <?php if($user && $user['role']!='client'): ?>
      <a href="<?= $base ?>pages/post_gig.php"                     class="<?= $current_page=='post_gig'     ?'active':'' ?>">Post a Gig</a>
      <?php endif; ?>
      <?php if($user && $user['role']=='admin'): ?>
      <a href="<?= $base ?>pages/admin.php"                        class="<?= $current_page=='admin'        ?'active':'' ?>" style="color:var(--neon-gold);">⚡ Admin</a>
      <?php endif; ?>
    </div>

    <!-- Actions -->
    <div class="nav-actions">
      <?php if ($user): ?>
        <!-- Notifications -->
        <a href="<?= $base ?>pages/notifications.php" class="btn btn-outline btn-sm" style="padding:7px 12px;" data-tip="Notifications">
          🔔 <?php if($unread > 0): ?><span class="notif-badge"><?= $unread ?></span><?php endif; ?>
        </a>
        <!-- Messages -->
        <a href="<?= $base ?>pages/messages.php" class="btn btn-outline btn-sm" style="padding:7px 12px;" data-tip="Messages">
          💬
        </a>
        <!-- User dropdown -->
        <div class="dropdown">
          <button class="dropdown-trigger btn btn-outline btn-sm" style="gap:8px;">
            <?php if($user['avatar']): ?>
              <img src="<?= $base ?>uploads/avatars/<?= htmlspecialchars($user['avatar']) ?>" class="avatar avatar-sm" style="border:none;width:22px;height:22px;">
            <?php else: ?>
              <span style="color:var(--neon-cyan);">@<?= htmlspecialchars($user['username']) ?></span>
            <?php endif; ?>
            ▾
          </button>
          <div class="dropdown-menu">
            <div class="dropdown-item" style="cursor:default;">
              <span>👤</span>
              <div>
                <div style="color:var(--text-primary);font-size:.9rem;"><?= htmlspecialchars($user['full_name'] ?: $user['username']) ?></div>
                <div style="font-size:.72rem;color:var(--neon-gold);"><?= strtoupper($user['level']) ?></div>
              </div>
            </div>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item" href="<?= $base ?>pages/dashboard.php"><span>⚡</span> Dashboard</a>
            <a class="dropdown-item" href="<?= $base ?>pages/profile.php?id=<?= $user['id'] ?>"><span>👤</span> My Profile</a>
            <a class="dropdown-item" href="<?= $base ?>pages/orders.php"><span>📋</span> My Orders</a>
            <a class="dropdown-item" href="<?= $base ?>pages/wallet.php"><span>💰</span> Wallet</a>
            <a class="dropdown-item" href="<?= $base ?>pages/settings.php"><span>⚙️</span> Settings</a>
            <?php if($user['role']=='student'): ?>
            <a class="dropdown-item" href="<?= $base ?>pages/my_gigs.php"><span>🗂️</span> My Gigs</a>
            <?php endif; ?>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item" href="<?= $base ?>pages/logout.php" style="color:var(--neon-red);"><span>🔴</span> Logout</a>
          </div>
        </div>
      <?php else: ?>
        <a href="<?= $base ?>pages/login.php"    class="btn btn-outline btn-sm">Login</a>
        <a href="<?= $base ?>pages/register.php" class="btn btn-primary btn-sm">Join Dynasty</a>
      <?php endif; ?>

      <!-- Mobile toggle -->
      <button class="nav-toggle" id="nav-toggle" aria-label="Menu">☰</button>
    </div>

  </div>
  <div class="nav-glow-line"></div>
</nav>

<!-- Flash message -->
<?php if ($flash): ?>
<div class="flash-alert alert alert-<?= $flash['type'] ?>" style="position:fixed;top:72px;right:20px;z-index:1500;max-width:400px;min-width:260px;">
  <?= htmlspecialchars($flash['msg']) ?>
</div>
<?php endif; ?>
