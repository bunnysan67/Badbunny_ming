<?php
require_once '../includes/config.php';
$page_title = 'My Gigs';
$base = '../';
if (!isLoggedIn()) redirect('../pages/login.php');
$user = getCurrentUser($conn);
$uid  = (int)$user['id'];
if ($user['role']=='client') { setFlash('error','Clients cannot manage gigs.'); redirect('dashboard.php'); }

// Handle actions
if (isset($_GET['pause'])) {
    $gid = (int)$_GET['pause'];
    $conn->query("UPDATE gigs SET status=IF(status='active','paused','active') WHERE id=$gid AND user_id=$uid");
    setFlash('success','Gig status toggled.');
    redirect('my_gigs.php');
}
if (isset($_GET['delete'])) {
    $gid = (int)$_GET['delete'];
    $conn->query("DELETE FROM gigs WHERE id=$gid AND user_id=$uid");
    setFlash('success','Gig deleted.');
    redirect('my_gigs.php');
}

$gigs_q = $conn->query("
  SELECT g.*, c.name as cat_name, c.icon as cat_icon,
    (SELECT COUNT(*) FROM orders WHERE gig_id=g.id) as total_orders,
    (SELECT COUNT(*) FROM orders WHERE gig_id=g.id AND status='completed') as done_orders,
    (SELECT SUM(price) FROM orders WHERE gig_id=g.id AND status='completed') as revenue
  FROM gigs g JOIN categories c ON g.category_id=c.id
  WHERE g.user_id=$uid ORDER BY g.created_at DESC
");
$gigs = $gigs_q ? $gigs_q->fetch_all(MYSQLI_ASSOC) : [];

include '../includes/header.php';
?>
<div class="page-header">
  <div class="container page-header-inner">
    <div class="section-eyebrow">MY SERVICES</div>
    <h1>My Gigs</h1>
    <p><?= count($gigs) ?> gig<?= count($gigs)!=1?'s':'' ?> listed</p>
  </div>
</div>
<section class="section" style="padding-top:40px;">
<div class="container">
  <div style="display:flex;justify-content:flex-end;margin-bottom:20px;">
    <a href="post_gig.php" class="btn btn-primary">⚡ Post New Gig</a>
  </div>
  <?php if(empty($gigs)): ?>
  <div class="empty-state">
    <div class="empty-icon">🗂️</div>
    <h3>No gigs yet</h3>
    <p>Create your first gig and start earning!</p>
    <a href="post_gig.php" class="btn btn-primary">Post a Gig</a>
  </div>
  <?php else: ?>
  <div style="display:flex;flex-direction:column;gap:16px;">
    <?php foreach($gigs as $g): ?>
    <div class="card" style="padding:20px;display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap;">
      <!-- Thumbnail -->
      <div style="width:100px;height:72px;overflow:hidden;border-radius:var(--radius);border:1px solid var(--border-dim);flex-shrink:0;background:var(--bg-card);display:flex;align-items:center;justify-content:center;">
        <?php if($g['cover_image']): ?>
        <img src="../uploads/<?= htmlspecialchars($g['cover_image']) ?>" style="width:100%;height:100%;object-fit:cover;">
        <?php else: ?>
        <span style="font-size:2rem;"><?= $g['cat_icon'] ?></span>
        <?php endif; ?>
      </div>
      <!-- Info -->
      <div style="flex:1;min-width:200px;">
        <div style="font-family:var(--font-serif);font-size:1rem;color:var(--text-primary);margin-bottom:6px;"><?= htmlspecialchars($g['title']) ?></div>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:8px;">
          <span class="badge badge-cyan"><?= htmlspecialchars($g['cat_name']) ?></span>
          <span class="status-badge status-<?= $g['status'] ?>"><?= $g['status'] ?></span>
        </div>
        <div style="display:flex;gap:20px;font-size:.8rem;color:var(--text-dim);">
          <span>👁 <?= $g['views'] ?> views</span>
          <span>📋 <?= $g['total_orders'] ?> orders</span>
          <span>✅ <?= $g['done_orders'] ?> completed</span>
          <span style="color:var(--neon-cyan);">¥<?= number_format($g['revenue']??0,0) ?> earned</span>
        </div>
      </div>
      <!-- Price -->
      <div style="text-align:right;flex-shrink:0;">
        <div style="font-family:var(--font-mono);font-size:1.2rem;color:var(--neon-cyan);margin-bottom:8px;">from ¥<?= number_format($g['price_basic'],0) ?></div>
        <div style="display:flex;gap:8px;justify-content:flex-end;">
          <a href="gig.php?id=<?= $g['id'] ?>" class="btn btn-outline btn-sm">View</a>
          <a href="post_gig.php?edit=<?= $g['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
          <a href="?pause=<?= $g['id'] ?>" class="btn btn-outline btn-sm" onclick="return confirm('Toggle gig status?')"><?= $g['status']=='active'?'Pause':'Resume' ?></a>
          <a href="?delete=<?= $g['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this gig? This cannot be undone.')">Delete</a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
</section>
<?php include '../includes/footer.php'; ?>
