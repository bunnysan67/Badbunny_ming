<?php
require_once '../includes/config.php';
$page_title = 'My Wishlist';
$base = '../';
if (!isLoggedIn()) redirect('../pages/login.php');
$uid = (int)$_SESSION['user_id'];

$wq = $conn->query("
  SELECT g.*, u.username, u.full_name, u.avatar, u.level,
         c.name as cat_name, c.icon as cat_icon
  FROM wishlist w
  JOIN gigs g ON w.gig_id=g.id
  JOIN users u ON g.user_id=u.id
  JOIN categories c ON g.category_id=c.id
  WHERE w.user_id=$uid
  ORDER BY w.created_at DESC
");
$wishlist = $wq ? $wq->fetch_all(MYSQLI_ASSOC) : [];
include '../includes/header.php';
?>
<div class="page-header">
  <div class="container page-header-inner">
    <div class="section-eyebrow">SAVED SERVICES</div>
    <h1>My Wishlist ❤️</h1>
    <p><?= count($wishlist) ?> saved gig<?= count($wishlist)!=1?'s':'' ?></p>
  </div>
</div>
<section class="section" style="padding-top:40px;">
<div class="container">
  <?php if(empty($wishlist)): ?>
  <div class="empty-state">
    <div class="empty-icon">❤️</div>
    <h3>Wishlist is empty</h3>
    <p>Save gigs you like by clicking the heart icon.</p>
    <a href="../pages/gigs.php" class="btn btn-primary">Browse Gigs</a>
  </div>
  <?php else: ?>
  <div class="grid-4">
    <?php foreach($wishlist as $gig): ?>
    <?php include '../includes/gig_card.php'; ?>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
</section>
<?php include '../includes/footer.php'; ?>
