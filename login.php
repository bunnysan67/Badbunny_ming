<?php
require_once '../includes/config.php';
$page_title = 'Sign In';
$base = '../';

if (isLoggedIn()) redirect('../pages/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email    = clean($conn, $_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $r = $conn->query("SELECT * FROM users WHERE email='$email' AND is_active=1");
        if ($r && $r->num_rows == 1) {
            $u = $r->fetch_assoc();
            if (password_verify($password, $u['password'])) {
                $_SESSION['user_id'] = $u['id'];
                $conn->query("UPDATE users SET last_seen=NOW() WHERE id={$u['id']}");
                setFlash('success', '⚡ Welcome back, ' . ($u['full_name'] ?: $u['username']) . '!');
                $next = $_GET['next'] ?? '../pages/dashboard.php';
                redirect($next);
            } else {
                $error = 'Invalid password.';
            }
        } else {
            $error = 'Account not found or deactivated.';
        }
    }
}
include '../includes/header.php';
?>

<div style="min-height:100vh;display:flex;align-items:center;padding:100px 0 60px;">
  <div class="container" style="max-width:480px;margin:0 auto;width:100%;">

    <div style="text-align:center;margin-bottom:32px;">
      <div style="font-size:4rem;margin-bottom:8px;">⚡</div>
      <h1 style="font-size:2rem;">Welcome Back</h1>
      <p>Sign in to your Dynasty account.</p>
    </div>

    <div class="card" style="padding:36px;position:relative;overflow:hidden;">
      <div style="position:absolute;right:-20px;bottom:-40px;font-size:180px;color:rgba(0,255,204,0.03);font-family:var(--font-serif);pointer-events:none;">鳳</div>

      <?php if ($error): ?>
        <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST">
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" placeholder="you@university.edu"
            value="<?= htmlspecialchars($_POST['email']??'') ?>" autofocus required>
        </div>
        <div class="form-group">
          <label class="form-label" style="display:flex;justify-content:space-between;">
            <span>Password</span>
            <a href="#" style="font-size:.78rem;color:var(--neon-gold);">Forgot password?</a>
          </label>
          <input type="password" name="password" class="form-control" placeholder="••••••••" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg">⚡ ENTER THE DYNASTY</button>
      </form>

      <div class="dragon-divider" style="margin:24px 0;">OR</div>

      <div style="text-align:center;color:var(--text-secondary);font-size:.9rem;">
        New warrior? <a href="register.php">Create Account →</a>
      </div>

      <!-- Quick demo logins -->
      <div style="margin-top:24px;padding:16px;background:rgba(255,170,0,0.05);border:1px solid rgba(255,170,0,0.15);border-radius:var(--radius);">
        <div style="font-family:var(--font-mono);font-size:.72rem;color:var(--neon-gold);margin-bottom:10px;">⚡ QUICK DEMO ACCESS</div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <button onclick="fillLogin('admin@neondynasty.com','admin123')" class="btn btn-outline btn-sm" style="font-size:.75rem;">Admin</button>
          <button onclick="fillLogin('demo@student.com','demo123')" class="btn btn-outline btn-sm" style="font-size:.75rem;">Student</button>
          <button onclick="fillLogin('client@demo.com','demo123')" class="btn btn-outline btn-sm" style="font-size:.75rem;">Client</button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function fillLogin(email, pass) {
  document.querySelector('input[name=email]').value = email;
  document.querySelector('input[name=password]').value = pass;
}
</script>

<?php include '../includes/footer.php'; ?>
