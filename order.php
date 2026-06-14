<?php
require_once '../includes/config.php';
$page_title = 'Place Order';
$base = '../';

if (!isLoggedIn()) { setFlash('error','Please login to place an order.'); redirect('../pages/login.php'); }
$user = getCurrentUser($conn);
$uid  = (int)$user['id'];

$gig_id  = (int)($_GET['gig'] ?? 0);
$package = in_array($_GET['pkg']??'', ['basic','standard','premium']) ? $_GET['pkg'] : 'basic';

if (!$gig_id) redirect('../pages/gigs.php');

$q = $conn->query("
  SELECT g.*, u.id as seller_id, u.username, u.full_name, u.avatar, u.level
  FROM gigs g JOIN users u ON g.user_id=u.id
  WHERE g.id=$gig_id AND g.status='active'
");
if (!$q || $q->num_rows==0) { setFlash('error','Gig not found.'); redirect('../pages/gigs.php'); }
$gig = $q->fetch_assoc();

if ($gig['seller_id'] == $uid) { setFlash('error','You cannot order your own gig.'); redirect('gig.php?id='.$gig_id); }

$price_key = 'price_' . $package;
$price = (float)($gig[$price_key] ?? $gig['price_basic']);
if (!$price) { $package = 'basic'; $price = (float)$gig['price_basic']; }

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $requirements = clean($conn, $_POST['requirements'] ?? '');
    $deadline = date('Y-m-d H:i:s', strtotime('+' . $gig['delivery_days'] . ' days'));

    if (strlen($requirements) < 10) {
        $error = 'Please describe your requirements (at least 10 characters).';
    } elseif ((float)$user['balance'] < $price) {
        $error = 'Insufficient balance. Please top up your wallet.';
    } else {
        // Deduct buyer balance
        $conn->query("UPDATE users SET balance=balance-$price WHERE id=$uid");
        // Create order
        $conn->query("INSERT INTO orders (gig_id,buyer_id,seller_id,package,price,requirements,deadline)
            VALUES ($gig_id,$uid,{$gig['seller_id']},'$package',$price,'$requirements','$deadline')");
        $oid = $conn->insert_id;
        // Log transaction
        $conn->query("INSERT INTO transactions (user_id,order_id,type,amount,description)
            VALUES ($uid,$oid,'debit',$price,'Payment for order #$oid')");
        // Notify seller
        $conn->query("INSERT INTO notifications (user_id,type,title,body,link)
            VALUES ({$gig['seller_id']},'order','New Order!','You received a new order for: ".addslashes(substr($gig['title'],0,60))."','order_detail.php?id=$oid')");
        // XP
        $conn->query("UPDATE users SET xp=xp+20 WHERE id=$uid");
        setFlash('success','⚡ Order placed successfully! The seller has been notified.');
        redirect('order_detail.php?id='.$oid);
    }
}

include '../includes/header.php';
?>
<div style="padding-top:80px;"></div>
<section class="section" style="padding-top:40px;">
<div class="container" style="max-width:820px;">

  <div class="section-eyebrow" style="margin-bottom:8px;">SECURE CHECKOUT</div>
  <h2 style="margin-bottom:28px;">Place Your Order</h2>

  <?php if(isset($error)): ?>
  <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div style="display:grid;grid-template-columns:1fr 300px;gap:24px;align-items:flex-start;">

    <div>
      <!-- Gig summary -->
      <div class="card" style="padding:24px;margin-bottom:20px;display:flex;gap:16px;">
        <div style="width:100px;height:75px;overflow:hidden;border-radius:var(--radius);border:1px solid var(--border-dim);flex-shrink:0;background:var(--bg-card);">
          <?php if($gig['cover_image']): ?>
          <img src="../uploads/<?= htmlspecialchars($gig['cover_image']) ?>" style="width:100%;height:100%;object-fit:cover;">
          <?php else: ?>
          <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:2rem;">⚡</div>
          <?php endif; ?>
        </div>
        <div>
          <div style="font-family:var(--font-serif);font-size:1rem;color:var(--text-primary);margin-bottom:6px;"><?= htmlspecialchars($gig['title']) ?></div>
          <div style="display:flex;align-items:center;gap:10px;">
            <?php if($gig['avatar']): ?>
            <img src="../uploads/avatars/<?= htmlspecialchars($gig['avatar']) ?>" class="avatar avatar-sm">
            <?php endif; ?>
            <span style="font-size:.85rem;color:var(--text-secondary);"><?= htmlspecialchars($gig['full_name']?:$gig['username']) ?></span>
            <span class="badge badge-gold level-<?= strtolower($gig['level']) ?>"><?= $gig['level'] ?></span>
          </div>
          <div style="margin-top:8px;display:flex;gap:16px;font-size:.82rem;color:var(--text-dim);">
            <span>⏱ <?= $gig['delivery_days'] ?> day<?= $gig['delivery_days']!=1?'s':'' ?> delivery</span>
            <span>🔄 <?= $gig['revisions'] ?> revision<?= $gig['revisions']!=1?'s':'' ?></span>
            <span class="badge badge-purple"><?= strtoupper($package) ?></span>
          </div>
        </div>
      </div>

      <!-- Requirements form -->
      <div class="card" style="padding:24px;">
        <h3 style="color:var(--neon-cyan);margin-bottom:16px;">📝 Order Requirements</h3>
        <form method="POST">
          <div class="form-group">
            <label class="form-label">Describe Your Requirements *</label>
            <textarea name="requirements" class="form-control" rows="6"
              placeholder="Please be as detailed as possible:&#10;• What exactly do you need?&#10;• Any specific style, colors, technologies?&#10;• Target audience or platform?&#10;• Any examples or references?&#10;• Deadlines or special constraints?"
              required><?= htmlspecialchars($_POST['requirements'] ?? '') ?></textarea>
            <div class="form-hint">The more detail you provide, the better the result.</div>
          </div>
          <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:8px;">
            <a href="gig.php?id=<?= $gig_id ?>" class="btn btn-outline">← Go Back</a>
            <button type="submit" class="btn btn-primary btn-lg">⚡ Confirm & Pay ¥<?= number_format($price,0) ?></button>
          </div>
        </form>
      </div>
    </div>

    <!-- Order summary sidebar -->
    <div style="position:sticky;top:80px;">
      <div class="card" style="padding:20px;">
        <h4 style="color:var(--neon-cyan);margin-bottom:16px;">Order Summary</h4>
        <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border-dim);font-size:.88rem;">
          <span style="color:var(--text-dim);">Package</span>
          <span class="badge badge-purple"><?= strtoupper($package) ?></span>
        </div>
        <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border-dim);font-size:.88rem;">
          <span style="color:var(--text-dim);">Service fee</span>
          <span>¥<?= number_format($price * 0.1, 0) ?></span>
        </div>
        <div style="display:flex;justify-content:space-between;padding:12px 0;font-size:1.1rem;font-family:var(--font-mono);">
          <span style="color:var(--text-primary);">Total</span>
          <span style="color:var(--neon-cyan);">¥<?= number_format($price,0) ?></span>
        </div>
        <div style="padding:12px;background:rgba(0,255,204,0.05);border:1px solid rgba(0,255,204,0.15);border-radius:var(--radius);font-size:.82rem;margin-top:8px;">
          <div style="color:var(--neon-cyan);font-family:var(--font-mono);font-size:.7rem;margin-bottom:4px;">YOUR BALANCE</div>
          <div style="font-family:var(--font-mono);font-size:1.2rem;color:<?= $user['balance']>=$price?'var(--neon-cyan)':'var(--neon-red)' ?>;">¥<?= number_format($user['balance'],0) ?></div>
          <?php if($user['balance'] < $price): ?>
          <a href="wallet.php" class="btn btn-gold btn-sm btn-block" style="margin-top:8px;">Top Up Wallet</a>
          <?php endif; ?>
        </div>
        <div style="margin-top:14px;font-size:.75rem;color:var(--text-dim);line-height:1.6;">
          🔒 Payment held in escrow until you accept delivery.<br>
          ✅ 100% satisfaction guarantee.<br>
          ⚡ Seller has <?= $gig['delivery_days'] ?> day<?= $gig['delivery_days']!=1?'s':'' ?> to deliver.
        </div>
      </div>
    </div>

  </div>
</div>
</section>
<?php include '../includes/footer.php'; ?>
