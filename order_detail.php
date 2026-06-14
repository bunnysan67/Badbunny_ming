<?php
require_once '../includes/config.php';
$page_title = 'Order Details';
$base = '../';

if (!isLoggedIn()) redirect('../pages/login.php');
$user = getCurrentUser($conn);
$uid  = (int)$user['id'];
$oid  = (int)($_GET['id'] ?? 0);
if (!$oid) redirect('orders.php');

$q = $conn->query("
  SELECT o.*, g.title as gig_title, g.cover_image, g.delivery_days,
    bu.id as buyer_id, bu.username as buyer_username, bu.full_name as buyer_name, bu.avatar as buyer_avatar,
    su.id as seller_id2, su.username as seller_username, su.full_name as seller_name, su.avatar as seller_avatar
  FROM orders o
  JOIN gigs g ON o.gig_id=g.id
  JOIN users bu ON o.buyer_id=bu.id
  JOIN users su ON o.seller_id=su.id
  WHERE o.id=$oid AND (o.buyer_id=$uid OR o.seller_id=$uid)
");
if (!$q || $q->num_rows==0) { setFlash('error','Order not found.'); redirect('orders.php'); }
$order = $q->fetch_assoc();

$is_buyer  = $order['buyer_id'] == $uid;
$is_seller = $order['seller_id2'] == $uid;

// Handle actions
if ($_SERVER['REQUEST_METHOD']=='POST') {
    $action = $_POST['action'] ?? '';

    if ($action=='send_message') {
        $msg = clean($conn, $_POST['message'] ?? '');
        if ($msg) {
            $to_id = $is_buyer ? $order['seller_id2'] : $order['buyer_id'];
            $conn->query("INSERT INTO messages (from_id,to_id,order_id,body) VALUES ($uid,$to_id,$oid,'$msg')");
            // Notification
            $conn->query("INSERT INTO notifications (user_id,type,title,body,link)
                VALUES ($to_id,'message','New Message','You have a new message about order #$oid.','order_detail.php?id=$oid')");
        }
    }
    if ($action=='mark_delivered' && $is_seller && in_array($order['status'],['in_progress','revision'])) {
        $msg = clean($conn, $_POST['delivery_message'] ?? '');
        $conn->query("UPDATE orders SET status='delivered', delivery_msg='$msg' WHERE id=$oid");
        $conn->query("INSERT INTO notifications (user_id,type,title,body,link)
            VALUES ({$order['buyer_id']},'order','Order Delivered!','Your order has been delivered. Please review and accept.','order_detail.php?id=$oid')");
        setFlash('success','Order marked as delivered!');
    }
    if ($action=='accept_delivery' && $is_buyer && $order['status']=='delivered') {
        $conn->query("UPDATE orders SET status='completed', completed_at=NOW() WHERE id=$oid");
        // Credit seller
        $price = $order['price'];
        $commission = $price * 0.10; // 10% platform fee
        $seller_earn = $price - $commission;
        $conn->query("UPDATE users SET balance=balance+$seller_earn, total_earned=total_earned+$seller_earn WHERE id={$order['seller_id2']}");
        $conn->query("INSERT INTO transactions (user_id,order_id,type,amount,description) VALUES ({$order['seller_id2']},$oid,'credit',$seller_earn,'Payment for order #$oid')");
        // XP
        $conn->query("UPDATE users SET xp=xp+100 WHERE id={$order['seller_id2']}");
        setFlash('success','Order completed! Payment released to seller.');
    }
    if ($action=='request_revision' && $is_buyer && $order['status']=='delivered') {
        $conn->query("UPDATE orders SET status='revision' WHERE id=$oid");
        $conn->query("INSERT INTO notifications (user_id,type,title,body,link)
            VALUES ({$order['seller_id2']},'order','Revision Requested','Client requested a revision.','order_detail.php?id=$oid')");
        setFlash('warning','Revision requested.');
    }
    if ($action=='cancel' && in_array($order['status'],['pending']) && ($is_buyer||$is_seller)) {
        $conn->query("UPDATE orders SET status='cancelled' WHERE id=$oid");
        setFlash('info','Order cancelled.');
    }
    if ($action=='start_work' && $is_seller && $order['status']=='pending') {
        $conn->query("UPDATE orders SET status='in_progress' WHERE id=$oid");
        setFlash('success','Work started! Deliver on time.');
    }
    if ($action=='submit_review' && $is_buyer && $order['status']=='completed') {
        $rating  = (int)$_POST['rating'];
        $comment = clean($conn, $_POST['review_comment'] ?? '');
        if ($rating>=1 && $rating<=5) {
            // check no existing review
            $exists = $conn->query("SELECT id FROM reviews WHERE order_id=$oid")->num_rows;
            if (!$exists) {
                $conn->query("INSERT INTO reviews (order_id,gig_id,reviewer_id,seller_id,rating,comment)
                    VALUES ($oid,{$order['gig_id']},$uid,{$order['seller_id2']},$rating,'$comment')");
                // Update gig and seller rating
                $conn->query("UPDATE gigs SET
                    rating=(SELECT AVG(rating) FROM reviews WHERE gig_id={$order['gig_id']}),
                    orders_count=orders_count+1
                    WHERE id={$order['gig_id']}");
                $conn->query("UPDATE users SET
                    rating=(SELECT AVG(rating) FROM reviews WHERE seller_id={$order['seller_id2']}),
                    total_reviews=total_reviews+1
                    WHERE id={$order['seller_id2']}");
                setFlash('success','Review submitted! ⭐');
            }
        }
    }
    redirect('order_detail.php?id='.$oid);
}

// Reload order after actions
$q = $conn->query("
  SELECT o.*, g.title as gig_title, g.cover_image, g.delivery_days, g.id as gig_id,
    bu.id as buyer_id, bu.username as buyer_username, bu.full_name as buyer_name, bu.avatar as buyer_avatar,
    su.id as seller_id2, su.username as seller_username, su.full_name as seller_name, su.avatar as seller_avatar
  FROM orders o JOIN gigs g ON o.gig_id=g.id JOIN users bu ON o.buyer_id=bu.id JOIN users su ON o.seller_id=su.id
  WHERE o.id=$oid
");
$order = $q->fetch_assoc();
$is_buyer  = $order['buyer_id'] == $uid;
$is_seller = $order['seller_id2'] == $uid;

// Messages for this order
$msgs_q = $conn->query("
  SELECT m.*, u.username, u.full_name, u.avatar
  FROM messages m JOIN users u ON m.from_id=u.id
  WHERE m.order_id=$oid ORDER BY m.created_at ASC
");
$messages = $msgs_q ? $msgs_q->fetch_all(MYSQLI_ASSOC) : [];

// Existing review
$review = $conn->query("SELECT * FROM reviews WHERE order_id=$oid")->fetch_assoc();

include '../includes/header.php';
?>
<div style="padding-top:80px;"></div>
<section class="section" style="padding-top:30px;">
<div class="container">

  <div style="margin-bottom:20px;font-family:var(--font-mono);font-size:.78rem;color:var(--text-dim);">
    <a href="orders.php" style="color:var(--text-dim);">← My Orders</a> / Order #<?= $oid ?>
  </div>

  <div style="display:grid;grid-template-columns:1fr 320px;gap:24px;align-items:flex-start;">

    <!-- LEFT -->
    <div>
      <!-- Order header -->
      <div class="card" style="padding:24px;margin-bottom:20px;">
        <div style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap;">
          <div style="flex:1;">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
              <h3 style="margin:0;font-size:1.1rem;"><?= htmlspecialchars($order['gig_title']) ?></h3>
              <span class="status-badge status-<?= $order['status'] ?>"><?= str_replace('_',' ',ucfirst($order['status'])) ?></span>
            </div>
            <div style="display:flex;gap:16px;flex-wrap:wrap;font-size:.85rem;color:var(--text-secondary);">
              <span>Order #<?= $oid ?></span>
              <span>Package: <strong style="color:var(--neon-cyan);"><?= strtoupper($order['package']) ?></strong></span>
              <span>Price: <strong style="color:var(--neon-cyan);">¥<?= number_format($order['price'],0) ?></strong></span>
              <span>Placed: <?= timeAgo($order['created_at']) ?></span>
            </div>
          </div>
          <?php if($order['cover_image']): ?>
          <img src="../uploads/<?= htmlspecialchars($order['cover_image']) ?>" style="width:80px;height:60px;object-fit:cover;border-radius:var(--radius);border:1px solid var(--border-dim);">
          <?php endif; ?>
        </div>

        <!-- Requirements -->
        <?php if($order['requirements']): ?>
        <div style="margin-top:16px;padding:14px;background:rgba(0,102,255,0.05);border:1px solid rgba(0,102,255,0.15);border-radius:var(--radius);">
          <div style="font-family:var(--font-mono);font-size:.72rem;color:#4488ff;margin-bottom:6px;text-transform:uppercase;letter-spacing:1px;">CLIENT REQUIREMENTS</div>
          <p style="font-size:.88rem;margin:0;white-space:pre-line;"><?= nl2br(htmlspecialchars($order['requirements'])) ?></p>
        </div>
        <?php endif; ?>

        <!-- Delivery message -->
        <?php if($order['delivery_msg'] && in_array($order['status'],['delivered','completed'])): ?>
        <div style="margin-top:12px;padding:14px;background:rgba(0,255,204,0.05);border:1px solid rgba(0,255,204,0.2);border-radius:var(--radius);">
          <div style="font-family:var(--font-mono);font-size:.72rem;color:var(--neon-cyan);margin-bottom:6px;text-transform:uppercase;letter-spacing:1px;">DELIVERY NOTE</div>
          <p style="font-size:.88rem;margin:0;"><?= nl2br(htmlspecialchars($order['delivery_msg'])) ?></p>
        </div>
        <?php endif; ?>

        <!-- Action buttons -->
        <div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap;">
          <?php if($is_seller && $order['status']=='pending'): ?>
          <form method="POST" style="display:inline;">
            <input type="hidden" name="action" value="start_work">
            <button type="submit" class="btn btn-primary btn-sm">▶ Start Working</button>
          </form>
          <?php endif; ?>

          <?php if($is_seller && in_array($order['status'],['in_progress','revision'])): ?>
          <button class="btn btn-primary btn-sm" data-modal-open="deliver-modal">📦 Mark as Delivered</button>
          <?php endif; ?>

          <?php if($is_buyer && $order['status']=='delivered'): ?>
          <form method="POST" style="display:inline;" onsubmit="return confirm('Accept this delivery?')">
            <input type="hidden" name="action" value="accept_delivery">
            <button type="submit" class="btn btn-primary btn-sm">✅ Accept Delivery</button>
          </form>
          <form method="POST" style="display:inline;">
            <input type="hidden" name="action" value="request_revision">
            <button type="submit" class="btn btn-outline btn-sm">🔄 Request Revision</button>
          </form>
          <?php endif; ?>

          <?php if($order['status']=='pending' && ($is_buyer||$is_seller)): ?>
          <form method="POST" style="display:inline;" onsubmit="return confirm('Cancel this order?')">
            <input type="hidden" name="action" value="cancel">
            <button type="submit" class="btn btn-danger btn-sm">✕ Cancel Order</button>
          </form>
          <?php endif; ?>
        </div>
      </div>

      <!-- Messages -->
      <div class="card" style="padding:0;">
        <div class="card-header">
          <h3 style="margin:0;font-size:1rem;">💬 Order Messages</h3>
        </div>
        <div style="padding:20px;max-height:400px;overflow-y:auto;" id="msg-container">
          <?php if(empty($messages)): ?>
          <p style="color:var(--text-dim);text-align:center;font-size:.85rem;">No messages yet. Start the conversation!</p>
          <?php else: ?>
          <?php foreach($messages as $m): ?>
          <div style="margin-bottom:16px;display:flex;flex-direction:column;align-items:<?= $m['from_id']==$uid?'flex-end':'flex-start' ?>;">
            <div class="msg-bubble <?= $m['from_id']==$uid?'mine':'theirs' ?>">
              <?= nl2br(htmlspecialchars($m['body'])) ?>
            </div>
            <div class="msg-time"><?= timeAgo($m['created_at']) ?> · <?= htmlspecialchars($m['full_name']?:$m['username']) ?></div>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
        <div class="card-footer">
          <form method="POST" style="display:flex;gap:10px;">
            <input type="hidden" name="action" value="send_message">
            <input type="text" name="message" class="form-control" placeholder="Type a message..." required style="flex:1;">
            <button type="submit" class="btn btn-primary btn-sm">Send →</button>
          </form>
        </div>
      </div>

      <!-- Review section -->
      <?php if($order['status']=='completed'): ?>
      <div class="card" style="padding:24px;margin-top:20px;">
        <h3 style="color:var(--neon-cyan);margin-bottom:16px;">⭐ Leave a Review</h3>
        <?php if($review): ?>
        <div style="padding:16px;background:rgba(0,255,204,0.05);border:1px solid rgba(0,255,204,0.2);border-radius:var(--radius);">
          <div class="stars" style="font-size:1.2rem;"><?= str_repeat('★',$review['rating']) ?></div>
          <p style="margin-top:8px;"><?= htmlspecialchars($review['comment']) ?></p>
          <div style="font-size:.75rem;color:var(--text-dim);"><?= timeAgo($review['created_at']) ?></div>
        </div>
        <?php elseif($is_buyer): ?>
        <form method="POST">
          <input type="hidden" name="action" value="submit_review">
          <div class="form-group">
            <label class="form-label">Rating</label>
            <div class="star-rating-input" style="display:flex;gap:8px;">
              <span class="star" style="font-size:1.5rem;cursor:pointer;">★</span>
              <span class="star" style="font-size:1.5rem;cursor:pointer;">★</span>
              <span class="star" style="font-size:1.5rem;cursor:pointer;">★</span>
              <span class="star" style="font-size:1.5rem;cursor:pointer;">★</span>
              <span class="star" style="font-size:1.5rem;cursor:pointer;">★</span>
              <input type="hidden" name="rating" value="">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Comment</label>
            <textarea name="review_comment" class="form-control" rows="3" placeholder="Share your experience..."></textarea>
          </div>
          <button type="submit" class="btn btn-primary">Submit Review ⭐</button>
        </form>
        <?php endif; ?>
      </div>
      <?php endif; ?>

    </div>

    <!-- RIGHT: Parties -->
    <div>
      <div class="card" style="padding:20px;margin-bottom:16px;">
        <div class="section-eyebrow" style="margin-bottom:16px;">BUYER</div>
        <div style="display:flex;gap:12px;align-items:center;">
          <?php if($order['buyer_avatar']): ?>
          <img src="../uploads/avatars/<?= htmlspecialchars($order['buyer_avatar']) ?>" class="avatar avatar-md" alt="">
          <?php else: ?>
          <div class="avatar-placeholder avatar-md"><span><?= strtoupper(substr($order['buyer_username'],0,1)) ?></span></div>
          <?php endif; ?>
          <div>
            <div style="font-weight:600;"><?= htmlspecialchars($order['buyer_name']?:$order['buyer_username']) ?></div>
            <div style="font-size:.75rem;color:var(--text-dim);">@<?= htmlspecialchars($order['buyer_username']) ?></div>
          </div>
        </div>
      </div>
      <div class="card" style="padding:20px;margin-bottom:16px;">
        <div class="section-eyebrow" style="margin-bottom:16px;">SELLER</div>
        <div style="display:flex;gap:12px;align-items:center;">
          <?php if($order['seller_avatar']): ?>
          <img src="../uploads/avatars/<?= htmlspecialchars($order['seller_avatar']) ?>" class="avatar avatar-md" alt="">
          <?php else: ?>
          <div class="avatar-placeholder avatar-md"><span><?= strtoupper(substr($order['seller_username'],0,1)) ?></span></div>
          <?php endif; ?>
          <div>
            <div style="font-weight:600;"><?= htmlspecialchars($order['seller_name']?:$order['seller_username']) ?></div>
            <div style="font-size:.75rem;color:var(--text-dim);">@<?= htmlspecialchars($order['seller_username']) ?></div>
          </div>
        </div>
      </div>
      <div class="card" style="padding:20px;">
        <div class="section-eyebrow" style="margin-bottom:12px;">TIMELINE</div>
        <div style="font-size:.82rem;">
          <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--border-dim);">
            <span style="color:var(--text-dim);">Placed</span>
            <span><?= date('M j, Y', strtotime($order['created_at'])) ?></span>
          </div>
          <?php if($order['deadline']): ?>
          <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--border-dim);">
            <span style="color:var(--text-dim);">Deadline</span>
            <span style="color:var(--neon-red);"><?= date('M j, Y', strtotime($order['deadline'])) ?></span>
          </div>
          <?php endif; ?>
          <?php if($order['completed_at']): ?>
          <div style="display:flex;justify-content:space-between;padding:6px 0;">
            <span style="color:var(--text-dim);">Completed</span>
            <span style="color:var(--neon-cyan);"><?= date('M j, Y', strtotime($order['completed_at'])) ?></span>
          </div>
          <?php endif; ?>
        </div>
        <?php if(!in_array($order['status'],['completed','cancelled'])): ?>
        <a href="#" class="btn btn-outline btn-sm btn-block" style="margin-top:12px;" onclick="return false;" title="Coming soon">⚠️ Raise Dispute</a>
        <?php endif; ?>
      </div>
    </div>

  </div>

</div>
</section>

<!-- Deliver Modal -->
<div class="modal-overlay" id="deliver-modal">
  <div class="modal-box">
    <div class="modal-head">
      <h3>📦 Mark Order as Delivered</h3>
      <button class="modal-close" data-modal-close="deliver-modal">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="mark_delivered">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Delivery Message</label>
          <textarea name="delivery_message" class="form-control" rows="4" placeholder="Describe what you've delivered, any instructions for the client, links to files, etc."></textarea>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-outline btn-sm" data-modal-close="deliver-modal">Cancel</button>
        <button type="submit" class="btn btn-primary btn-sm">📦 Confirm Delivery</button>
      </div>
    </form>
  </div>
</div>

<script>
// Auto-scroll messages
const container = document.getElementById('msg-container');
if (container) container.scrollTop = container.scrollHeight;
</script>

<?php include '../includes/footer.php'; ?>
