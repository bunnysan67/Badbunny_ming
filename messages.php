<?php
require_once '../includes/config.php';
$page_title = 'Messages';
$base = '../';
if (!isLoggedIn()) redirect('../pages/login.php');
$user = getCurrentUser($conn);
$uid  = (int)$user['id'];

$to_id = (int)($_GET['to'] ?? 0);

// Get all conversations (unique users)
$convos_q = $conn->query("
  SELECT u.id, u.username, u.full_name, u.avatar, u.level, u.last_seen,
    (SELECT body FROM messages WHERE (from_id=$uid AND to_id=u.id) OR (from_id=u.id AND to_id=$uid) ORDER BY created_at DESC LIMIT 1) as last_msg,
    (SELECT created_at FROM messages WHERE (from_id=$uid AND to_id=u.id) OR (from_id=u.id AND to_id=$uid) ORDER BY created_at DESC LIMIT 1) as last_time,
    (SELECT COUNT(*) FROM messages WHERE from_id=u.id AND to_id=$uid AND is_read=0) as unread
  FROM users u
  WHERE u.id IN (
    SELECT DISTINCT IF(from_id=$uid, to_id, from_id) FROM messages WHERE from_id=$uid OR to_id=$uid
  )
  ORDER BY last_time DESC
");
$convos = $convos_q ? $convos_q->fetch_all(MYSQLI_ASSOC) : [];

// If to_id from GET and not in convos, add them
$chat_user = null;
if ($to_id && $to_id != $uid) {
    $cu = $conn->query("SELECT * FROM users WHERE id=$to_id")->fetch_assoc();
    if ($cu) {
        $chat_user = $cu;
        // Mark as read
        $conn->query("UPDATE messages SET is_read=1 WHERE from_id=$to_id AND to_id=$uid");
    }
} elseif (!empty($convos)) {
    $chat_user = $conn->query("SELECT * FROM users WHERE id={$convos[0]['id']}")->fetch_assoc();
    $to_id = $convos[0]['id'];
    $conn->query("UPDATE messages SET is_read=1 WHERE from_id=$to_id AND to_id=$uid");
}

// Handle send
if ($_SERVER['REQUEST_METHOD']=='POST' && $chat_user) {
    $body = clean($conn, $_POST['message'] ?? '');
    if ($body) {
        $tid = (int)$chat_user['id'];
        $conn->query("INSERT INTO messages (from_id,to_id,body) VALUES ($uid,$tid,'$body')");
        $conn->query("INSERT INTO notifications (user_id,type,title,body,link)
            VALUES ($tid,'message','New Message','You have a new message from ".addslashes($user['username'])."','messages.php?to=$uid')");
    }
    redirect('messages.php?to='.$to_id);
}

// Get messages with chat_user
$msgs = [];
if ($chat_user) {
    $tid = (int)$chat_user['id'];
    $mq  = $conn->query("SELECT m.*, u.username, u.full_name, u.avatar FROM messages m JOIN users u ON m.from_id=u.id WHERE (from_id=$uid AND to_id=$tid) OR (from_id=$tid AND to_id=$uid) ORDER BY created_at ASC LIMIT 100");
    $msgs = $mq ? $mq->fetch_all(MYSQLI_ASSOC) : [];
}

include '../includes/header.php';
?>
<div style="padding-top:64px;"></div>
<div style="height:calc(100vh - 64px);display:flex;overflow:hidden;">

  <!-- Sidebar: Conversations -->
  <div style="width:300px;border-right:1px solid var(--border-dim);overflow-y:auto;background:var(--bg-deep);flex-shrink:0;">
    <div style="padding:16px;border-bottom:1px solid var(--border-dim);font-family:var(--font-mono);font-size:.8rem;color:var(--neon-cyan);letter-spacing:2px;">
      ⚡ MESSAGES
    </div>
    <?php if(empty($convos) && !$chat_user): ?>
    <div style="padding:24px;text-align:center;color:var(--text-dim);font-size:.85rem;">No conversations yet.</div>
    <?php else: ?>
    <!-- Current chat_user (if from GET) -->
    <?php if($chat_user && !array_filter($convos,fn($c)=>$c['id']==$chat_user['id'])): ?>
    <a href="messages.php?to=<?= $chat_user['id'] ?>" style="text-decoration:none;">
      <div style="padding:14px 16px;background:rgba(0,255,204,0.08);border-left:3px solid var(--neon-cyan);display:flex;gap:12px;align-items:center;">
        <?php if($chat_user['avatar']): ?>
        <img src="../uploads/avatars/<?= htmlspecialchars($chat_user['avatar']) ?>" class="avatar avatar-sm">
        <?php else: ?>
        <div class="avatar-placeholder avatar-sm" style="font-size:.85rem;flex-shrink:0;"><?= strtoupper(substr($chat_user['username'],0,1)) ?></div>
        <?php endif; ?>
        <div style="flex:1;min-width:0;">
          <div style="color:var(--text-primary);font-size:.9rem;"><?= htmlspecialchars($chat_user['full_name']?:$chat_user['username']) ?></div>
          <div style="color:var(--text-dim);font-size:.72rem;">New conversation</div>
        </div>
      </div>
    </a>
    <?php endif; ?>
    <?php foreach($convos as $cv): ?>
    <a href="messages.php?to=<?= $cv['id'] ?>" style="text-decoration:none;">
      <div style="padding:14px 16px;<?= $to_id==$cv['id']?'background:rgba(0,255,204,0.08);border-left:3px solid var(--neon-cyan)':'border-left:3px solid transparent' ?>;display:flex;gap:12px;align-items:center;border-bottom:1px solid rgba(255,255,255,0.03);transition:var(--transition);">
        <?php if($cv['avatar']): ?>
        <img src="../uploads/avatars/<?= htmlspecialchars($cv['avatar']) ?>" class="avatar avatar-sm" style="flex-shrink:0;">
        <?php else: ?>
        <div class="avatar-placeholder avatar-sm" style="font-size:.85rem;flex-shrink:0;"><?= strtoupper(substr($cv['username'],0,1)) ?></div>
        <?php endif; ?>
        <div style="flex:1;min-width:0;">
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <div style="color:var(--text-primary);font-size:.88rem;font-weight:<?= $cv['unread']>0?'700':'400' ?>;"><?= htmlspecialchars($cv['full_name']?:$cv['username']) ?></div>
            <?php if($cv['unread']>0): ?><span class="notif-badge"><?= $cv['unread'] ?></span><?php endif; ?>
          </div>
          <div style="color:var(--text-dim);font-size:.75rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars(substr($cv['last_msg']??'',0,40)) ?></div>
        </div>
      </div>
    </a>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Chat Area -->
  <div style="flex:1;display:flex;flex-direction:column;overflow:hidden;">
    <?php if($chat_user): ?>
    <!-- Chat header -->
    <div style="padding:14px 20px;border-bottom:1px solid var(--border-dim);background:var(--bg-deep);display:flex;gap:12px;align-items:center;">
      <?php if($chat_user['avatar']): ?>
      <img src="../uploads/avatars/<?= htmlspecialchars($chat_user['avatar']) ?>" class="avatar avatar-sm">
      <?php else: ?>
      <div class="avatar-placeholder avatar-sm" style="font-size:.85rem;"><?= strtoupper(substr($chat_user['username'],0,1)) ?></div>
      <?php endif; ?>
      <div>
        <div style="font-weight:600;color:var(--text-primary);"><?= htmlspecialchars($chat_user['full_name']?:$chat_user['username']) ?></div>
        <div style="font-size:.72rem;color:var(--text-dim);">@<?= htmlspecialchars($chat_user['username']) ?></div>
      </div>
      <div style="margin-left:auto;display:flex;gap:8px;">
        <a href="profile.php?id=<?= $chat_user['id'] ?>" class="btn btn-outline btn-sm">View Profile</a>
      </div>
    </div>

    <!-- Messages -->
    <div style="flex:1;overflow-y:auto;padding:20px;display:flex;flex-direction:column;gap:4px;" id="chat-msgs">
      <?php if(empty($msgs)): ?>
      <div style="text-align:center;color:var(--text-dim);font-size:.88rem;margin-top:60px;">
        <div style="font-size:3rem;margin-bottom:12px;">💬</div>
        Start the conversation with <?= htmlspecialchars($chat_user['full_name']?:$chat_user['username']) ?>!
      </div>
      <?php else: ?>
      <?php foreach($msgs as $m): ?>
      <div style="display:flex;flex-direction:column;align-items:<?= $m['from_id']==$uid?'flex-end':'flex-start' ?>;margin-bottom:8px;">
        <?php if($m['from_id']!=$uid): ?>
        <div style="font-size:.72rem;color:var(--text-dim);margin-bottom:3px;"><?= htmlspecialchars($m['full_name']?:$m['username']) ?></div>
        <?php endif; ?>
        <div class="msg-bubble <?= $m['from_id']==$uid?'mine':'theirs' ?>"><?= nl2br(htmlspecialchars($m['body'])) ?></div>
        <div class="msg-time"><?= timeAgo($m['created_at']) ?></div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Send message -->
    <div style="padding:14px 20px;border-top:1px solid var(--border-dim);background:var(--bg-deep);">
      <form method="POST" style="display:flex;gap:10px;">
        <input type="text" name="message" class="form-control" placeholder="Type your message..." required style="flex:1;">
        <button type="submit" class="btn btn-primary">Send →</button>
      </form>
    </div>
    <?php else: ?>
    <div style="flex:1;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:12px;color:var(--text-dim);">
      <div style="font-size:4rem;">💬</div>
      <h3 style="color:var(--text-secondary);">Select a conversation</h3>
      <p style="font-size:.88rem;">or browse freelancers to start chatting</p>
      <a href="freelancers.php" class="btn btn-outline">Browse Talents</a>
    </div>
    <?php endif; ?>
  </div>

</div>

<script>
const chatMsgs = document.getElementById('chat-msgs');
if (chatMsgs) chatMsgs.scrollTop = chatMsgs.scrollHeight;
</script>

<?php // No footer for full-height layout — just close body ?>
<script src="../js/app.js"></script>
</body></html>
