<?php
require_once '../includes/config.php';
$page_title = 'Browse Talents';
$base = '../';

$search   = clean($conn, $_GET['q'] ?? '');
$skill    = clean($conn, $_GET['skill'] ?? '');
$level    = clean($conn, $_GET['level'] ?? '');
$sort     = in_array($_GET['sort']??'', ['rating','earned','newest','reviews']) ? $_GET['sort'] : 'rating';
$page     = max(1,(int)($_GET['page']??1));
$per_page = 12;

$where = ["role='student'","is_active=1"];
if ($search) $where[] = "(username LIKE '%$search%' OR full_name LIKE '%$search%' OR skills LIKE '%$search%' OR bio LIKE '%$search%' OR university LIKE '%$search%')";
if ($skill)  $where[] = "skills LIKE '%$skill%'";
if ($level && in_array($level,['Dragon','Phoenix','Tiger','Crane','Beginner'])) $where[] = "level='$level'";
$where_sql = implode(' AND ', $where);

$order_map = ['rating'=>'rating DESC','earned'=>'total_earned DESC','newest'=>'joined_at DESC','reviews'=>'total_reviews DESC'];
$order_sql = $order_map[$sort];

$total = (int)$conn->query("SELECT COUNT(*) as c FROM users WHERE $where_sql")->fetch_assoc()['c'];
$pages = ceil($total/$per_page);
$offset = ($page-1)*$per_page;

$fq = $conn->query("SELECT * FROM users WHERE $where_sql ORDER BY $order_sql LIMIT $per_page OFFSET $offset");
$freelancers = $fq ? $fq->fetch_all(MYSQLI_ASSOC) : [];

$levels = ['Dragon','Phoenix','Tiger','Crane','Beginner'];
$pop_skills = ['PHP','JavaScript','Python','React','Laravel','Design','Video','Writing','AI','Mobile'];

function pageUrl2($p){$params=$_GET;$params['page']=$p;return '?'.http_build_query($params);}

include '../includes/header.php';
?>
<div class="page-header">
  <div class="container page-header-inner">
    <div class="section-eyebrow">ELITE MARKETPLACE</div>
    <h1>Browse Talents</h1>
    <p><?= $total ?> skilled student freelancers ready to serve.</p>
  </div>
