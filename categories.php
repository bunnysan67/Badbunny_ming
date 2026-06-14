<?php
require_once '../includes/config.php';
$page_title = 'Categories';
$base = '../';

$cats_q = $conn->query("
  SELECT c.*,
    COUNT(g.id) as gig_count,
    (SELECT COUNT(DISTINCT g2.user_id) FROM gigs g2 WHERE g2.category_id=c.id AND g2.status='active') as seller_count
  FROM categories c
  LEFT JOIN gigs g ON g.category_id=c.id AND g.status='active'
  GROUP BY c.id ORDER BY gig_count DESC
");
$cats = $cats_q ? $cats_q->fetch_all(MYSQLI_ASSOC) : [];

// Top gig per category
$cat_top_gigs = [];
foreach ($cats as $cat) {
    $tq = $conn->query("
        SELECT g.*, u.username, u.full_name, u.avatar, u.level
        FROM gigs g JOIN users u ON g.user_id=u.id
        WHERE g.category_id={$cat['id']} AND g.status='active'
        ORDER BY g.rating DESC LIMIT 3
    ");
    $cat_top_gigs[$cat['id']] = $tq ? $tq->fetch_all(MYSQLI_ASSOC) : [];
}

include '../includes/header.php';
?>
<div class="page-header">
  <div class="container page-header-inner">
    <div class="section-eyebrow">DISCIPLINES</div>
    <h1>All Categories</h1>
    <p>Discover services across all disciplines in the Dynasty.</p>
  </div>
</div>
<section class="section" style="padding-top:40px;">
<div class="container">
  <div class="grid-2" style="gap:24px;">
    <?php foreach($cats as $cat): ?>
    <div class="card" style="padding:0;overflow:hidden;">
      <div style="padding:24px;background:linear-gradient(135deg,rgba(0,255,204,0.04),transparent);border-bottom:1px solid var(--border-dim);">
        <div style="display:flex;align-items:center;gap:14px;margin-bottom:12px;">
          <div style="font-size:2.5rem;width:56px;height:56px;display:flex;align-items:center;justify-content:center;background:rgba(0,255,204,0.06);border:1px solid var(--border-dim);border-radius:var(--radius);"><?= $cat['icon'] ?></div>
          <div>
            <h3 style="margin:0 0 4px;font-size:1.15rem;"><?= htmlspecialchars($cat['name']) ?></h3>
            <div style="display:flex;gap:12px;font-family:var(--font-mono);font-size:.72rem;color:var(--text-dim);">
              <span style="color:var(--neon-cyan);"><?= $cat['gig_count'] ?> gigs</span>
              <span><?= $cat['seller_count'] ?> sellers</span>
            </div>
          </div>
          <a href="gigs.php?cat=<?= $cat['id'] ?>" class="btn btn-outline btn-sm" style="margin-left:auto;">Browse →</a>
        </div>
      </div>
      <?php if(!empty($cat_top_gigs[$cat['id']])): ?>
      <div style="padding:16px 20px;">
        <div style="font-family:var(--font-mono);font-size:.7rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:1px;margin-bottom:10px;">Top Gigs</div>
        <?php foreach($cat_top_gigs[$cat['id']] as $tg): ?>
        <a href="gig.php?id=<?= $tg['id'] ?>" style="text-decoration:none;display:flex;gap:10px;align-items:center;padding:8px 0;border-bottom:1px solid rgba(255,255,255,0.03);">
          <?php if($tg['avatar']): ?>
          <img src="../uploads/avatars/<?= htmlspecialchars($tg['avatar']) ?>" class="avatar avatar-sm">
          <?php else: ?>
          <div class="avatar-placeholder avatar-sm" style="font-size:.8rem;"><?= strtoupper(substr($tg['username'],0,1)) ?></div>
          <?php endif; ?>
          <div style="flex:1;min-width:0;">
            <div style="font-size:.85rem;color:var(--text-primary);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($tg['title']) ?></div>
            <div style="font-size:.72rem;color:var(--text-dim);">by <?= htmlspecialchars($tg['full_name']?:$tg['username']) ?></div>
          </div>
          <span style="font-family:var(--font-mono);font-size:.85rem;color:var(--neon-cyan);flex-shrink:0;">¥<?= number_format($tg['price_basic'],0) ?></span>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
</div>
</section>
<?php include '../includes/footer.php'; ?>
