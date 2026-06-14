<?php
require_once '../includes/config.php';
$page_title = 'Browse Gigs';
$base = '../';

// Filters
$search   = clean($conn, $_GET['q'] ?? '');
$cat_id   = (int)($_GET['cat'] ?? 0);
$sort     = in_array($_GET['sort']??'', ['newest','price_asc','price_desc','rating','popular']) ? $_GET['sort'] : 'popular';
$min_p    = (float)($_GET['min'] ?? 0);
$max_p    = (float)($_GET['max'] ?? 0);
$delivery = (int)($_GET['delivery'] ?? 0);
$page     = max(1, (int)($_GET['page'] ?? 1));
$per_page = 12;

// Build WHERE
$where = ["g.status='active'"];
if ($search)   $where[] = "(g.title LIKE '%$search%' OR g.tags LIKE '%$search%' OR g.description LIKE '%$search%')";
if ($cat_id)   $where[] = "g.category_id=$cat_id";
if ($min_p>0)  $where[] = "g.price_basic >= $min_p";
if ($max_p>0)  $where[] = "g.price_basic <= $max_p";
if ($delivery) $where[] = "g.delivery_days <= $delivery";

$where_sql = implode(' AND ', $where);

$order_map = [
    'newest'     => 'g.created_at DESC',
    'price_asc'  => 'g.price_basic ASC',
    'price_desc' => 'g.price_basic DESC',
    'rating'     => 'g.rating DESC',
    'popular'    => 'g.views DESC',
];
$order_sql = $order_map[$sort];

$offset = ($page - 1) * $per_page;

$count_q = $conn->query("SELECT COUNT(*) as c FROM gigs g JOIN users u ON g.user_id=u.id WHERE $where_sql");
$total   = $count_q ? (int)$count_q->fetch_assoc()['c'] : 0;
$pages   = ceil($total / $per_page);

$gigs_q = $conn->query("
  SELECT g.*, u.username, u.full_name, u.avatar, u.level,
         c.name as cat_name, c.icon as cat_icon
  FROM gigs g
  JOIN users u ON g.user_id=u.id
  JOIN categories c ON g.category_id=c.id
  WHERE $where_sql
  ORDER BY $order_sql
  LIMIT $per_page OFFSET $offset
");
$gigs = $gigs_q ? $gigs_q->fetch_all(MYSQLI_ASSOC) : [];

// All categories for filter
$cats_q = $conn->query("SELECT * FROM categories ORDER BY name");
$all_cats = $cats_q ? $cats_q->fetch_all(MYSQLI_ASSOC) : [];

// Pagination URL builder
function pageUrl($p) {
    $params = $_GET;
    $params['page'] = $p;
    return '?' . http_build_query($params);
}

include '../includes/header.php';
?>

<div class="page-header">
  <div class="container page-header-inner">
    <div class="section-eyebrow">MARKETPLACE</div>
    <h1>Browse Gigs</h1>
    <p><?= $total ?> services available<?= $search ? ' for "'.htmlspecialchars($search).'"' : '' ?></p>
  </div>
</div>

<section class="section" style="padding-top:40px;">
  <div class="container">

    <!-- Filter Bar -->
    <form method="GET" class="filter-bar">
      <input type="text" name="q" placeholder="Search gigs..." value="<?= htmlspecialchars($search) ?>" style="flex:1;min-width:180px;">

      <select name="cat">
        <option value="">All Categories</option>
        <?php foreach($all_cats as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $cat_id==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
        <?php endforeach; ?>
      </select>

      <select name="sort">
        <option value="popular"    <?= $sort=='popular'   ?'selected':'' ?>>Most Popular</option>
        <option value="newest"     <?= $sort=='newest'    ?'selected':'' ?>>Newest</option>
        <option value="price_asc"  <?= $sort=='price_asc' ?'selected':'' ?>>Price: Low→High</option>
        <option value="price_desc" <?= $sort=='price_desc'?'selected':'' ?>>Price: High→Low</option>
        <option value="rating"     <?= $sort=='rating'    ?'selected':'' ?>>Top Rated</option>
      </select>

      <input type="number" name="min" placeholder="Min ¥" value="<?= $min_p?:'' ?>" style="width:90px;">
      <input type="number" name="max" placeholder="Max ¥" value="<?= $max_p?:'' ?>" style="width:90px;">

      <select name="delivery">
        <option value="">Delivery</option>
        <option value="1"  <?= $delivery==1?'selected':'' ?>>1 Day</option>
        <option value="3"  <?= $delivery==3?'selected':'' ?>>Up to 3 Days</option>
        <option value="7"  <?= $delivery==7?'selected':'' ?>>Up to 7 Days</option>
        <option value="14" <?= $delivery==14?'selected':'' ?>>Up to 2 Weeks</option>
      </select>

      <button type="submit" class="btn btn-primary btn-sm">Filter</button>
      <a href="gigs.php" class="btn btn-outline btn-sm">Clear</a>
    </form>

    <!-- Category chips -->
    <div class="cat-chips" style="margin-bottom:24px;">
      <a href="gigs.php" class="cat-chip <?= !$cat_id?'active':'' ?>">All</a>
      <?php foreach($all_cats as $c): ?>
      <a href="gigs.php?cat=<?= $c['id'] ?>" class="cat-chip <?= $cat_id==$c['id']?'active':'' ?>">
        <?= $c['icon'] ?> <?= htmlspecialchars($c['name']) ?>
      </a>
      <?php endforeach; ?>
    </div>

    <!-- Results -->
    <?php if(empty($gigs)): ?>
    <div class="empty-state">
      <div class="empty-icon">🔍</div>
      <h3>No gigs found</h3>
      <p>Try adjusting your filters or search terms.</p>
      <a href="gigs.php" class="btn btn-outline">Clear Filters</a>
    </div>
    <?php else: ?>
    <div class="grid-4">
      <?php foreach($gigs as $gig): ?>
        <?php include '../includes/gig_card.php'; ?>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if($pages > 1): ?>
    <div class="paginator">
      <?php if($page > 1): ?><a href="<?= pageUrl($page-1) ?>" class="page-btn">← Prev</a><?php endif; ?>
      <?php for($i=max(1,$page-2);$i<=min($pages,$page+2);$i++): ?>
        <a href="<?= pageUrl($i) ?>" class="page-btn <?= $i==$page?'active':'' ?>"><?= $i ?></a>
      <?php endfor; ?>
      <?php if($page < $pages): ?><a href="<?= pageUrl($page+1) ?>" class="page-btn">Next →</a><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>

  </div>
</section>

<?php include '../includes/footer.php'; ?>
