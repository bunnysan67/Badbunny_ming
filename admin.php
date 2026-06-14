<?php
require_once '../includes/config.php';
$page_title = 'Admin Panel';
$base = '../';
if (!isLoggedIn()) redirect('../pages/login.php');
$user = getCurrentUser($conn);
if ($user['role'] != 'admin') { setFlash('error','Access denied.'); redirect('../index.php'); }

// Handle admin actions
if ($_SERVER['REQUEST_METHOD']=='POST') {
    $action = $_POST['action'] ?? '';
    if ($action=='ban_user') {
        $tid = (int)$_POST['user_id'];
        $conn->query("UPDATE users SET is_active=0 WHERE id=$tid AND role!='admin'");
        setFlash('success','User banned.');
    }
    if ($action=='unban_user') {
        $tid = (int)$_POST['user_id'];
        $conn->query("UPDATE users SET is_active=1 WHERE id=$tid");
        setFlash('success','User unbanned.');
    }
    if ($action=='verify_user') {
        $tid = (int)$_POST['user_id'];
        $conn->query("UPDATE users SET is_verified=1 WHERE id=$tid");
        setFlash('success','User verified.');
    }
    if ($action=='delete_gig') {
        $gid = (int)$_POST['gig_id'];
        $conn->query("DELETE FROM gigs WHERE id=$gid");
        setFlash('success','Gig deleted.');
    }
    if ($action=='approve_gig') {
        $gid = (int)$_POST['gig_id'];
        $conn->query("UPDATE gigs SET status='active' WHERE id=$gid");
        setFlash('success','Gig approved.');
    }
    redirect('admin.php');
}

// Platform stats
$stats = [
    'total_users'     => (int)$conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'],
    'total_students'  => (int)$conn->query("SELECT COUNT(*) as c FROM users WHERE role='student'")->fetch_assoc()['c'],
    'total_clients'   => (int)$conn->query("SELECT COUNT(*) as c FROM users WHERE role='client'")->fetch_assoc()['c'],
    'total_gigs'      => (int)$conn->query("SELECT COUNT(*) as c FROM gigs")->fetch_assoc()['c'],
    'active_gigs'     => (int)$conn->query("SELECT COUNT(*) as c FROM gigs WHERE status='active'")->fetch_assoc()['c'],
    'total_orders'    => (int)$conn->query("SELECT COUNT(*) as c FROM orders")->fetch_assoc()['c'],
    'completed_orders'=> (int)$conn->query("SELECT COUNT(*) as c FROM orders WHERE status='completed'")->fetch_assoc()['c'],
    'total_revenue'   => (float)($conn->query("SELECT SUM(price) as s FROM orders WHERE status='completed'")->fetch_assoc()['s'] ?? 0),
    'platform_fee'    => 0,
];
$stats['platform_fee'] = $stats['total_revenue'] * 0.10;

// Recent users
$users_q = $conn->query("SELECT * FROM users ORDER BY joined_at DESC LIMIT 20");
$users = $users_q ? $users_q->fetch_all(MYSQLI_ASSOC) : [];

