<?php
require_once '../includes/config.php';
$page_title = 'Wallet';
$base = '../';
if (!isLoggedIn()) redirect('../pages/login.php');
$user = getCurrentUser($conn);
$uid  = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD']=='POST') {
    $action = $_POST['action'] ?? '';
    if ($action=='topup') {
        $amount = (float)$_POST['amount'];
        if ($amount >= 10) {
            $conn->query("UPDATE users SET balance=balance+$amount WHERE id=$uid");
            $conn->query("INSERT INTO transactions (user_id,type,amount,description) VALUES ($uid,'credit',$amount,'Wallet top-up')");
            setFlash('success','¥'.number_format($amount,0).' added to your wallet!');
        } else { setFlash('error','Minimum top-up is ¥10.'); }
    }
    if ($action=='withdraw') {
        $amount = (float)$_POST['amount'];
        if ($amount >= 50 && $amount <= $user['balance']) {
            $conn->query("UPDATE users SET balance=balance-$amount WHERE id=$uid");
            $conn->query("INSERT INTO transactions (user_id,type,amount,description) VALUES ($uid,'withdrawal',$amount,'Withdrawal request')");
            setFlash('success','Withdrawal of ¥'.number_format($amount,0).' requested!');
        } elseif ($amount > $user['balance']) { setFlash('error','Insufficient balance.'); }
        else { setFlash('error','Minimum withdrawal is ¥50.'); }
    }
    redirect('wallet.php');
}

$user = getCurrentUser($conn);
$txns_q = $conn->query("SELECT * FROM transactions WHERE user_id=$uid ORDER BY created_at DESC LIMIT 30");
$txns = $txns_q ? $txns_q->fetch_all(MYSQLI_ASSOC) : [];

$total_earned   = (float)$user['total_earned'];
$total_spent_r  = $conn->query("SELECT SUM(amount) as s FROM transactions WHERE user_id=$uid AND type='debit'");
$total_spent    = $total_spent_r ? (float)($total_spent_r->fetch_assoc()['s'] ?? 0) : 0;

include '../includes/header.php';
?>
<div class="page-header">
  <div class="container page-header-inner">
    <div class="section-eyebrow">TREASURY</div>
    <h1>My Wallet</h1>
  </div>
</div>
<section class="section" style="padding-top:40px;">
<div class="container">
  <div style="display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:flex-start;">
    <div>
      <!-- Balance cards -->
      <div class="grid-3" style="margin-bottom:24px;">
        <div class="wallet-card" style="grid-column:span 1;">
          <div style="font-family:var(--font-mono);font-size:.72rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:2px;margin-bottom:8px;">Available Balance</div>
          <div class="wallet-balance">¥<?= number_format($user['balance'],2) ?></div>
        </div>
        <div class="dash-card gold" style="padding:20px;">
          <div style="font-family:var(--font-mono);font-size:1.4rem;color:var(--neon-gold);">¥<?= number_format($total_earned,0) ?></div>
          <div style="font-size:.72rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:1px;margin-top:4px;">Total Earned</div>
        </div>
        <div class="dash-card red" style="padding:20px;">
          <div style="font-family:var(--font-mono);font-size:1.4rem;color:var(--neon-red);">¥<?= number_format($total_spent,0) ?></div>
          <div style="font-size:.72rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:1px;margin-top:4px;">Total Spent</div>
        </div>
      </div>

      <!-- Transactions -->
      <div class="card">
        <div class="card-header"><h3 style="margin:0;font-size:1rem;">Transaction History</h3></div>
        <?php if(empty($txns)): ?>
        <div class="empty-state" style="padding:40px;"><div class="empty-icon">💳</div><h3>No transactions</h3></div>
        <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Description</th><th>Type</th><th>Amount</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach($txns as $tx): ?>
            <tr>
              <td><?= htmlspecialchars($tx['description']) ?></td>
              <td><span class="badge <?= $tx['type']=='credit'?'badge-cyan':($tx['type']=='withdrawal'?'badge-red':'badge-gold') ?>"><?= ucfirst($tx['type']) ?></span></td>
              <td style="font-family:var(--font-mono);color:<?= in_array($tx['type'],['credit','refund'])?'var(--neon-cyan)':'var(--neon-red)' ?>;">
                <?= in_array($tx['type'],['credit','refund'])?'+':'-' ?>¥<?= number_format($tx['amount'],0) ?>
              </td>
              <td style="font-size:.8rem;"><?= timeAgo($tx['created_at']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Actions sidebar -->
    <div>
      <!-- Top up -->
      <div class="card" style="padding:24px;margin-bottom:16px;">
        <h4 style="color:var(--neon-cyan);margin-bottom:16px;">💳 Top Up Wallet</h4>
        <form method="POST">
          <input type="hidden" name="action" value="topup">
          <div class="form-group">
            <label class="form-label">Amount (¥)</label>
            <input type="number" name="amount" class="form-control" min="10" step="10" placeholder="100" required>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
            <?php foreach([50,100,200,500] as $amt): ?>
            <button type="button" onclick="this.closest('form').querySelector('input[name=amount]').value=<?= $amt ?>" class="btn btn-outline btn-sm">¥<?= $amt ?></button>
            <?php endforeach; ?>
          </div>
          <div style="font-size:.75rem;color:var(--text-dim);margin-bottom:12px;">
            🔒 Secure demo payment. In production, integrate with payment gateway.
          </div>
          <button type="submit" class="btn btn-primary btn-block">⚡ Add Funds</button>
        </form>
      </div>

      <!-- Withdraw -->
      <?php if($user['balance'] >= 50): ?>
      <div class="card" style="padding:24px;margin-bottom:16px;">
        <h4 style="color:var(--neon-gold);margin-bottom:16px;">💰 Withdraw Funds</h4>
        <form method="POST">
          <input type="hidden" name="action" value="withdraw">
          <div class="form-group">
            <label class="form-label">Amount (¥)</label>
            <input type="number" name="amount" class="form-control" min="50" max="<?= floor($user['balance']) ?>" placeholder="50" required>
            <div class="form-hint">Min ¥50 · Available: ¥<?= number_format($user['balance'],0) ?></div>
          </div>
          <div class="form-group">
            <label class="form-label">Bank / Payment Account</label>
            <input type="text" class="form-control" placeholder="Bank account / Alipay / WeChat Pay" required>
          </div>
          <button type="submit" class="btn btn-gold btn-block">Request Withdrawal</button>
        </form>
      </div>
      <?php endif; ?>

      <!-- Info -->
      <div class="card" style="padding:20px;">
        <div class="section-eyebrow" style="margin-bottom:12px;">PLATFORM FEES</div>
        <div style="font-size:.82rem;color:var(--text-secondary);line-height:2;">
          <div style="display:flex;justify-content:space-between;"><span>Platform commission</span><span style="color:var(--neon-red);">10%</span></div>
          <div style="display:flex;justify-content:space-between;"><span>Withdrawal fee</span><span style="color:var(--neon-red);">Free</span></div>
          <div style="display:flex;justify-content:space-between;"><span>Payment protection</span><span style="color:var(--neon-cyan);">✓ Escrow</span></div>
          <div style="display:flex;justify-content:space-between;"><span>Processing time</span><span>1-3 days</span></div>
        </div>
      </div>
    </div>
  </div>
</div>
</section>
<?php include '../includes/footer.php'; ?>
