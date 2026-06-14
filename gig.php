<?php
require_once '../includes/config.php';
$page_title = 'Gig Details';
$base = '../';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect('../pages/gigs.php'); }

$q = $conn->query("
  SELECT g.*, u.id as seller_id, u.username, u.full_name, u.avatar, u.bio,
         u.level, u.rating as u_rating, u.total_reviews, u.skills,
         u.university, u.is_verified, u.joined_at, u.total_earned,
         c.name as cat_name, c.icon as cat_icon
  FROM gigs g
  JOIN users u ON g.user_id=u.id
  JOIN categories c ON g.category_id=c.id
  WHERE g.id=$id
");
if (!$q || $q->num_rows==0) { setFlash('error','Gig not found.'); redirect('../pages/gigs.php'); }
$gig    = $q->fetch_assoc();
$seller = $gig; // combined
$page_title = htmlspecialchars($gig['title']);

// Increment views
$conn->query("UPDATE gigs SET views=views+1 WHERE id=$id");

// Gallery
$gallery = $gig['gallery'] ? json_decode($gig['gallery'], true) : [];

// Reviews
$reviews_q = $conn->query("
  SELECT r.*, u.username, u.full_name, u.avatar
  FROM reviews r JOIN users u ON r.reviewer_id=u.id
  WHERE r.gig_id=$id ORDER BY r.created_at DESC LIMIT 10
");
$reviews = $reviews_q ? $reviews_q->fetch_all(MYSQLI_ASSOC) : [];

// Related gigs
$related_q = $conn->query("
  SELECT g.*, u.username, u.full_name, u.avatar, u.level,
         c.name as cat_name, c.icon as cat_icon
  FROM gigs g JOIN users u ON g.user_id=u.id JOIN categories c ON g.category_id=c.id
  WHERE g.category_id={$gig['category_id']} AND g.id!=$id AND g.status='active'
  LIMIT 4
");
$related = $related_q ? $related_q->fetch_all(MYSQLI_ASSOC) : [];

// Wishlist check
$in_wishlist = false;
if (isLoggedIn()) {
    $uid = (int)$_SESSION['user_id'];
    $wq  = $conn->query("SELECT id FROM wishlist WHERE user_id=$uid AND gig_id=$id");
    $in_wishlist = $wq && $wq->num_rows > 0;
}

// Tags
$tags = array_filter(array_map('trim', explode(',', $gig['tags'])));

include '../includes/header.php';
?>

<div style="padding-top:80px;"></div>

<section class="section" style="padding-top:40px;">
  <div class="container">

    <!-- Breadcrumb -->
    <div style="margin-bottom:24px;font-family:var(--font-mono);font-size:.78rem;color:var(--text-dim);">
      <a href="../index.php" style="color:var(--text-dim);">Home</a> /
      <a href="gigs.php" style="color:var(--text-dim);">Gigs</a> /
      <a href="gigs.php?cat=<?= $gig['category_id'] ?>" style="color:var(--text-dim);"><?= htmlspecialchars($gig['cat_name']) ?></a> /
      <span style="color:var(--neon-cyan);"><?= htmlspecialchars(substr($gig['title'],0,40)) ?>...</span>
    </div>

    <div style="display:grid;grid-template-columns:1fr 340px;gap:32px;align-items:flex-start;">

      <!-- LEFT: Main Content -->
      <div>
        <h1 style="font-size:1.7rem;margin-bottom:16px;line-height:1.3;"><?= htmlspecialchars($gig['title']) ?></h1>

        <!-- Seller row -->
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;flex-wrap:wrap;">
          <a href="profile.php?id=<?= $gig['seller_id'] ?>" style="display:flex;align-items:center;gap:10px;text-decoration:none;">
            <?php if($gig['avatar']): ?>
              <img src="../uploads/avatars/<?= htmlspecialchars($gig['avatar']) ?>" class="avatar avatar-md" alt="">
            <?php else: ?>
              <div class="avatar-placeholder avatar-md"><span><?= strtoupper(substr($gig['username'],0,1)) ?></span></div>
            <?php endif; ?>
            <div>
              <div style="color:var(--text-primary);font-weight:600;"><?= htmlspecialchars($gig['full_name']?:$gig['username']) ?></div>
              <div style="font-family:var(--font-mono);font-size:.72rem;color:var(--text-dim);">@<?= htmlspecialchars($gig['username']) ?></div>
            </div>
          </a>
          <span class="badge badge-gold level-<?= strtolower($gig['level']) ?>"><?= $gig['level'] ?></span>
          <?php if($gig['is_verified']): ?><span class="badge badge-cyan">✓ Verified</span><?php endif; ?>
          <div class="gig-rating">
            <span class="stars">★</span>
            <strong><?= number_format($gig['u_rating'],1) ?></strong>
            <span style="color:var(--text-dim);">(<?= $gig['total_reviews'] ?> reviews)</span>
          </div>
        </div>

        <!-- Cover image / gallery -->
        <div style="border:1px solid var(--border-dim);border-radius:var(--radius);overflow:hidden;margin-bottom:24px;background:var(--bg-card);">
          <?php if($gig['cover_image']): ?>
            <img src="../uploads/<?= htmlspecialchars($gig['cover_image']) ?>" style="width:100%;max-height:420px;object-fit:cover;" alt="<?= htmlspecialchars($gig['title']) ?>">
          <?php else: ?>
            <div style="height:300px;display:flex;align-items:center;justify-content:center;font-size:5rem;background:linear-gradient(135deg,#0d0d22,#1a1a40);">
              <?= $gig['cat_icon'] ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- Gallery thumbnails -->
        <?php if(!empty($gallery)): ?>
        <div style="display:flex;gap:8px;margin-bottom:24px;overflow-x:auto;">
          <?php foreach($gallery as $img): ?>
          <img src="../uploads/<?= htmlspecialchars($img) ?>" style="width:80px;height:60px;object-fit:cover;border-radius:var(--radius);border:1px solid var(--border-dim);cursor:pointer;flex-shrink:0;">
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Description -->
        <div class="card" style="padding:24px;margin-bottom:24px;">
          <h3 style="margin-bottom:16px;color:var(--neon-cyan);">About This Service</h3>
          <div style="color:var(--text-secondary);line-height:1.8;white-space:pre-line;"><?= nl2br(htmlspecialchars($gig['description'])) ?></div>
        </div>

        <!-- Tags -->
        <?php if(!empty($tags)): ?>
        <div style="margin-bottom:24px;">
          <div style="font-family:var(--font-mono);font-size:.75rem;color:var(--text-dim);margin-bottom:8px;text-transform:uppercase;letter-spacing:1px;">TAGS</div>
          <div>
            <?php foreach($tags as $tag): ?>
            <a href="gigs.php?q=<?= urlencode($tag) ?>" class="skill-tag"><?= htmlspecialchars($tag) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- Seller info card -->
        <div class="card" style="padding:24px;margin-bottom:24px;">
          <h3 style="margin-bottom:20px;color:var(--neon-cyan);">About the Seller</h3>
          <div style="display:flex;gap:16px;align-items:flex-start;">
            <?php if($gig['avatar']): ?>
              <img src="../uploads/avatars/<?= htmlspecialchars($gig['avatar']) ?>" class="avatar avatar-lg" alt="">
            <?php else: ?>
              <div class="avatar-placeholder avatar-lg"><span style="font-size:2rem;"><?= strtoupper(substr($gig['username'],0,1)) ?></span></div>
            <?php endif; ?>
            <div style="flex:1;">
              <div style="font-family:var(--font-serif);font-size:1.1rem;font-weight:700;margin-bottom:4px;"><?= htmlspecialchars($gig['full_name']?:$gig['username']) ?></div>
              <?php if($gig['university']): ?><div style="font-size:.82rem;color:var(--neon-gold);margin-bottom:8px;">🎓 <?= htmlspecialchars($gig['university']) ?></div><?php endif; ?>
              <p style="font-size:.88rem;margin-bottom:12px;"><?= htmlspecialchars(substr($gig['bio']??'',0,200)) ?></p>
              <?php if($gig['skills']): ?>
              <div>
                <?php foreach(array_slice(explode(',',$gig['skills']),0,6) as $sk): ?>
                <span class="skill-tag" style="font-size:.72rem;"><?= htmlspecialchars(trim($sk)) ?></span>
                <?php endforeach; ?>
              </div>
              <?php endif; ?>
              <a href="profile.php?id=<?= $gig['seller_id'] ?>" class="btn btn-outline btn-sm" style="margin-top:12px;">View Full Profile</a>
            </div>
          </div>
        </div>

        <!-- Reviews -->
        <div class="card" style="padding:24px;">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
            <h3 style="color:var(--neon-cyan);">Reviews (<?= count($reviews) ?>)</h3>
            <div class="gig-rating" style="font-size:1rem;">
              <span class="stars" style="font-size:1.1rem;">★</span>
              <strong style="font-size:1.2rem;color:var(--text-primary);"><?= number_format($gig['rating'],1) ?></strong>
            </div>
          </div>
          <?php if(empty($reviews)): ?>
          <p style="color:var(--text-dim);font-style:italic;">No reviews yet. Be the first client!</p>
          <?php else: ?>
          <?php foreach($reviews as $rev): ?>
          <div style="padding:16px 0;border-bottom:1px solid var(--border-dim);">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
              <?php if($rev['avatar']): ?>
                <img src="../uploads/avatars/<?= htmlspecialchars($rev['avatar']) ?>" class="avatar avatar-sm" alt="">
              <?php else: ?>
                <div class="avatar-placeholder avatar-sm"><span style="font-size:.7rem;"><?= strtoupper(substr($rev['username'],0,1)) ?></span></div>
              <?php endif; ?>
              <div>
                <div style="font-weight:600;font-size:.88rem;"><?= htmlspecialchars($rev['full_name']?:$rev['username']) ?></div>
                <div style="font-size:.72rem;color:var(--text-dim);"><?= timeAgo($rev['created_at']) ?></div>
              </div>
              <div class="stars" style="margin-left:auto;"><?= str_repeat('★',$rev['rating']) ?><span style="color:var(--text-dim);"><?= str_repeat('★',5-$rev['rating']) ?></span></div>
            </div>
            <p style="font-size:.88rem;"><?= htmlspecialchars($rev['comment'] ?? '') ?></p>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- RIGHT: Order sidebar -->
      <div style="position:sticky;top:80px;">
        <div class="card" style="overflow:visible;">
          <!-- Package tabs -->
          <div class="pkg-tabs">
            <button class="pkg-tab active" data-pkg="basic">Basic</button>
            <?php if($gig['price_standard']): ?><button class="pkg-tab" data-pkg="standard">Standard</button><?php endif; ?>
            <?php if($gig['price_premium']): ?><button class="pkg-tab" data-pkg="premium">Premium</button><?php endif; ?>
          </div>

          <!-- Basic package -->
          <div id="pkg-basic" class="pkg-panel" style="padding:20px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
              <strong style="font-family:var(--font-mono);">BASIC PACKAGE</strong>
              <span style="font-family:var(--font-mono);font-size:1.4rem;color:var(--neon-cyan);">¥<?= number_format($gig['price_basic'],0) ?></span>
            </div>
            <div style="display:flex;gap:20px;font-size:.82rem;color:var(--text-secondary);margin-bottom:16px;">
              <span>⏱ <?= $gig['delivery_days'] ?> days</span>
              <span>🔄 <?= $gig['revisions'] ?> revision<?= $gig['revisions']!=1?'s':'' ?></span>
            </div>
            <?php if(isLoggedIn()): ?>
            <a href="order.php?gig=<?= $id ?>&pkg=basic" class="btn btn-primary btn-block">Order Basic ¥<?= number_format($gig['price_basic'],0) ?></a>
            <?php else: ?>
            <a href="login.php?next=gig.php?id=<?= $id ?>" class="btn btn-primary btn-block">Login to Order</a>
            <?php endif; ?>
          </div>

          <?php if($gig['price_standard']): ?>
          <div id="pkg-standard" class="pkg-panel" style="padding:20px;display:none;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
              <strong style="font-family:var(--font-mono);">STANDARD PACKAGE</strong>
              <span style="font-family:var(--font-mono);font-size:1.4rem;color:var(--neon-gold);">¥<?= number_format($gig['price_standard'],0) ?></span>
            </div>
            <div style="display:flex;gap:20px;font-size:.82rem;color:var(--text-secondary);margin-bottom:16px;">
              <span>⏱ <?= $gig['delivery_days'] ?> days</span>
              <span>🔄 3 revisions</span>
            </div>
            <?php if(isLoggedIn()): ?>
            <a href="order.php?gig=<?= $id ?>&pkg=standard" class="btn btn-gold btn-block">Order Standard ¥<?= number_format($gig['price_standard'],0) ?></a>
            <?php else: ?>
            <a href="login.php" class="btn btn-gold btn-block">Login to Order</a>
            <?php endif; ?>
          </div>
          <?php endif; ?>

          <?php if($gig['price_premium']): ?>
          <div id="pkg-premium" class="pkg-panel" style="padding:20px;display:none;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
              <strong style="font-family:var(--font-mono);">PREMIUM PACKAGE</strong>
              <span style="font-family:var(--font-mono);font-size:1.4rem;color:var(--neon-red);">¥<?= number_format($gig['price_premium'],0) ?></span>
            </div>
            <div style="display:flex;gap:20px;font-size:.82rem;color:var(--text-secondary);margin-bottom:16px;">
              <span>⏱ <?= $gig['delivery_days'] ?> days</span>
              <span>🔄 Unlimited revisions</span>
            </div>
            <?php if(isLoggedIn()): ?>
            <a href="order.php?gig=<?= $id ?>&pkg=premium" class="btn btn-danger btn-block">Order Premium ¥<?= number_format($gig['price_premium'],0) ?></a>
            <?php else: ?>
            <a href="login.php" class="btn btn-danger btn-block">Login to Order</a>
            <?php endif; ?>
          </div>
          <?php endif; ?>

          <div class="card-footer" style="display:flex;gap:8px;justify-content:space-between;">
            <button class="wishlist-btn <?= $in_wishlist?'active':'' ?>" data-gig="<?= $id ?>"
              style="flex:1;background:none;border:1px solid var(--border-dim);color:var(--text-dim);padding:8px;cursor:pointer;border-radius:var(--radius);transition:var(--transition);">
              <?= $in_wishlist ? '❤️' : '🤍' ?> Save
            </button>
            <?php if(isLoggedIn() && $_SESSION['user_id'] != $gig['seller_id']): ?>
            <a href="messages.php?to=<?= $gig['seller_id'] ?>" class="btn btn-outline btn-sm" style="flex:1;justify-content:center;">💬 Contact</a>
            <?php endif; ?>
          </div>
        </div>

        <!-- Seller stats mini card -->
        <div class="card" style="padding:16px;margin-top:16px;">
          <div class="section-eyebrow" style="margin-bottom:12px;">SELLER STATS</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <?php
            $delivered = $conn->query("SELECT COUNT(*) as c FROM orders WHERE seller_id={$gig['seller_id']} AND status='completed'")->fetch_assoc()['c'];
            $resp_rate = 98; // demo
            ?>
            <div style="text-align:center;padding:10px;background:rgba(0,255,204,0.05);border:1px solid var(--border-dim);border-radius:var(--radius);">
              <div style="font-family:var(--font-mono);font-size:1.2rem;color:var(--neon-cyan);"><?= $delivered ?></div>
              <div style="font-size:.72rem;color:var(--text-dim);">Delivered</div>
            </div>
            <div style="text-align:center;padding:10px;background:rgba(0,255,204,0.05);border:1px solid var(--border-dim);border-radius:var(--radius);">
              <div style="font-family:var(--font-mono);font-size:1.2rem;color:var(--neon-cyan);"><?= $resp_rate ?>%</div>
              <div style="font-size:.72rem;color:var(--text-dim);">Response</div>
            </div>
          </div>
          <div style="margin-top:12px;font-size:.78rem;color:var(--text-dim);font-family:var(--font-mono);">
            Member since <?= date('M Y', strtotime($gig['joined_at'])) ?>
          </div>
        </div>
      </div>

    </div><!-- /grid -->

    <!-- Related Gigs -->
    <?php if(!empty($related)): ?>
    <div style="margin-top:60px;">
      <div class="section-head">
        <div>
          <div class="section-eyebrow">MORE LIKE THIS</div>
          <h2>Related Services</h2>
        </div>
      </div>
      <div class="grid-4">
        <?php foreach($related as $gig): ?>
          <?php include '../includes/gig_card.php'; ?>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

  </div>
</section>

<?php include '../includes/footer.php'; ?>