// Recent orders
$orders_q = $conn->query("
  SELECT o.*, g.title as gig_title, bu.username as buyer_username, su.username as seller_username
  FROM orders o JOIN gigs g ON o.gig_id=g.id JOIN users bu ON o.buyer_id=bu.id JOIN users su ON o.seller_id=su.id
  ORDER BY o.created_at DESC LIMIT 20
");
$all_orders = $orders_q ? $orders_q->fetch_all(MYSQLI_ASSOC) : [];

// All gigs
$all_gigs_q = $conn->query("
  SELECT g.*, c.name as cat_name, u.username
  FROM gigs g JOIN categories c ON g.category_id=c.id JOIN users u ON g.user_id=u.id
  ORDER BY g.created_at DESC LIMIT 30
");
$all_gigs = $all_gigs_q ? $all_gigs_q->fetch_all(MYSQLI_ASSOC) : [];

// Disputes
$disputes_q = $conn->query("
  SELECT d.*, o.price, ru.username as raised_by_name
  FROM disputes d JOIN orders o ON d.order_id=o.id JOIN users ru ON d.raised_by=ru.id
  ORDER BY d.created_at DESC LIMIT 10
");
$disputes = $disputes_q ? $disputes_q->fetch_all(MYSQLI_ASSOC) : [];

include '../includes/header.php';
?>
<div style="padding-top:80px;"></div>
<section class="section" style="padding-top:20px;">
<div class="container">

  <div style="display:flex;align-items:center;gap:14px;margin-bottom:32px;">
    <div style="font-size:2rem;">⚡</div>
    <div>
      <div class="section-eyebrow">SYSTEM CONTROL</div>
      <h2 style="margin:0;">Admin Command Center</h2>
    </div>
  </div>

  <!-- Stats grid -->
  <div class="grid-4" style="margin-bottom:32px;">
    <?php
    $admin_stats = [
      ['Total Users', $stats['total_users'], 'cyan','👥'],
      ['Total Gigs', $stats['total_gigs'], 'gold','🗂️'],
      ['Total Orders', $stats['total_orders'],'purple','📋'],
      ['Platform Revenue', '¥'.number_format($stats['platform_fee'],0),'red','💰'],
    ];
    foreach($admin_stats as [$lbl,$val,$color,$icon]):
    ?>
    <div class="dash-card <?= $color ?>" style="padding:20px;">
      <div style="font-size:1.5rem;margin-bottom:8px;"><?= $icon ?></div>
      <div style="font-family:var(--font-mono);font-size:1.4rem;color:var(--neon-<?= $color ?>);"><?= $val ?></div>
      <div style="font-size:.72rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:1px;margin-top:4px;"><?= $lbl ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Tab panel -->
  <div class="tabs-container">
    <div class="tabs">
      <button class="tab-btn active" data-tab="tab-users">Users (<?= $stats['total_users'] ?>)</button>
      <button class="tab-btn" data-tab="tab-gigs">Gigs (<?= $stats['total_gigs'] ?>)</button>
      <button class="tab-btn" data-tab="tab-orders">Orders (<?= $stats['total_orders'] ?>)</button>
      <button class="tab-btn" data-tab="tab-disputes">Disputes (<?= count($disputes) ?>)</button>
    </div>

    <!-- Users Tab -->
    <div id="tab-users" class="tab-panel active">
      <div class="card">
        <div class="table-wrap">
          <table>
            <thead><tr>
              <th>User</th><th>Role</th><th>Level</th><th>Gigs</th><th>Rating</th><th>Joined</th><th>Status</th><th>Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach($users as $u): ?>
            <?php
            $ugigs = (int)$conn->query("SELECT COUNT(*) as c FROM gigs WHERE user_id={$u['id']}")->fetch_assoc()['c'];
            ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:8px;">
                  <?php if($u['avatar']): ?>
                  <img src="../uploads/avatars/<?= htmlspecialchars($u['avatar']) ?>" class="avatar avatar-sm">
                  <?php else: ?>
                  <div class="avatar-placeholder avatar-sm" style="font-size:.75rem;"><?= strtoupper(substr($u['username'],0,1)) ?></div>
                  <?php endif; ?>
                  <div>
                    <div style="color:var(--text-primary);font-size:.88rem;"><?= htmlspecialchars($u['full_name']?:$u['username']) ?></div>
                    <div style="font-size:.72rem;color:var(--text-dim);">@<?= htmlspecialchars($u['username']) ?></div>
                  </div>
                </div>
              </td>
              <td><span class="badge badge-cyan"><?= $u['role'] ?></span></td>
              <td><span class="badge level-<?= strtolower($u['level']) ?>"><?= $u['level'] ?></span></td>
              <td><?= $ugigs ?></td>
              <td style="color:var(--neon-gold);">★ <?= number_format($u['rating'],1) ?></td>
              <td style="font-size:.78rem;"><?= timeAgo($u['joined_at']) ?></td>
              <td>
                <?php if($u['is_active']): ?>
                <span class="badge badge-cyan" style="font-size:.65rem;">Active</span>
                <?php else: ?>
                <span class="badge badge-red" style="font-size:.65rem;">Banned</span>
                <?php endif; ?>
                <?php if($u['is_verified']): ?>
                <span class="badge badge-gold" style="font-size:.65rem;">✓ Verified</span>
                <?php endif; ?>
              </td>
              <td>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                  <a href="profile.php?id=<?= $u['id'] ?>" class="btn btn-outline btn-sm" style="font-size:.72rem;padding:4px 8px;">View</a>
                  <?php if($u['role']!='admin'): ?>
                  <?php if(!$u['is_verified']): ?>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="verify_user">
                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                    <button type="submit" class="btn btn-outline btn-sm" style="font-size:.72rem;padding:4px 8px;color:var(--neon-cyan);">Verify</button>
                  </form>
                  <?php endif; ?>
                  <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure?')">
                    <input type="hidden" name="action" value="<?= $u['is_active']?'ban_user':'unban_user' ?>">
                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                    <button type="submit" class="btn btn-sm" style="font-size:.72rem;padding:4px 8px;background:<?= $u['is_active']?'rgba(255,0,60,0.15)':'rgba(0,255,204,0.1)' ?>;border:1px solid <?= $u['is_active']?'rgba(255,0,60,0.3)':'rgba(0,255,204,0.3)' ?>;color:<?= $u['is_active']?'var(--neon-red)':'var(--neon-cyan)' ?>;">
                      <?= $u['is_active']?'Ban':'Unban' ?>
                    </button>
                  </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Gigs Tab -->
    <div id="tab-gigs" class="tab-panel">
      <div class="card">
        <div class="table-wrap">
          <table>
            <thead><tr>
              <th>Title</th><th>Seller</th><th>Category</th><th>Price</th><th>Views</th><th>Status</th><th>Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach($all_gigs as $g): ?>
            <tr>
              <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--text-primary);font-size:.85rem;"><?= htmlspecialchars($g['title']) ?></td>
              <td style="font-size:.82rem;">@<?= htmlspecialchars($g['username']) ?></td>
              <td><span class="badge badge-cyan" style="font-size:.65rem;"><?= htmlspecialchars($g['cat_name']) ?></span></td>
              <td style="font-family:var(--font-mono);color:var(--neon-cyan);">¥<?= number_format($g['price_basic'],0) ?></td>
              <td><?= $g['views'] ?></td>
              <td><span class="status-badge status-<?= $g['status'] ?>" style="font-size:.68rem;"><?= $g['status'] ?></span></td>
              <td>
                <div style="display:flex;gap:6px;">
                  <a href="gig.php?id=<?= $g['id'] ?>" class="btn btn-outline btn-sm" style="font-size:.72rem;padding:4px 8px;">View</a>
                  <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this gig?')">
                    <input type="hidden" name="action" value="delete_gig">
                    <input type="hidden" name="gig_id" value="<?= $g['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm" style="font-size:.72rem;padding:4px 8px;">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Orders Tab -->
    <div id="tab-orders" class="tab-panel">
      <div class="card">
        <div class="table-wrap">
          <table>
            <thead><tr>
              <th>#</th><th>Gig</th><th>Buyer</th><th>Seller</th><th>Price</th><th>Status</th><th>Date</th>
            </tr></thead>
            <tbody>
            <?php foreach($all_orders as $o): ?>
            <tr>
              <td style="font-family:var(--font-mono);color:var(--text-dim);font-size:.78rem;">#<?= $o['id'] ?></td>
              <td style="font-size:.82rem;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($o['gig_title']) ?></td>
              <td style="font-size:.82rem;">@<?= htmlspecialchars($o['buyer_username']) ?></td>
              <td style="font-size:.82rem;">@<?= htmlspecialchars($o['seller_username']) ?></td>
              <td style="font-family:var(--font-mono);color:var(--neon-cyan);">¥<?= number_format($o['price'],0) ?></td>
              <td><span class="status-badge status-<?= $o['status'] ?>" style="font-size:.68rem;"><?= str_replace('_',' ',$o['status']) ?></span></td>
              <td style="font-size:.78rem;"><?= timeAgo($o['created_at']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Disputes Tab -->
    <div id="tab-disputes" class="tab-panel">
      <?php if(empty($disputes)): ?>
      <div class="empty-state"><div class="empty-icon">⚖️</div><h3>No disputes</h3><p>All clear!</p></div>
      <?php else: ?>
      <div class="card">
        <div class="table-wrap">
          <table>
            <thead><tr><th>Order #</th><th>Raised By</th><th>Amount</th><th>Reason</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach($disputes as $d): ?>
            <tr>
              <td><a href="order_detail.php?id=<?= $d['order_id'] ?>" style="color:var(--neon-cyan);">#<?= $d['order_id'] ?></a></td>
              <td>@<?= htmlspecialchars($d['raised_by_name']) ?></td>
              <td style="font-family:var(--font-mono);color:var(--neon-red);">¥<?= number_format($d['price'],0) ?></td>
              <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:.82rem;"><?= htmlspecialchars(substr($d['reason']??'',0,80)) ?></td>
              <td><span class="status-badge status-<?= $d['status']=='open'?'in_progress':($d['status']=='resolved'?'completed':'cancelled') ?>"><?= $d['status'] ?></span></td>
              <td style="font-size:.78rem;"><?= timeAgo($d['created_at']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</section>
<?php include '../includes/footer.php'; ?>
