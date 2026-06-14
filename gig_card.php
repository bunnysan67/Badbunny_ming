<?php
// includes/gig_card.php
// Expects: $gig array with all fields + u.username, u.avatar, u.level, cat_name, cat_icon
// $base variable should be set by parent
if (!isset($base)) $base = (strpos($_SERVER['PHP_SELF'],'/pages/')!==false) ? '../' : '';

// Check if in wishlist
$in_wishlist = false;
if (isLoggedIn()) {
    $uid = (int)$_SESSION['user_id'];
    $gid = (int)$gig['id'];
    $wq  = $conn->query("SELECT id FROM wishlist WHERE user_id=$uid AND gig_id=$gid");
    $in_wishlist = $wq && $wq->num_rows > 0;
}
?>
<div class="card gig-card" onclick="window.location='<?= $base ?>pages/gig.php?id=<?= $gig['id'] ?>'">
  <!-- Thumbnail -->
  <div class="gig-thumb">
    <?php if($gig['cover_image']): ?>
      <img src="<?= $base ?>uploads/<?= htmlspecialchars($gig['cover_image']) ?>" alt="<?= htmlspecialchars($gig['title']) ?>" loading="lazy">
    <?php else: ?>
      <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#0d0d22,#1a1a40);">
        <span style="font-size:3rem;opacity:.5;"><?= $gig['cat_icon'] ?? '⚡' ?></span>
      </div>
    <?php endif; ?>
    <div class="gig-cat-badge"><?= htmlspecialchars($gig['cat_name'] ?? '') ?></div>
    <button class="wishlist-btn <?= $in_wishlist?'active':'' ?>" data-gig="<?= $gig['id'] ?>" onclick="event.stopPropagation()">
      <?= $in_wishlist ? '❤️' : '🤍' ?>
    </button>
  </div>

  <!-- Body -->
  <div class="card-body" style="padding:14px;">
    <!-- Seller -->
    <div class="gig-seller-info">
      <?php if($gig['avatar']): ?>
        <img src="<?= $base ?>uploads/avatars/<?= htmlspecialchars($gig['avatar']) ?>" alt="" loading="lazy">
      <?php else: ?>
        <div class="avatar-placeholder" style="width:32px;height:32px;font-size:.9rem;">
          <?= strtoupper(substr($gig['username']??'?',0,1)) ?>
        </div>
      <?php endif; ?>
      <span class="gig-seller-name"><?= htmlspecialchars($gig['full_name'] ?: ($gig['username']??'')) ?></span>
      <span class="badge gig-seller-level level-<?= strtolower($gig['level']??'beginner') ?>"><?= $gig['level']??'Beginner' ?></span>
    </div>

    <!-- Title -->
    <div class="gig-title"><?= htmlspecialchars($gig['title']) ?></div>

    <!-- Rating -->
    <div class="flex-between">
      <div class="gig-rating">
        <span class="stars">★</span>
        <strong style="color:var(--text-primary);font-size:.88rem;"><?= number_format($gig['rating'],1) ?></strong>
        <span style="color:var(--text-dim);font-size:.78rem;">(<?= (int)$gig['orders_count'] ?>)</span>
      </div>
      <div style="font-family:var(--font-mono);font-size:.72rem;color:var(--text-dim);">
        <?= (int)$gig['delivery_days'] ?>d
      </div>
    </div>
  </div>

  <!-- Price -->
  <div class="card-footer" style="display:flex;justify-content:space-between;align-items:center;padding:10px 14px;">
    <span style="font-family:var(--font-mono);font-size:.72rem;color:var(--text-dim);">STARTING AT</span>
    <span class="gig-price">¥<?= number_format($gig['price_basic'],0) ?></span>
  </div>
</div>
