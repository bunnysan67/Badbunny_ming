<?php
require_once 'includes/config.php';
$page_title = 'Student Freelancer Marketplace';
$page_desc  = 'Neon Dynasty — Where student talent meets enterprise demand in a cyberpunk world.';
$base = '';

// Stats for hero
$total_gigs      = $conn->query("SELECT COUNT(*) as c FROM gigs WHERE status='active'")->fetch_assoc()['c'];
$total_students  = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='student'")->fetch_assoc()['c'];
$total_orders    = $conn->query("SELECT COUNT(*) as c FROM orders WHERE status='completed'")->fetch_assoc()['c'];

// Featured gigs (latest 8)
$gigs_q = $conn->query("
  SELECT g.*, u.username, u.full_name, u.avatar, u.level, u.rating as u_rating,
         c.name as cat_name, c.icon as cat_icon
  FROM gigs g
  JOIN users u ON g.user_id = u.id
  JOIN categories c ON g.category_id = c.id
  WHERE g.status='active'
  ORDER BY g.views DESC, g.created_at DESC
  LIMIT 8
");
$featured_gigs = $gigs_q ? $gigs_q->fetch_all(MYSQLI_ASSOC) : [];

// Categories with counts
$cats_q = $conn->query("
  SELECT c.*, COUNT(g.id) as cnt
  FROM categories c
  LEFT JOIN gigs g ON g.category_id=c.id AND g.status='active'
  GROUP BY c.id ORDER BY cnt DESC
");
$categories = $cats_q ? $cats_q->fetch_all(MYSQLI_ASSOC) : [];

// Top freelancers
$fl_q = $conn->query("
  SELECT * FROM users WHERE role='student' AND is_active=1
  ORDER BY rating DESC, total_earned DESC LIMIT 6
");
$top_freelancers = $fl_q ? $fl_q->fetch_all(MYSQLI_ASSOC) : [];

include 'includes/header.php';
?>

<!-- ═══ HERO ═══════════════════════════════════════════════ -->
<section class="hero">
  <div class="hero-bg-grid"></div>
  <div class="hero-glow"></div>
  <div class="hero-chinese-bg">龍</div>

  <div class="container hero-content">
    <div class="hero-eyebrow">⚡ THE DIGITAL DYNASTY AWAITS</div>
    <h1 style="max-width:700px;">
      Hire Student<br>
      <span style="color:var(--neon-gold);">Talent.</span>
      <span style="color:var(--neon-red);"> Build</span>
      <span style="color:var(--neon-cyan);"> Empires.</span>
    </h1>
    <p class="hero-sub">
      Connect with elite university students offering premium freelance services.
      Cyberpunk meets ancient mastery — power your project today.
    </p>

    <!-- Search -->
    <form action="pages/gigs.php" method="GET">
      <div class="search-bar" style="max-width:580px;">
        <input type="text" name="q" placeholder="Search for web dev, design, AI, video editing...">
        <button type="submit">⚡ SEARCH</button>
      </div>
    </form>

    <!-- Popular tags -->
    <div style="margin-top:16px;display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
      <span style="font-family:var(--font-mono);font-size:.75rem;color:var(--text-dim);">TRENDING:</span>
      <?php
      $trending = ['React','Python','UI Design','Mobile App','Video Editing','AI Bot','WordPress','Laravel'];
      foreach($trending as $t):
      ?>
      <a href="pages/gigs.php?q=<?= urlencode($t) ?>" class="cat-chip" style="padding:4px 12px;font-size:.8rem;"><?= $t ?></a>
      <?php endforeach; ?>
    </div>

    <!-- Stats -->
    <div class="hero-stats">
      <div>
        <div class="hero-stat-num" data-count="<?= $total_gigs ?>"><?= $total_gigs ?></div>
        <div class="hero-stat-label">Active Gigs</div>
      </div>
      <div>
        <div class="hero-stat-num" data-count="<?= $total_students ?>"><?= $total_students ?></div>
        <div class="hero-stat-label">Student Talents</div>
      </div>
      <div>
        <div class="hero-stat-num" data-count="<?= $total_orders ?>"><?= $total_orders ?></div>
        <div class="hero-stat-label">Completed Orders</div>
      </div>
      <div>
        <div class="hero-stat-num">100%</div>
        <div class="hero-stat-label">Satisfaction</div>
      </div>
    </div>
  </div>
</section>

<!-- ═══ CATEGORIES ══════════════════════════════════════════ -->
<section class="section" style="padding-top:40px;">
  <div class="container">
    <div class="section-head fade-in">
      <div>
        <div class="section-eyebrow">DISCIPLINES</div>
        <h2>Browse by Category</h2>
      </div>
      <a href="pages/categories.php" class="btn btn-outline btn-sm">View All →</a>
    </div>

    <div class="grid-5 fade-in" style="gap:14px;">
      <?php foreach(array_slice($categories, 0, 10) as $cat): ?>
      <a href="pages/gigs.php?cat=<?= $cat['id'] ?>" style="text-decoration:none;">
        <div class="card" style="padding:20px;text-align:center;cursor:pointer;">
          <div style="font-size:2rem;margin-bottom:8px;"><?= $cat['icon'] ?></div>
          <div style="font-family:var(--font-serif);font-size:.9rem;color:var(--text-primary);margin-bottom:4px;"><?= htmlspecialchars($cat['name']) ?></div>
          <div style="font-family:var(--font-mono);font-size:.72rem;color:var(--neon-cyan);"><?= (int)$cat['cnt'] ?> gigs</div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══ FEATURED GIGS ════════════════════════════════════════ -->
<section class="section" style="background:rgba(0,255,204,0.02);border-top:1px solid var(--border-dim);border-bottom:1px solid var(--border-dim);">
  <div class="container">
    <div class="section-head fade-in">
      <div>
        <div class="section-eyebrow">HANDPICKED</div>
        <h2>Featured Gigs</h2>
      </div>
      <a href="pages/gigs.php" class="btn btn-outline btn-sm">View All Gigs →</a>
    </div>

    <?php if(empty($featured_gigs)): ?>
    <div class="empty-state fade-in">
      <div class="empty-icon">🗡️</div>
      <h3>No gigs yet</h3>
      <p>Be the first to post your service in the Dynasty.</p>
      <a href="pages/register.php" class="btn btn-primary">Get Started →</a>
    </div>
    <?php else: ?>
    <div class="grid-4 fade-in">
      <?php foreach($featured_gigs as $gig): ?>
      <?php include 'includes/gig_card.php'; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- ═══ HOW IT WORKS ════════════════════════════════════════ -->
<section class="section">
  <div class="container">
    <div style="text-align:center;margin-bottom:50px;" class="fade-in">
      <div class="section-eyebrow" style="justify-content:center;display:block;">THE WAY OF THE DYNASTY</div>
      <h2>How It Works</h2>
    </div>

    <div class="grid-3 fade-in" style="gap:30px;">
      <?php
      $steps = [
        ['🔍','Find Your Warrior','Browse hundreds of skilled student freelancers. Filter by category, price, rating, and university.','01'],
        ['💬','Summon & Order','Message the freelancer, place your order with clear requirements and timeline.','02'],
        ['⚡','Receive Mastery','Get your deliverables, request revisions if needed, release payment on satisfaction.','03'],
      ];
      foreach($steps as $step): ?>
      <div class="card" style="padding:32px;text-align:center;position:relative;overflow:visible;">
        <div style="position:absolute;top:-16px;left:50%;transform:translateX(-50%);background:var(--neon-cyan);color:var(--bg-void);width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-family:var(--font-mono);font-size:.75rem;font-weight:bold;"><?= $step[3] ?></div>
        <div style="font-size:2.5rem;margin:16px 0 12px;"><?= $step[0] ?></div>
        <h3 style="font-size:1.1rem;margin-bottom:10px;"><?= $step[1] ?></h3>
        <p style="font-size:.88rem;"><?= $step[2] ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══ TOP FREELANCERS ══════════════════════════════════════ -->
<?php if(!empty($top_freelancers)): ?>
<section class="section" style="background:rgba(0,0,0,0.3);border-top:1px solid var(--border-dim);">
  <div class="container">
    <div class="section-head fade-in">
      <div>
        <div class="section-eyebrow">ELITE WARRIORS</div>
        <h2>Top Talents</h2>
      </div>
      <a href="pages/freelancers.php" class="btn btn-outline btn-sm">View All →</a>
    </div>

    <div class="grid-3 fade-in">
      <?php foreach($top_freelancers as $fl): ?>
      <a href="pages/profile.php?id=<?= $fl['id'] ?>" style="text-decoration:none;">
        <div class="card" style="padding:24px;display:flex;gap:16px;align-items:flex-start;">
          <?php if($fl['avatar']): ?>
            <img src="uploads/avatars/<?= htmlspecialchars($fl['avatar']) ?>" class="avatar avatar-lg" alt="">
          <?php else: ?>
            <div class="avatar-placeholder avatar-lg">
              <span style="font-size:1.8rem;"><?= strtoupper(substr($fl['username'],0,1)) ?></span>
            </div>
          <?php endif; ?>
          <div style="flex:1;min-width:0;">
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
              <span style="font-family:var(--font-serif);font-weight:700;color:var(--text-primary);"><?= htmlspecialchars($fl['full_name'] ?: $fl['username']) ?></span>
              <?php if($fl['is_verified']): ?>
                <span style="color:var(--neon-cyan);font-size:.75rem;" data-tip="Verified">✓</span>
              <?php endif; ?>
            </div>
            <div style="font-family:var(--font-mono);font-size:.72rem;color:var(--text-dim);margin-bottom:6px;">@<?= htmlspecialchars($fl['username']) ?></div>
            <div class="badge badge-gold level-<?= strtolower($fl['level']) ?>"><?= $fl['level'] ?></div>
            <?php if($fl['skills']): ?>
            <div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:4px;">
              <?php foreach(array_slice(explode(',',$fl['skills']),0,3) as $sk): ?>
              <span class="skill-tag" style="font-size:.68rem;padding:2px 8px;"><?= htmlspecialchars(trim($sk)) ?></span>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <div style="display:flex;justify-content:space-between;margin-top:10px;align-items:center;">
              <div class="gig-rating">
                <span class="stars">★</span>
                <span style="font-size:.85rem;color:var(--text-primary);"><?= number_format($fl['rating'],1) ?></span>
                <span style="color:var(--text-dim);font-size:.78rem;">(<?= $fl['total_reviews'] ?>)</span>
              </div>
              <?php if($fl['hourly_rate']>0): ?>
              <span style="font-family:var(--font-mono);font-size:.85rem;color:var(--neon-cyan);">¥<?= number_format($fl['hourly_rate'],0) ?>/hr</span>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══ CTA BANNER ══════════════════════════════════════════ -->
<section class="section" style="text-align:center;background:linear-gradient(135deg,rgba(0,255,204,0.05) 0%,rgba(255,0,60,0.03) 100%);border-top:1px solid var(--border-dim);border-bottom:1px solid var(--border-dim);">
  <div class="container fade-in" style="max-width:700px;margin:0 auto;">
    <div style="font-size:3rem;margin-bottom:16px;">⚡</div>
    <h2 style="margin-bottom:16px;">Ready to Enter the Dynasty?</h2>
    <p style="font-size:1.05rem;margin-bottom:32px;">Join thousands of students earning real income while building an empire of skills.</p>
    <div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap;">
      <a href="pages/register.php" class="btn btn-primary btn-lg">Start as a Student</a>
      <a href="pages/register.php?role=client" class="btn btn-gold btn-lg">Hire Talent</a>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
