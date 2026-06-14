<?php
require_once '../includes/config.php';
$page_title = 'Profile';
$base = '../';

$pid = (int)($_GET['id'] ?? 0);
if (!$pid) redirect('../pages/freelancers.php');

$pq = $conn->query("SELECT * FROM users WHERE id=$pid AND is_active=1");
if (!$pq || $pq->num_rows==0) { setFlash('error','User not found.'); redirect('../index.php'); }
$profile = $pq->fetch_assoc();
$page_title = htmlspecialchars($profile['full_name']?:$profile['username']);

// Gigs
$gigs_q = $conn->query("
  SELECT g.*, c.name as cat_name, c.icon as cat_icon,
    u.username, u.full_name, u.avatar, u.level
  FROM gigs g JOIN categories c ON g.category_id=c.id JOIN users u ON g.user_id=u.id
  WHERE g.user_id=$pid AND g.status='active' ORDER BY g.created_at DESC
");
$gigs = $gigs_q ? $gigs_q->fetch_all(MYSQLI_ASSOC) : [];

// Reviews received
$rev_q = $conn->query("
  SELECT r.*, u.username, u.full_name, u.avatar, g.title as gig_title
  FROM reviews r JOIN users u ON r.reviewer_id=u.id JOIN gigs g ON r.gig_id=g.id
  WHERE r.seller_id=$pid ORDER BY r.created_at DESC LIMIT 10
");
$reviews = $rev_q ? $rev_q->fetch_all(MYSQLI_ASSOC) : [];

// Stats
$orders_done = (int)$conn->query("SELECT COUNT(*) as c FROM orders WHERE seller_id=$pid AND status='completed'")->fetch_assoc()['c'];
$orders_bought = (int)$conn->query("SELECT COUNT(*) as c FROM orders WHERE buyer_id=$pid AND status='completed'")->fetch_assoc()['c'];
$can_message = isLoggedIn() && $_SESSION['user_id'] != $pid;

// Rating breakdown (stars 1-5)
$rating_dist = [];
for($s=5;$s>=1;$s--) {
    $cnt = (int)$conn->query("SELECT COUNT(*) as c FROM reviews WHERE seller_id=$pid AND rating=$s")->fetch_assoc()['c'];
    $rating_dist[$s] = $cnt;
}

include '../includes/header.php';
?>
<div style="padding-top:64px;"></div>

<!-- Profile Banner -->
<div class="profile-banner">
  <div style="position:absolute;inset:0;background:linear-gradient(135deg,rgba(0,255,204,0.05),rgba(255,0,60,0.03),rgba(255,170,0,0.04));"></div>
  <div style="position:absolute;right:60px;bottom:-20px;font-size:250px;color:rgba(0,255,204,0.03);font-family:var(--font-serif);font-weight:900;line-height:1;">龍</div>
</div>

<section class="section" style="padding-top:0;">
<div class="container">
  <!-- Profile head -->
  <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:16px;margin-bottom:32px;">
    <div style="display:flex;gap:20px;align-items:flex-end;flex-wrap:wrap;">
      <div class="profile-avatar-wrap">
        <?php if($profile['avatar']): ?>
        <img src="../uploads/avatars/<?= htmlspecialchars($profile['avatar']) ?>" class="avatar" style="width:100px;height:100px;border:3px solid var(--neon-cyan);">
        <?php else: ?>
        <div class="avatar-placeholder" style="width:100px;height:100px;font-size:2.8rem;border:3px solid var(--neon-cyan);"><?= strtoupper(substr($profile['username'],0,1)) ?></div>
        <?php endif; ?>
        <?php if($profile['is_verified']): ?>
        <div class="profile-verified">✓</div>
        <?php endif; ?>
      </div>
      <div>
        <h1 style="font-size:1.7rem;margin-bottom:4px;">
          <?= htmlspecialchars($profile['full_name']?:$profile['username']) ?>
        </h1>
        <div style="font-family:var(--font-mono);font-size:.8rem;color:var(--text-dim);margin-bottom:8px;">@<?= htmlspecialchars($profile['username']) ?></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
          <span class="badge badge-gold level-<?= strtolower($profile['level']) ?>"><?= $profile['level'] ?></span>
          <span class="badge badge-cyan"><?= ucfirst($profile['role']) ?></span>
          <?php if($profile['is_verified']): ?><span class="badge badge-cyan">✓ Verified</span><?php endif; ?>
          <?php if($profile['university']): ?>
          <span style="font-size:.82rem;color:var(--neon-gold);">🎓 <?= htmlspecialchars($profile['university']) ?></span>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <?php if($can_message): ?>
      <a href="messages.php?to=<?= $pid ?>" class="btn btn-outline">💬 Message</a>
      <?php endif; ?>
      <?php if(isLoggedIn() && $_SESSION['user_id']==$pid): ?>
      <a href="settings.php" class="btn btn-outline">⚙️ Edit Profile</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Stats row -->
  <div class="stats-row" style="margin-bottom:32px;">
    <div class="stat-box">
      <div class="num"><?= number_format($profile['rating'],1) ?></div>
      <div class="lbl">Rating</div>
    </div>
    <div class="stat-box">
      <div class="num"><?= $profile['total_reviews'] ?></div>
      <div class="lbl">Reviews</div>
    </div>
    <div class="stat-box">
      <div class="num"><?= $orders_done ?></div>
      <div class="lbl">Orders Done</div>
    </div>
    <div class="stat-box">
      <div class="num"><?= count($gigs) ?></div>
      <div class="lbl">Active Gigs</div>
    </div>
    <?php if($profile['hourly_rate']>0): ?>
    <div class="stat-box">
      <div class="num">¥<?= number_format($profile['hourly_rate'],0) ?></div>
      <div class="lbl">Hourly Rate</div>
    </div>
    <?php endif; ?>
    <div class="stat-box">
      <div class="num" style="font-size:1rem;"><?= date('M Y',strtotime($profile['joined_at'])) ?></div>
      <div class="lbl">Member Since</div>
    </div>
  </div>

  <!-- Tab layout -->
  <div class="tabs-container">
    <div class="tabs">
      <button class="tab-btn active" data-tab="tab-about">About</button>
      <?php if(!empty($gigs)): ?><button class="tab-btn" data-tab="tab-gigs">Gigs (<?= count($gigs) ?>)</button><?php endif; ?>
      <button class="tab-btn" data-tab="tab-reviews">Reviews (<?= $profile['total_reviews'] ?>)</button>
    </div>

    <!-- About -->
    <div id="tab-about" class="tab-panel active">
      <div style="display:grid;grid-template-columns:2fr 1fr;gap:24px;align-items:flex-start;">
        <div>
          <?php if($profile['bio']): ?>
          <div class="card" style="padding:24px;margin-bottom:20px;">
            <h3 style="color:var(--neon-cyan);margin-bottom:14px;">About Me</h3>
            <p style="line-height:1.8;white-space:pre-line;"><?= nl2br(htmlspecialchars($profile['bio'])) ?></p>
          </div>
          <?php endif; ?>
          <?php if($profile['skills']): ?>
          <div class="card" style="padding:24px;">
            <h3 style="color:var(--neon-cyan);margin-bottom:14px;">Skills</h3>
            <div>
              <?php foreach(explode(',',$profile['skills']) as $sk): ?>
              <span class="skill-tag"><?= htmlspecialchars(trim($sk)) ?></span>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>
        </div>
        <div>
          <div class="card" style="padding:20px;margin-bottom:16px;">
            <h4 style="color:var(--neon-cyan);margin-bottom:14px;font-size:.95rem;">Links</h4>
            <?php if($profile['portfolio_url']): ?>
            <a href="<?= htmlspecialchars($profile['portfolio_url']) ?>" target="_blank" class="btn btn-outline btn-sm btn-block" style="margin-bottom:8px;">🌐 Portfolio</a>
            <?php endif; ?>
            <?php if($profile['github_url']): ?>
            <a href="<?= htmlspecialchars($profile['github_url']) ?>" target="_blank" class="btn btn-outline btn-sm btn-block" style="margin-bottom:8px;">⌬ GitHub</a>
            <?php endif; ?>
            <?php if($profile['linkedin_url']): ?>
            <a href="<?= htmlspecialchars($profile['linkedin_url']) ?>" target="_blank" class="btn btn-outline btn-sm btn-block">in LinkedIn</a>
            <?php endif; ?>
            <?php if(!$profile['portfolio_url']&&!$profile['github_url']&&!$profile['linkedin_url']): ?>
            <p style="font-size:.82rem;color:var(--text-dim);">No links added yet.</p>
            <?php endif; ?>
          </div>
          <?php if($profile['gpa']>0): ?>
          <div class="card" style="padding:20px;">
            <h4 style="color:var(--neon-cyan);margin-bottom:10px;font-size:.95rem;">Academic</h4>
            <div style="font-family:var(--font-mono);font-size:1.5rem;color:var(--neon-gold);"><?= number_format($profile['gpa'],2) ?></div>
            <div style="font-size:.72rem;color:var(--text-dim);">GPA</div>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Gigs -->
    <?php if(!empty($gigs)): ?>
    <div id="tab-gigs" class="tab-panel">
      <div class="grid-3">
        <?php foreach($gigs as $gig): ?>
        <?php include '../includes/gig_card.php'; ?>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Reviews -->
    <div id="tab-reviews" class="tab-panel">
      <?php if(empty($reviews)): ?>
      <div class="empty-state"><div class="empty-icon">⭐</div><h3>No reviews yet</h3></div>
      <?php else: ?>
      <!-- Rating breakdown -->
      <div class="card" style="padding:24px;margin-bottom:24px;">
        <div style="display:flex;gap:32px;align-items:center;flex-wrap:wrap;">
          <div style="text-align:center;">
            <div style="font-size:3rem;font-family:var(--font-mono);color:var(--neon-gold);"><?= number_format($profile['rating'],1) ?></div>
            <div class="stars" style="font-size:1.3rem;"><?= str_repeat('★',round($profile['rating'])) ?></div>
            <div style="font-size:.75rem;color:var(--text-dim);margin-top:4px;"><?= $profile['total_reviews'] ?> reviews</div>
          </div>
          <div style="flex:1;min-width:200px;">
            <?php for($s=5;$s>=1;$s--): ?>
            <?php $cnt=$rating_dist[$s]??0; $pct=$profile['total_reviews']>0?($cnt/$profile['total_reviews'])*100:0; ?>
            <div style="display:flex;gap:8px;align-items:center;margin-bottom:6px;">
              <span style="font-size:.75rem;color:var(--neon-gold);width:20px;"><?= $s ?>★</span>
              <div class="progress-bar" style="flex:1;height:8px;"><div class="progress-fill" style="width:<?= $pct ?>%;background:var(--neon-gold);"></div></div>
              <span style="font-size:.72rem;color:var(--text-dim);width:20px;"><?= $cnt ?></span>
            </div>
            <?php endfor; ?>
          </div>
        </div>
      </div>
      <?php foreach($reviews as $rev): ?>
      <div class="card" style="padding:20px;margin-bottom:12px;">
        <div style="display:flex;gap:12px;align-items:flex-start;">
          <?php if($rev['avatar']): ?>
          <img src="../uploads/avatars/<?= htmlspecialchars($rev['avatar']) ?>" class="avatar avatar-md" style="flex-shrink:0;">
          <?php else: ?>
          <div class="avatar-placeholder avatar-md" style="flex-shrink:0;font-size:1.1rem;"><?= strtoupper(substr($rev['username'],0,1)) ?></div>
          <?php endif; ?>
          <div style="flex:1;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:6px;flex-wrap:wrap;gap:8px;">
              <div>
                <div style="font-weight:600;"><?= htmlspecialchars($rev['full_name']?:$rev['username']) ?></div>
                <div style="font-size:.75rem;color:var(--text-dim);">for: <?= htmlspecialchars(substr($rev['gig_title'],0,50)) ?>...</div>
              </div>
              <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px;">
                <div class="stars"><?= str_repeat('★',$rev['rating']) ?><span style="color:var(--text-dim);"><?= str_repeat('★',5-$rev['rating']) ?></span></div>
                <div style="font-size:.72rem;color:var(--text-dim);"><?= timeAgo($rev['created_at']) ?></div>
              </div>
            </div>
            <p style="font-size:.88rem;margin:0;"><?= htmlspecialchars($rev['comment']??'') ?></p>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
</section>
<?php include '../includes/footer.php'; ?>
