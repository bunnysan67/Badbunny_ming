<?php
require_once '../includes/config.php';
$page_title = 'Notifications';
$base = '../';
if (!isLoggedIn()) redirect('../pages/login.php');
$uid = (int)$_SESSION['user_id'];

// Mark all read
if (isset($_GET['mark_all'])) {
    $conn->query("UPDATE notifications SET is_read=1 WHERE user_id=$uid");
    redirect('notifications.php');
}
if (isset($_GET['mark'])) {
    $nid = (int)$_GET['mark'];
    $conn->query("UPDATE notifications SET is_read=1 WHERE id=$nid AND user_id=$uid");
    $link = $conn->query("SELECT link FROM notifications WHERE id=$nid")->fetch_assoc()['link'] ?? 'notifications.php';
    redirect($link ?: 'notifications.php');
}

$nq = $conn->query("SELECT * FROM notifications WHERE user_id=$uid ORDER BY created_at DESC LIMIT 50");
$notifs = $nq ? $nq->fetch_all(MYSQLI_ASSOC) : [];
$unread_count = count(array_filter($notifs, fn($n) => !$n['is_read']));

$type_icons = ['order'=>'📋','message'=>'💬','review'=>'⭐','payment'=>'💰','info'=>'ℹ️','warning'=>'⚠️','success'=>'✅'];

include '../includes/header.php';
?>
<div class="page-header">
  <div class="container page-header-inner">
    <div class="section-eyebrow">ALERTS</div>
    <h1>Notifications <?php if($unread_count): ?><span class="notif-badge" style="font-size:1rem;padding:4px 12px;"><?= $unread_count ?> new</span><?php endif; ?></h1>
  </div>
</div>
<section class="section" style="padding-top:40px;">
<div class="container" style="max-width:720px;">
  <div style="display:flex;justify-content:flex-end;margin-bottom:16px;">
    <?php if($unread_count>0): ?>
    <a href="?mark_all=1" class="btn btn-outline btn-sm">✓ Mark all as read</a>
    <?php endif; ?>
  </div>
  <?php if(empty($notifs)): ?>
  <div class="empty-state">
    <div class="empty-icon">🔔</div>
    <h3>No notifications</h3>
    <p>You're all caught up!</p>
  </div>
  <?php else: ?>
  <div style="display:flex;flex-direction:column;gap:8px;">
    <?php foreach($notifs as $n): ?>
    <a href="notifications.php?mark=<?= $n['id'] ?>" style="text-decoration:none;">
      <div class="card" style="padding:16px 20px;display:flex;gap:14px;align-items:flex-start;<?= !$n['is_read']?'border-color:rgba(0,255,204,0.25);background:rgba(0,255,204,0.02)':'' ?>">
        <div style="font-size:1.4rem;flex-shrink:0;margin-top:2px;"><?= $type_icons[$n['type']] ?? '🔔' ?></div>
        <div style="flex:1;">
          <div style="font-weight:600;color:<?= !$n['is_read']?'var(--text-primary)':'var(--text-secondary)' ?>;margin-bottom:3px;"><?= htmlspecialchars($n['title']) ?></div>
          <?php if($n['body']): ?><div style="font-size:.85rem;color:var(--text-dim);"><?= htmlspecialchars($n['body']) ?></div><?php endif; ?>
          <div style="font-size:.72rem;color:var(--text-dim);margin-top:4px;"><?= timeAgo($n['created_at']) ?></div>
        </div>
        <?php if(!$n['is_read']): ?><div class="notif-dot" style="margin-top:6px;flex-shrink:0;"></div><?php endif; ?>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
</section>
<?php include '../includes/footer.php'; ?>
