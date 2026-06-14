<?php
require_once '../includes/config.php';
$page_title = 'Settings';
$base = '../';
if (!isLoggedIn()) redirect('../pages/login.php');
$user = getCurrentUser($conn);
$uid  = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD']=='POST') {
    $action = $_POST['action'] ?? 'profile';

    if ($action=='profile') {
        $full_name   = clean($conn, $_POST['full_name'] ?? '');
        $bio         = clean($conn, $_POST['bio'] ?? '');
        $skills      = clean($conn, $_POST['skills'] ?? '');
        $university  = clean($conn, $_POST['university'] ?? '');
        $hourly_rate = (float)($_POST['hourly_rate'] ?? 0);
        $portfolio   = clean($conn, $_POST['portfolio_url'] ?? '');
        $github      = clean($conn, $_POST['github_url'] ?? '');
        $linkedin    = clean($conn, $_POST['linkedin_url'] ?? '');
        $gpa         = min(4.0,(float)($_POST['gpa'] ?? 0));

        // Handle avatar upload
        $avatar = $user['avatar'];
        if (!empty($_FILES['avatar']['name'])) {
            $ext = strtolower(pathinfo($_FILES['avatar']['name'],PATHINFO_EXTENSION));
            if (in_array($ext,['jpg','jpeg','png','gif','webp'])) {
                $fname = 'avatar_'.$uid.'_'.time().'.'.$ext;
                if (move_uploaded_file($_FILES['avatar']['tmp_name'],'../uploads/avatars/'.$fname)) {
                    $avatar = $fname;
                }
            }
        }

        $conn->query("UPDATE users SET
            full_name='$full_name', bio='$bio', skills='$skills', university='$university',
            hourly_rate=$hourly_rate, portfolio_url='$portfolio', github_url='$github',
            linkedin_url='$linkedin', gpa=$gpa, avatar='$avatar'
            WHERE id=$uid");
        setFlash('success','⚡ Profile updated successfully!');
    }

    if ($action=='password') {
        $current  = $_POST['current_password'] ?? '';
        $new      = $_POST['new_password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';
        if (!password_verify($current, $user['password'])) {
            setFlash('error','Current password is incorrect.');
        } elseif (strlen($new) < 6) {
            setFlash('error','New password must be at least 6 characters.');
        } elseif ($new !== $confirm) {
            setFlash('error','Passwords do not match.');
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $conn->query("UPDATE users SET password='$hashed' WHERE id=$uid");
            setFlash('success','Password changed successfully!');
        }
    }

    redirect('settings.php');
}

$user = getCurrentUser($conn);
include '../includes/header.php';
?>
<div class="page-header">
  <div class="container page-header-inner">
    <div class="section-eyebrow">CONFIGURATION</div>
    <h1>Account Settings</h1>
  </div>
</div>
<section class="section" style="padding-top:40px;">
<div class="container" style="max-width:800px;">

  <!-- Tabs -->
  <div class="tabs-container">
    <div class="tabs" style="margin-bottom:28px;">
      <button class="tab-btn active" data-tab="tab-profile">Profile</button>
      <button class="tab-btn" data-tab="tab-password">Password</button>
      <button class="tab-btn" data-tab="tab-avatar">Avatar</button>
    </div>

    <!-- Profile Tab -->
    <div id="tab-profile" class="tab-panel active">
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="profile">
        <div class="card" style="padding:28px;">
          <h3 style="color:var(--neon-cyan);margin-bottom:20px;">Personal Information</h3>
          <div class="grid-2" style="gap:16px;">
            <div class="form-group" style="margin:0;">
              <label class="form-label">Full Name</label>
              <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>">
            </div>
            <div class="form-group" style="margin:0;">
              <label class="form-label">Username</label>
              <input type="text" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" disabled style="opacity:.5;">
              <div class="form-hint">Username cannot be changed.</div>
            </div>
          </div>
          <div style="height:16px;"></div>
          <div class="form-group">
            <label class="form-label">Bio / About Me</label>
            <textarea name="bio" class="form-control" rows="5" placeholder="Tell clients about yourself, your experience, and what makes you unique..."><?= htmlspecialchars($user['bio']??'') ?></textarea>
          </div>
          <?php if($user['role']=='student'): ?>
          <div class="grid-2" style="gap:16px;">
            <div class="form-group" style="margin:0;">
              <label class="form-label">University</label>
              <input type="text" name="university" class="form-control" value="<?= htmlspecialchars($user['university']) ?>" placeholder="Your university name">
            </div>
            <div class="form-group" style="margin:0;">
              <label class="form-label">GPA (0.00 - 4.00)</label>
              <input type="number" name="gpa" class="form-control" min="0" max="4" step="0.01" value="<?= $user['gpa'] ?>">
            </div>
          </div>
          <div style="height:16px;"></div>
          <div class="grid-2" style="gap:16px;">
            <div class="form-group" style="margin:0;">
              <label class="form-label">Skills <span style="color:var(--text-dim)">(comma separated)</span></label>
              <input type="text" name="skills" class="form-control" value="<?= htmlspecialchars($user['skills']??'') ?>" placeholder="PHP, React, Python, Design...">
            </div>
            <div class="form-group" style="margin:0;">
              <label class="form-label">Hourly Rate (¥)</label>
              <input type="number" name="hourly_rate" class="form-control" min="0" step="5" value="<?= $user['hourly_rate'] ?>">
            </div>
          </div>
          <div style="height:16px;"></div>
          <div class="grid-3" style="gap:16px;">
            <div class="form-group" style="margin:0;">
              <label class="form-label">Portfolio URL</label>
              <input type="url" name="portfolio_url" class="form-control" value="<?= htmlspecialchars($user['portfolio_url']??'') ?>" placeholder="https://yoursite.com">
            </div>
            <div class="form-group" style="margin:0;">
              <label class="form-label">GitHub URL</label>
              <input type="url" name="github_url" class="form-control" value="<?= htmlspecialchars($user['github_url']??'') ?>" placeholder="https://github.com/you">
            </div>
            <div class="form-group" style="margin:0;">
              <label class="form-label">LinkedIn URL</label>
              <input type="url" name="linkedin_url" class="form-control" value="<?= htmlspecialchars($user['linkedin_url']??'') ?>" placeholder="https://linkedin.com/in/you">
            </div>
          </div>
          <?php endif; ?>
          <div style="margin-top:24px;display:flex;justify-content:flex-end;">
            <button type="submit" class="btn btn-primary">⚡ Save Changes</button>
          </div>
        </div>
      </form>
    </div>

    <!-- Password Tab -->
    <div id="tab-password" class="tab-panel">
      <form method="POST">
        <input type="hidden" name="action" value="password">
        <div class="card" style="padding:28px;max-width:440px;">
          <h3 style="color:var(--neon-cyan);margin-bottom:20px;">Change Password</h3>
          <div class="form-group">
            <label class="form-label">Current Password</label>
            <input type="password" name="current_password" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">New Password</label>
            <input type="password" name="new_password" class="form-control" required>
            <div class="form-hint">Minimum 6 characters.</div>
          </div>
          <div class="form-group">
            <label class="form-label">Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control" required>
          </div>
          <button type="submit" class="btn btn-danger">🔐 Change Password</button>
        </div>
      </form>
    </div>

    <!-- Avatar Tab -->
    <div id="tab-avatar" class="tab-panel">
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="profile">
        <div class="card" style="padding:28px;max-width:440px;">
          <h3 style="color:var(--neon-cyan);margin-bottom:20px;">Profile Avatar</h3>
          <div style="text-align:center;margin-bottom:20px;">
            <?php if($user['avatar']): ?>
            <img id="avatar-preview" src="../uploads/avatars/<?= htmlspecialchars($user['avatar']) ?>" class="avatar avatar-xl" style="margin:0 auto;">
            <?php else: ?>
            <div class="avatar-placeholder avatar-xl" style="margin:0 auto;font-size:3rem;" id="avatar-placeholder"><?= strtoupper(substr($user['username'],0,1)) ?></div>
            <img id="avatar-preview" src="" style="display:none;" class="avatar avatar-xl">
            <?php endif; ?>
          </div>
          <div class="form-group">
            <label class="form-label">Upload New Avatar</label>
            <input type="file" name="avatar" class="form-control" accept="image/*" onchange="previewImage(this,'avatar-preview')">
            <div class="form-hint">Recommended: Square image, min 200×200px. Max 2MB.</div>
          </div>
          <button type="submit" class="btn btn-primary">⚡ Update Avatar</button>
        </div>
      </form>
    </div>
  </div>
</div>
</section>
<?php include '../includes/footer.php'; ?>
