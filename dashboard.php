<?php
require_once '../includes/config.php';
$page_title = 'Dashboard';
$base = '../';

if (!isLoggedIn()) { setFlash('error','Please login first.'); redirect('../pages/login.php'); }
$user = getCurrentUser($conn);
$uid  = (int)$user['id'];

// Stats
$my_orders_count = $conn->query("SELECT COUNT(*) as c FROM orders WHERE buyer_id=$uid OR seller_id=$uid")->fetch_assoc()['c'];
$active_orders   = $conn->query("SELECT COUNT(*) as c FROM orders WHERE (buyer_id=$uid OR seller_id=$uid) AND status IN ('pending','in_progress','delivered','revision')")->fetch_assoc()['c'];
$completed_orders= $conn->query("SELECT COUNT(*) as c FROM orders WHERE (buyer_id=$uid OR seller_id=$uid) AND status='completed'")->fetch_assoc()['c'];
$total_gigs      = $conn->query("SELECT COUNT(*) as c FROM gigs WHERE user_id=$uid")->fetch_assoc()['c'];

// Recent orders
$recent_q = $conn->query("
  SELECT o.*, g.title as gig_title,
    bu.username as buyer_username, bu.full_name as buyer_name, bu.avatar as buyer_avatar,
    su.username as seller_username, su.full_name as seller_name
  FROM orders o
  JOIN gigs g ON o.gig_id=g.id
  JOIN users bu ON o.buyer_id=bu.id
  JOIN users su ON o.seller_id=su.id
  WHERE o.buyer_id=$uid OR o.seller_id=$uid
  ORDER BY o.created_at DESC LIMIT 5
");
$recent_orders = $recent_q ? $recent_q->fetch_all(MYSQLI_ASSOC) : [];

// Recent notifications
$notif_q = $conn->query("SELECT * FROM notifications WHERE user_id=$uid ORDER BY created_at DESC LIMIT 5");
$notifs  = $notif_q ? $notif_q->fetch_all(MYSQLI_ASSOC) : [];

// My gigs (if student)
$my_gigs = [];
if ($user['role'] == 'student') {
    $gq = $conn->query("SELECT g.*, c.name as cat_name, c.icon as cat_icon FROM gigs g JOIN categories c ON g.category_id=c.id WHERE g.user_id=$uid ORDER BY g.created_at DESC LIMIT 4");
    $my_gigs = $gq ? $gq->fetch_all(MYSQLI_ASSOC) : [];
}

// XP to next level
$level_xp = ['Beginner'=>0,'Crane'=>100,'Tiger'=>500,'Phoenix'=>1500,'Dragon'=>5000];
$next_levels = ['Beginner'=>'Crane','Crane'=>'Tiger','Tiger'=>'Phoenix','Phoenix'=>'Dragon','Dragon'=>null];
$current_level = $user['level'];
$next_level = $next_levels[$current_level];
$current_xp_min = $level_xp[$current_level];
$next_xp = $next_level ? $level_xp[$next_level] : $user['xp'];
$xp_progress = $next_level ? min(100, (($user['xp'] - $current_xp_min) / ($next_xp - $current_xp_min)) * 100) : 100;

include '../includes/header.php';
?>

<div style="padding-top:80px;"></div>

<section class="section" style="padding-top:30px;">
  <div class="container">

    <div class="dash-layout">

      <!-- SIDEBAR -->
      <aside class="sidebar">
        <!-- Profile mini -->
        <div class="card" style="padding:20px;text-align:center;margin-bottom:16px;">
          <?php if($user['avatar']): ?>
            <img src="../uploads/avatars/<?= htmlspecialchars($user['avatar']) ?>" class="avatar avatar-xl" style="margin:0 auto 12px;">
          <?php else: ?>
            <div class="avatar-placeholder avatar-xl" style="margin:0 auto 12px;font-size:2.5rem;"><?= strtoupper(substr($user['username'],0,1)) ?></div>
          <?php endif; ?>
          <div style="font-family:var(--font-serif);font-weight:700;font-size:1.05rem;"><?= htmlspecialchars($user['full_name']?:$user['username']) ?></div>
          <div style="font-family:var(--font-mono);font-size:.72rem;color:var(--text-dim);margin-bottom:8px;">@<?= htmlspecialchars($user['username']) ?></div>
          <div class="badge badge-gold level-<?= strtolower($user['level']) ?>"><?= $user['level'] ?></div>

          <!-- XP Bar -->
          <div style="margin-top:14px;">
            <div style="display:flex;justify-content:space-between;font-family:var(--font-mono);font-size:.7rem;color:var(--text-dim);margin-bottom:4px;">
              <span>XP <?= $user['xp'] ?></span>
              <?php if($next_level): ?><span>→ <?= $next_level ?></span><?php endif; ?>
            </div>
            <div class="progress-bar xp-bar">
              <div class="progress-fill xp-fill" style="width:<?= $xp_progress ?>%"></div>
            </div>
          </div>

          <!-- Balance -->
          <div style="margin-top:14px;padding:10px;background:rgba(0,255,204,0.05);border:1px solid var(--border-dim);border-radius:var(--radius);">
            <div style="font-family:var(--font-mono);font-size:1.3rem;color:var(--neon-cyan);">¥<?= number_format($user['balance'],0) ?></div>
            <div style="font-size:.72rem;color:var(--text-dim);">Available Balance</div>
          </div>
          <a href="wallet.php" class="btn btn-outline btn-sm btn-block" style="margin-top:10px;">Manage Wallet</a>
        </div>

        <!-- Nav menu -->
        <div class="card" style="padding:8px;">
          <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="active"><span class="icon">⚡</span> Dashboard</a></li>
            <li><a href="orders.php"><span class="icon">📋</span> My Orders</a></li>
            <?php if($user['role']=='student'): ?>
            <li><a href="my_gigs.php"><span class="icon">🗂️</span> My Gigs</a></li>
            <?php endif; ?>
            <li><a href="messages.php"><span class="icon">💬</span> Messages</a></li>
            <li><a href="notifications.php"><span class="icon">🔔</span> Notifications</a></li>
            <li><a href="wallet.php"><span class="icon">💰</span> Wallet</a></li>
            <li><a href="wishlist.php"><span class="icon">❤️</span> Wishlist</a></li>
            <li><a href="profile.php?id=<?= $uid ?>"><span class="icon">👤</span> Profile</a></li>
            <li><a href="settings.php"><span class="icon">⚙️</span> Settings</a></li>
          </ul>
        </div>
      </aside>

      <!-- MAIN CONTENT -->
      <div class="dash-content">

        <div style="margin-bottom:28px;">
          <div class="section-eyebrow">COMMAND CENTER</div>
          <h2>Good day, <?= htmlspecialchars($user['full_name']?:$user['username']) ?> 👋</h2>
        </div>

        <!-- Stats cards -->
        <div class="grid-4" style="margin-bottom:28px;">
          <div class="dash-card cyan">
            <div style="font-size:1.6rem;font-family:var(--font-mono);color:var(--neon-cyan);"><?= $active_orders ?></div>
            <div style="font-size:.75rem;color:var(--text-dim);margin-top:4px;text-transform:uppercase;letter-spacing:1px;">Active Orders</div>
          </div>
          <div class="dash-card gold">
            <div style="font-size:1.6rem;font-family:var(--font-mono);color:var(--neon-gold);"><?= $completed_orders ?></div>
            <div style="font-size:.75rem;color:var(--text-dim);margin-top:4px;text-transform:uppercase;letter-spacing:1px;">Completed</div>
          </div>
          <div class="dash-card purple">
            <div style="font-size:1.6rem;font-family:var(--font-mono);color:var(--neon-purple);">¥<?= number_format($user['total_earned'],0) ?></div>
            <div style="font-size:.75rem;color:var(--text-dim);margin-top:4px;text-transform:uppercase;letter-spacing:1px;">Total Earned</div>
          </div>
          <div class="dash-card red">
            <div style="font-size:1.6rem;font-family:var(--font-mono);color:var(--neon-red);"><?= $total_gigs ?></div>
            <div style="font-size:.75rem;color:var(--text-dim);margin-top:4px;text-transform:uppercase;letter-spacing:1px;">My Gigs</div>
          </div>
        </div>

        <!-- Recent Orders -->
        <div class="card" style="margin-bottom:24px;">
          <div class="card-header flex-between">
            <h3 style="margin:0;font-size:1rem;">Recent Orders</h3>
            <a href="orders.php" class="btn btn-outline btn-sm">View All →</a>
          </div>
          <?php if(empty($recent_orders)): ?>
          <div class="empty-state" style="padding:40px;">
            <div class="empty-icon">📋</div>
            <h3>No orders yet</h3>
            <p>Your orders will appear here.</p>
            <a href="../pages/gigs.php" class="btn btn-primary btn-sm">Browse Gigs</a>
          </div>
          <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead><tr>
                <th>Gig</th><th>Role</th><th>Price</th><th>Status</th><th>Date</th><th></th>
              </tr></thead>
              <tbody>
              <?php foreach($recent_orders as $ord): ?>
              <tr>
                <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--text-primary);">
                  <?= htmlspecialchars($ord['gig_title']) ?>
                </td>
                <td>
                  <span class="badge <?= $ord['buyer_id']==$uid ? 'badge-cyan' : 'badge-gold' ?>">
                    <?= $ord['buyer_id']==$uid ? 'Buyer' : 'Seller' ?>
                  </span>
                </td>
                <td style="font-family:var(--font-mono);color:var(--neon-cyan);">¥<?= number_format($ord['price'],0) ?></td>
                <td><span class="status-badge status-<?= $ord['status'] ?>"><?= str_replace('_',' ',ucfirst($ord['status'])) ?></span></td>
                <td style="font-size:.8rem;"><?= timeAgo($ord['created_at']) ?></td>
                <td><a href="order_detail.php?id=<?= $ord['id'] ?>" class="btn btn-outline btn-sm">View</a></td>
              </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        </div>

        <div class="grid-2">
          <!-- Notifications -->
          <div class="card">
            <div class="card-header flex-between">
              <h3 style="margin:0;font-size:1rem;">Notifications</h3>
              <a href="notifications.php" class="btn btn-outline btn-sm">All →</a>
            </div>
            <div style="padding:4px 0;">
              <?php if(empty($notifs)): ?>
              <div style="padding:20px;text-align:center;color:var(--text-dim);font-size:.85rem;">No notifications</div>
              <?php else: ?>
              <?php foreach($notifs as $n): ?>
              <div style="padding:12px 16px;border-bottom:1px solid var(--border-dim);display:flex;gap:10px;align-items:flex-start;<?= !$n['is_read'] ? 'background:rgba(0,255,204,0.03)':'' ?>">
                <?php if(!$n['is_read']): ?><div class="notif-dot" style="margin-top:5px;flex-shrink:0;"></div><?php endif; ?>
                <div>
                  <div style="font-size:.85rem;color:var(--text-primary);"><?= htmlspecialchars($n['title']) ?></div>
                  <div style="font-size:.75rem;color:var(--text-dim);"><?= timeAgo($n['created_at']) ?></div>
                </div>
              </div>
              <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>

          <!-- Quick Actions -->
          <div class="card">
            <div class="card-header">
              <h3 style="margin:0;font-size:1rem;">Quick Actions</h3>
            </div>
            <div style="padding:20px;display:flex;flex-direction:column;gap:10px;">
              <?php if($user['role']=='student'): ?>
              <a href="post_gig.php" class="btn btn-primary">⚡ Post New Gig</a>
              <?php endif; ?>
              <a href="../pages/gigs.php" class="btn btn-outline">🔍 Browse Gigs</a>
              <a href="messages.php" class="btn btn-outline">💬 Check Messages</a>
              <a href="settings.php" class="btn btn-outline">⚙️ Edit Profile</a>
              <?php if($user['role']=='student' && $user['total_earned']>0): ?>
              <a href="wallet.php" class="btn btn-gold">💰 Withdraw Earnings</a>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- My Gigs (student only) -->
        <?php if($user['role']=='student' && !empty($my_gigs)): ?>
        <div style="margin-top:24px;">
          <div class="flex-between" style="margin-bottom:16px;">
            <h3>My Active Gigs</h3>
            <a href="my_gigs.php" class="btn btn-outline btn-sm">Manage All →</a>
          </div>
          <div class="grid-2">
            <?php foreach($my_gigs as $mg): ?>
            <div class="card" style="display:flex;gap:12px;padding:14px;">
              <div style="width:60px;height:50px;background:rgba(0,255,204,0.05);border:1px solid var(--border-dim);border-radius:var(--radius);display:flex;align-items:center;justify-content:center;font-size:1.4rem;flex-shrink:0;">
                <?= $mg['cat_icon'] ?>
              </div>
              <div style="flex:1;min-width:0;">
                <div style="font-size:.88rem;color:var(--text-primary);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($mg['title']) ?></div>
                <div style="display:flex;gap:10px;margin-top:6px;align-items:center;">
                  <span class="gig-price" style="font-size:.9rem;">¥<?= number_format($mg['price_basic'],0) ?></span>
                  <span style="font-size:.72rem;color:var(--text-dim);"><?= $mg['views'] ?> views</span>
                  <span class="status-badge status-<?= $mg['status'] ?>" style="font-size:.65rem;padding:2px 8px;"><?= $mg['status'] ?></span>
                </div>
              </div>
              <a href="post_gig.php?edit=<?= $mg['id'] ?>" class="btn btn-outline btn-sm" style="flex-shrink:0;">Edit</a>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

      </div>
    </div>
  </div>
</section>

<?php include '../includes/footer.php'; ?>
