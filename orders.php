<?php
require_once '../includes/config.php';
$page_title = 'My Orders';
$base = '../';

if (!isLoggedIn()) { redirect('../pages/login.php'); }
$user = getCurrentUser($conn);
$uid  = (int)$user['id'];

$filter = clean($conn, $_GET['filter'] ?? 'all');
$role_filter = clean($conn, $_GET['role'] ?? 'all');

$where = ["(o.buyer_id=$uid OR o.seller_id=$uid)"];
if ($filter != 'all') $where[] = "o.status='$filter'";
if ($role_filter == 'buying')  $where[] = "o.buyer_id=$uid";
if ($role_filter == 'selling') $where[] = "o.seller_id=$uid";
$where_sql = implode(' AND ', $where);

$orders_q = $conn->query("
  SELECT o.*, g.title as gig_title, g.cover_image,
    bu.username as buyer_username, bu.full_name as buyer_name, bu.avatar as buyer_avatar,
    su.username as seller_username, su.full_name as seller_name, su.avatar as seller_avatar
  FROM orders o
  JOIN gigs g ON o.gig_id=g.id
  JOIN users bu ON o.buyer_id=bu.id
  JOIN users su ON o.seller_id=su.id
  WHERE $where_sql
  ORDER BY o.created_at DESC
");
$orders = $orders_q ? $orders_q->fetch_all(MYSQLI_ASSOC) : [];

include '../includes/header.php';
?>
<div style="padding-top:80px;"></div>
<section class="section" style="padding-top:30px;">
<div class="container">

  <div class="flex-between" style="margin-bottom:28px;">
    <div>
      <div class="section-eyebrow">MANAGEMENT</div>
      <h2>My Orders</h2>
    </div>
  </div>

  <!-- Filters -->
  <div class="filter-bar" style="margin-bottom:24px;">
    <a href="?role=all&filter=all"     class="btn btn-sm <?= $filter=='all'&&$role_filter=='all'?'btn-primary':'btn-outline' ?>">All</a>
    <a href="?role=buying"             class="btn btn-sm <?= $role_filter=='buying'?'btn-primary':'btn-outline' ?>">Buying</a>
    <a href="?role=selling"            class="btn btn-sm <?= $role_filter=='selling'?'btn-primary':'btn-outline' ?>">Selling</a>
    <div class="dropdown-divider" style="width:1px;height:30px;background:var(--border-dim);"></div>
    <?php
    $statuses = ['pending','in_progress','delivered','completed','cancelled','revision','disputed'];
    foreach($statuses as $st):
    ?>
    <a href="?filter=<?= $st ?>&role=<?= $role_filter ?>" class="btn btn-sm <?= $filter==$st?'btn-primary':'btn-outline' ?>">
      <?= ucfirst(str_replace('_',' ',$st)) ?>
    </a>
    <?php endforeach; ?>
  </div>

  <?php if(empty($orders)): ?>
  <div class="empty-state">
    <div class="empty-icon">📋</div>
    <h3>No orders found</h3>
    <p>No orders match your current filters.</p>
    <a href="../pages/gigs.php" class="btn btn-primary">Browse Gigs</a>
  </div>
  <?php else: ?>
  <div style="display:flex;flex-direction:column;gap:16px;">
    <?php foreach($orders as $ord): ?>
    <?php
      $is_buyer  = $ord['buyer_id'] == $uid;
      $is_seller = $ord['seller_id'] == $uid;
      $other_name= $is_buyer ? ($ord['seller_name']?:$ord['seller_username']) : ($ord['buyer_name']?:$ord['buyer_username']);
      $other_avatar = $is_buyer ? $ord['seller_avatar'] : $ord['buyer_avatar'];
    ?>
    <div class="card" style="padding:20px;">
      <div style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap;">
        <!-- Gig thumb -->
        <div style="width:80px;height:60px;flex-shrink:0;overflow:hidden;border-radius:var(--radius);border:1px solid var(--border-dim);background:var(--bg-card);">
          <?php if($ord['cover_image']): ?>
            <img src="../uploads/<?= htmlspecialchars($ord['cover_image']) ?>" style="width:100%;height:100%;object-fit:cover;" alt="">
          <?php else: ?>
            <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:1.4rem;"></div>
          <?php endif; ?>
        </div>

        <!-- Info -->
        <div style="flex:1;min-width:200px;">
          <div style="font-family:var(--font-serif);font-size:1rem;color:var(--text-primary);margin-bottom:6px;"><?= htmlspecialchars($ord['gig_title']) ?></div>
          <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
            <span class="badge <?= $is_buyer?'badge-cyan':'badge-gold' ?>"><?= $is_buyer?'You bought':'You sold' ?></span>
            <span style="font-size:.82rem;color:var(--text-dim);">with <?= htmlspecialchars($other_name) ?></span>
            <span class="badge badge-purple"><?= strtoupper($ord['package']) ?></span>
            <span class="status-badge status-<?= $ord['status'] ?>"><?= str_replace('_',' ',ucfirst($ord['status'])) ?></span>
          </div>
        </div>

        <!-- Price & actions -->
        <div style="text-align:right;flex-shrink:0;">
          <div style="font-family:var(--font-mono);font-size:1.2rem;color:var(--neon-cyan);margin-bottom:8px;">¥<?= number_format($ord['price'],0) ?></div>
          <div style="font-size:.75rem;color:var(--text-dim);margin-bottom:10px;"><?= timeAgo($ord['created_at']) ?></div>
          <a href="order_detail.php?id=<?= $ord['id'] ?>" class="btn btn-outline btn-sm">View Order →</a>
        </div>
      </div>

      <!-- Progress for active orders -->
      <?php if(in_array($ord['status'],['pending','in_progress','revision','delivered'])): ?>
      <div style="margin-top:14px;padding-top:14px;border-top:1px solid var(--border-dim);">
        <?php
        $steps = ['pending'=>0,'in_progress'=>33,'revision'=>50,'delivered'=>75,'completed'=>100];
        $pct = $steps[$ord['status']] ?? 0;
        ?>
        <div style="display:flex;justify-content:space-between;font-family:var(--font-mono);font-size:.7rem;color:var(--text-dim);margin-bottom:6px;">
          <span>ORDER PROGRESS</span><span><?= $pct ?>%</span>
        </div>
        <div class="progress-bar"><div class="progress-fill" style="width:<?= $pct ?>%"></div></div>
      </div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

</div>
</section>
<?php include '../includes/footer.php'; ?>
