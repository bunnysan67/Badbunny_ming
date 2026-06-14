<?php
require_once '../includes/config.php';
$page_title = 'Join the Dynasty';
$base = '../';

$prefill_role = isset($_GET['role']) && $_GET['role']=='client' ? 'client' : 'student';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username  = clean($conn, $_POST['username'] ?? '');
    $email     = clean($conn, $_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';
    $full_name = clean($conn, $_POST['full_name'] ?? '');
    $role      = in_array($_POST['role']??'', ['student','client']) ? $_POST['role'] : 'student';
    $university= clean($conn, $_POST['university'] ?? '');
    $errors    = [];

    if (strlen($username) < 3)           $errors[] = 'Username must be at least 3 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if (strlen($password) < 6)           $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm)          $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        // Check duplicates
        $chk = $conn->query("SELECT id FROM users WHERE username='$username' OR email='$email'");
        if ($chk && $chk->num_rows > 0) {
            $errors[] = 'Username or email already taken.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $conn->query("INSERT INTO users (username,email,password,full_name,role,university)
                VALUES ('$username','$email','$hashed','$full_name','$role','$university')");
            $new_id = $conn->insert_id;
            $_SESSION['user_id'] = $new_id;
            setFlash('success', '⚡ Welcome to the Dynasty, ' . $full_name . '!');
            redirect('../pages/dashboard.php');
        }
    }
}
include '../includes/header.php';
?>

<div class="page-header">
  <div class="container page-header-inner">
    <div class="section-eyebrow">NEW WARRIOR REGISTRATION</div>
    <h1>Join the Dynasty</h1>
    <p>Create your account and step into the neon future.</p>
  </div>
</div>

<section class="section" style="padding:60px 0;">
  <div class="container" style="max-width:560px;margin:0 auto;">
    <div class="card" style="padding:40px;position:relative;overflow:hidden;">
      <div style="position:absolute;right:-30px;top:-30px;font-size:150px;color:rgba(0,255,204,0.03);font-family:var(--font-serif);pointer-events:none;">龍</div>

      <?php if (!empty($errors)): ?>
        <?php foreach($errors as $err): ?>
          <div class="alert alert-error">⚠️ <?= htmlspecialchars($err) ?></div>
        <?php endforeach; ?>
      <?php endif; ?>

      <form method="POST">
        <!-- Role toggle -->
        <div class="form-group">
          <label class="form-label">I am a...</label>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <label style="cursor:pointer;">
              <input type="radio" name="role" value="student" <?= $prefill_role=='student'?'checked':'' ?> style="display:none;" class="role-radio">
              <div class="role-box card" style="padding:16px;text-align:center;border:2px solid var(--border-dim);transition:var(--transition);">
                <div style="font-size:1.8rem;margin-bottom:8px;">🎓</div>
                <div style="font-family:var(--font-serif);font-weight:700;">Student</div>
                <div style="font-size:.78rem;color:var(--text-dim);">Offer services & earn</div>
              </div>
            </label>
            <label style="cursor:pointer;">
              <input type="radio" name="role" value="client" <?= $prefill_role=='client'?'checked':'' ?> style="display:none;" class="role-radio">
              <div class="role-box card" style="padding:16px;text-align:center;border:2px solid var(--border-dim);transition:var(--transition);">
                <div style="font-size:1.8rem;margin-bottom:8px;">💼</div>
                <div style="font-family:var(--font-serif);font-weight:700;">Client</div>
                <div style="font-size:.78rem;color:var(--text-dim);">Hire talent & grow</div>
              </div>
            </label>
          </div>
        </div>

        <div class="grid-2" style="gap:16px;">
          <div class="form-group" style="margin:0;">
            <label class="form-label">Full Name</label>
            <input type="text" name="full_name" class="form-control" placeholder="Li Wei" value="<?= htmlspecialchars($_POST['full_name']??'') ?>" required>
          </div>
          <div class="form-group" style="margin:0;">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" placeholder="dragon_coder" value="<?= htmlspecialchars($_POST['username']??'') ?>" required>
          </div>
        </div>
        <div style="height:16px;"></div>

        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" placeholder="you@university.edu" value="<?= htmlspecialchars($_POST['email']??'') ?>" required>
        </div>

        <div id="university-field" class="form-group" style="<?= $prefill_role=='client'?'display:none':'' ?>">
          <label class="form-label">University <span style="color:var(--text-dim)">(optional)</span></label>
          <input type="text" name="university" class="form-control" placeholder="e.g. Beijing Tech University" value="<?= htmlspecialchars($_POST['university']??'') ?>">
        </div>

        <div class="grid-2" style="gap:16px;">
          <div class="form-group" style="margin:0;">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" placeholder="••••••••" required>
          </div>
          <div class="form-group" style="margin:0;">
            <label class="form-label">Confirm</label>
            <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" required>
          </div>
        </div>
        <div style="height:16px;"></div>

        <div style="margin-bottom:20px;">
          <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;">
            <input type="checkbox" required style="margin-top:3px;accent-color:var(--neon-cyan);">
            <span style="font-size:.85rem;color:var(--text-secondary);">I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>.</span>
          </label>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg">⚡ JOIN THE DYNASTY</button>
      </form>

      <div class="dragon-divider" style="margin:24px 0;">OR</div>

      <div style="text-align:center;color:var(--text-secondary);font-size:.9rem;">
        Already a warrior? <a href="login.php">Sign In →</a>
      </div>
    </div>
  </div>
</section>

<script>
// Role toggle visual
document.querySelectorAll('.role-radio').forEach(r => {
  r.addEventListener('change', function() {
    document.querySelectorAll('.role-box').forEach(b => {
      b.style.borderColor = 'var(--border-dim)';
      b.style.background = '';
    });
    this.nextElementSibling.style.borderColor = 'var(--neon-cyan)';
    this.nextElementSibling.style.background = 'rgba(0,255,204,0.05)';
    document.getElementById('university-field').style.display = this.value==='student'?'block':'none';
  });
  if (r.checked) {
    r.nextElementSibling.style.borderColor = 'var(--neon-cyan)';
    r.nextElementSibling.style.background = 'rgba(0,255,204,0.05)';
  }
});
</script>

<?php include '../includes/footer.php'; ?>
