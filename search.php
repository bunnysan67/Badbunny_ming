<?php
require_once '../includes/config.php';
$page_title = 'Search Results';
$base = '../';

$q = clean($conn, $_GET['q'] ?? '');
if (!$q) redirect('../pages/gigs.php');

// Search gigs
$gigs_q = $conn->query("
  SELECT g.*, u.username, u.full_name, u.avatar, u.level,
         c.name as cat_name, c.icon as cat_icon
  FROM gigs g JOIN users u ON g.user_id=u.id JOIN categories c ON g.category_id=c.id
  WHERE g.status='active' AND (g.title LIKE '%$q%' OR g.tags LIKE '%$q%' OR g.description LIKE '%$q%')
  ORDER BY g.views DESC LIMIT 16
");
$gigs = $gigs_q ? $gigs_q->fetch_all(MYSQLI_ASSOC) : [];

// Search freelancers
$fl_q = $conn->query("
  SELECT * FROM users
  WHERE role='student' AND is_active=1
  AND (username LIKE '%$q%' OR full_name LIKE '%$q%' OR skills LIKE '%$q%' OR university LIKE '%$q%')
  LIMIT 6
");
$freelancers = $fl_q ? $fl_q->fetch_all(MYSQLI_ASSOC) : [];

include '../includes/header.php';
?>
<div class="page-header">
  <div class="container page-header-inner">
    <div class="section-eyebrow">SEARCH RESULTS</div>
    <h1>Results for "<?= htmlspecialchars($q) ?>"</h1>
    <p><?= count($gigs) ?> gig<?= count($gigs)!=1?'s':'' ?> and <?= count($freelancers) ?> talent<?= count($freelancers)!=1?'s':'' ?> found.</p>
  </div>
</div>
<section class="section" style="padding-top:40px;">
<div class="container">
  <form action="search.php" method="GET" class="search-bar" style="max-width:580px;margin-bottom:40px;">
    <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Search gigs, skills, freelancers...">
    <button type="submit">⚡ SEARCH</button>
  </form>

  <?php if(!empty($freelancers)): ?>
  <div style="margin-bottom:40px;">
    <div class="section-head"><div><div class="section-eyebrow">TALENTS</div><h2>Matching Freelancers</h2></div><a href="freelancers.php?q=<?= urlencode($q) ?>" class="btn btn-outline btn-sm">See All →</a></div>
    <div class="grid-3">
      <?php foreach($freelancers as $fl): ?>
      <a href="profile.php?id=<?= $fl['id'] ?>" style="text-decoration:none;">
        <div class="card" style="padding:18px;display:flex;gap:14px;align-items:center;">
          <?php if($fl['avatar']): ?>
          <img src="../uploads/avatars/<?= htmlspecialchars($fl['avatar']) ?>" class="avatar avatar-md">
          <?php else: ?>
          <div class="avatar-placeholder avatar-md" style="font-size:1.2rem;flex-shrink:0;"><?= strtoupper(substr($fl['username'],0,1)) ?></div>
          <?php endif; ?>
          <div>
            <div style="color:var(--text-primary);font-weight:600;"><?= htmlspecialchars($fl['full_name']?:$fl['username']) ?></div>
            <div class="badge badge-gold level-<?= strtolower($fl['level']) ?>" style="margin-top:4px;"><?= $fl['level'] ?></div>
            <?php if($fl['skills']): ?>
            <div style="font-size:.72rem;color:var(--text-dim);margin-top:4px;"><?= htmlspecialchars(substr($fl['skills'],0,40)) ?>...</div>
            <?php endif; ?>
          </div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if(!empty($gigs)): ?>
  <div>
    <div class="section-head"><div><div class="section-eyebrow">SERVICES</div><h2>Matching Gigs</h2></div><a href="gigs.php?q=<?= urlencode($q) ?>" class="btn btn-outline btn-sm">See All →</a></div>
    <div class="grid-4">
      <?php foreach($gigs as $gig): ?>
      <?php include '../includes/gig_card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
  <?php elseif(empty($freelancers)): ?>
  <div class="empty-state">
    <div class="empty-icon">🔍</div>
    <h3>No results found</h3>
    <p>Try different keywords or browse all categories.</p>
    <a href="gigs.php" class="btn btn-outline">Browse All Gigs</a>
  </div>
  <?php endif; ?>
</div>
</section>
<?php include '../includes/footer.php'; ?>