</div>
<section class="section" style="padding-top:40px;">
<div class="container">
  <form method="GET" class="filter-bar" style="margin-bottom:20px;">
    <input type="text" name="q" placeholder="Search by name, skill, university..." value="<?= htmlspecialchars($search) ?>" style="flex:1;min-width:200px;">
    <select name="level">
      <option value="">All Levels</option>
      <?php foreach($levels as $lv): ?>
      <option value="<?= $lv ?>" <?= $level==$lv?'selected':'' ?>><?= $lv ?></option>
      <?php endforeach; ?>
    </select>
    <select name="sort">
      <option value="rating"  <?= $sort=='rating' ?'selected':'' ?>>Top Rated</option>
      <option value="earned"  <?= $sort=='earned' ?'selected':'' ?>>Most Earned</option>
      <option value="reviews" <?= $sort=='reviews'?'selected':'' ?>>Most Reviewed</option>
      <option value="newest"  <?= $sort=='newest' ?'selected':'' ?>>Newest</option>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <a href="freelancers.php" class="btn btn-outline btn-sm">Clear</a>
  </form>

  <div class="cat-chips" style="margin-bottom:24px;">
    <a href="freelancers.php" class="cat-chip <?= !$skill?'active':'' ?>">All Skills</a>
    <?php foreach($pop_skills as $sk): ?>
    <a href="?skill=<?= urlencode($sk) ?>" class="cat-chip <?= $skill==$sk?'active':'' ?>"><?= $sk ?></a>
    <?php endforeach; ?>
  </div>

  <?php if(empty($freelancers)): ?>
  <div class="empty-state">
    <div class="empty-icon">🔍</div>
    <h3>No talents found</h3>
    <p>Try different search terms or filters.</p>
  </div>
  <?php else: ?>
  <div class="grid-3">
    <?php foreach($freelancers as $fl): ?>
    <a href="profile.php?id=<?= $fl['id'] ?>" style="text-decoration:none;">
      <div class="card" style="padding:24px;height:100%;">
        <div style="display:flex;gap:14px;align-items:flex-start;margin-bottom:14px;">
          <?php if($fl['avatar']): ?>
          <img src="../uploads/avatars/<?= htmlspecialchars($fl['avatar']) ?>" class="avatar avatar-lg" style="flex-shrink:0;">
          <?php else: ?>
          <div class="avatar-placeholder avatar-lg" style="flex-shrink:0;font-size:2rem;"><?= strtoupper(substr($fl['username'],0,1)) ?></div>
          <?php endif; ?>
          <div style="flex:1;min-width:0;">
            <div style="font-family:var(--font-serif);font-weight:700;color:var(--text-primary);margin-bottom:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
              <?= htmlspecialchars($fl['full_name']?:$fl['username']) ?>
              <?php if($fl['is_verified']): ?><span style="color:var(--neon-cyan);font-size:.75rem;"> ✓</span><?php endif; ?>
            </div>
            <div style="font-family:var(--font-mono);font-size:.72rem;color:var(--text-dim);">@<?= htmlspecialchars($fl['username']) ?></div>
            <?php if($fl['university']): ?>
            <div style="font-size:.78rem;color:var(--neon-gold);margin-top:3px;">🎓 <?= htmlspecialchars(substr($fl['university'],0,30)) ?></div>
            <?php endif; ?>
          </div>
        </div>

        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px;">
          <span class="badge badge-gold level-<?= strtolower($fl['level']) ?>"><?= $fl['level'] ?></span>
          <?php if($fl['is_verified']): ?><span class="badge badge-cyan">Verified</span><?php endif; ?>
        </div>

        <?php if($fl['bio']): ?>
        <p style="font-size:.83rem;margin-bottom:12px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;"><?= htmlspecialchars($fl['bio']) ?></p>
        <?php endif; ?>

        <?php if($fl['skills']): ?>
        <div style="margin-bottom:12px;display:flex;flex-wrap:wrap;gap:4px;">
          <?php foreach(array_slice(explode(',',$fl['skills']),0,4) as $sk): ?>
          <span class="skill-tag" style="font-size:.7rem;padding:2px 8px;"><?= htmlspecialchars(trim($sk)) ?></span>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div style="display:flex;justify-content:space-between;padding-top:12px;border-top:1px solid var(--border-dim);align-items:center;">
          <div class="gig-rating">
            <span class="stars">★</span>
            <strong style="color:var(--text-primary);"><?= number_format($fl['rating'],1) ?></strong>
            <span style="color:var(--text-dim);font-size:.78rem;">(<?= $fl['total_reviews'] ?>)</span>
          </div>
          <?php if($fl['hourly_rate']>0): ?>
          <span style="font-family:var(--font-mono);font-size:.9rem;color:var(--neon-cyan);">¥<?= number_format($fl['hourly_rate'],0) ?>/hr</span>
          <?php endif; ?>
        </div>
      </div>
    </a>
    <?php endforeach; ?>
  </div>

  <?php if($pages>1): ?>
  <div class="paginator">
    <?php if($page>1): ?><a href="<?= pageUrl2($page-1) ?>" class="page-btn">← Prev</a><?php endif; ?>
    <?php for($i=max(1,$page-2);$i<=min($pages,$page+2);$i++): ?>
    <a href="<?= pageUrl2($i) ?>" class="page-btn <?= $i==$page?'active':'' ?>"><?= $i ?></a>
    <?php endfor; ?>
    <?php if($page<$pages): ?><a href="<?= pageUrl2($page+1) ?>" class="page-btn">Next →</a><?php endif; ?>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>
</section>
<?php include '../includes/footer.php'; ?>
