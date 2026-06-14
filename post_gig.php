<?php
require_once '../includes/config.php';
$page_title = 'Post a Gig';
$base = '../';

if (!isLoggedIn()) { setFlash('error','Please login first.'); redirect('../pages/login.php'); }
$user = getCurrentUser($conn);
if ($user['role'] == 'client') { setFlash('error','Clients cannot post gigs.'); redirect('../pages/dashboard.php'); }

$errors = [];
$edit_id = (int)($_GET['edit'] ?? 0);
$existing = null;

// Load existing gig for edit
if ($edit_id) {
    $uid = (int)$_SESSION['user_id'];
    $q = $conn->query("SELECT * FROM gigs WHERE id=$edit_id AND user_id=$uid");
    if ($q && $q->num_rows > 0) $existing = $q->fetch_assoc();
    else $edit_id = 0;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title     = clean($conn, $_POST['title'] ?? '');
    $desc      = clean($conn, $_POST['description'] ?? '');
    $cat_id    = (int)($_POST['category_id'] ?? 0);
    $p_basic   = (float)($_POST['price_basic'] ?? 5);
    $p_std     = (float)($_POST['price_standard'] ?? 0);
    $p_prem    = (float)($_POST['price_premium'] ?? 0);
    $delivery  = (int)($_POST['delivery_days'] ?? 3);
    $revisions = (int)($_POST['revisions'] ?? 1);
    $tags      = clean($conn, $_POST['tags'] ?? '');
    $uid       = (int)$_SESSION['user_id'];

    if (strlen($title) < 10)       $errors[] = 'Title must be at least 10 characters.';
    if (strlen($desc)  < 50)       $errors[] = 'Description must be at least 50 characters.';
    if (!$cat_id)                  $errors[] = 'Please select a category.';
    if ($p_basic < 1)              $errors[] = 'Basic price must be at least ¥1.';
    if ($delivery < 1)             $errors[] = 'Delivery must be at least 1 day.';

    // Handle cover image upload
    $cover = $existing['cover_image'] ?? '';
    if (!empty($_FILES['cover_image']['name'])) {
        $allowed = ['jpg','jpeg','png','gif','webp'];
        $ext     = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $errors[] = 'Invalid image format. Use JPG, PNG, GIF, or WEBP.';
        } else {
            $fname = 'gig_' . $uid . '_' . time() . '.' . $ext;
            $dest  = '../uploads/' . $fname;
            if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $dest)) {
                $cover = $fname;
            }
        }
    }

    if (empty($errors)) {
        $slug    = strtolower(preg_replace('/[^a-z0-9]+/','-', $title)) . '-' . time();
        $p_std_  = $p_std   ? "'$p_std'"   : 'NULL';
        $p_prem_ = $p_prem  ? "'$p_prem'"  : 'NULL';

        if ($edit_id) {
            $conn->query("UPDATE gigs SET
                title='$title', description='$desc', category_id=$cat_id,
                price_basic=$p_basic, price_standard=$p_std_, price_premium=$p_prem_,
                delivery_days=$delivery, revisions=$revisions, tags='$tags',
                cover_image='$cover'
                WHERE id=$edit_id AND user_id=$uid");
            setFlash('success','⚡ Gig updated successfully!');
            redirect('../pages/gig.php?id='.$edit_id);
        } else {
            $conn->query("INSERT INTO gigs
                (user_id,category_id,title,slug,description,price_basic,price_standard,price_premium,delivery_days,revisions,tags,cover_image)
                VALUES ($uid,$cat_id,'$title','$slug','$desc',$p_basic,$p_std_,$p_prem_,$delivery,$revisions,'$tags','$cover')");
            $new_id = $conn->insert_id;
            // XP reward
            $conn->query("UPDATE users SET xp=xp+50 WHERE id=$uid");
            setFlash('success','⚡ Gig published! You earned 50 XP!');
            redirect('../pages/gig.php?id='.$new_id);
        }
    }
}

// Categories
$cats_q = $conn->query("SELECT * FROM categories ORDER BY name");
$cats   = $cats_q ? $cats_q->fetch_all(MYSQLI_ASSOC) : [];

include '../includes/header.php';
?>

<div class="page-header">
  <div class="container page-header-inner">
    <div class="section-eyebrow"><?= $edit_id ? 'EDIT SERVICE' : 'LIST A SERVICE' ?></div>
    <h1><?= $edit_id ? 'Edit Your Gig' : 'Post a New Gig' ?></h1>
    <p>Share your skills with the Dynasty. Set your price, describe your service, attract clients.</p>
  </div>
</div>

<section class="section" style="padding:60px 0;">
  <div class="container" style="max-width:800px;">

    <?php if(!empty($errors)): ?>
    <div class="alert alert-error">
      <div><strong>⚠️ Please fix the following:</strong><ul style="margin:8px 0 0 16px;">
        <?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
      </ul></div>
    </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

      <!-- Basic Info -->
      <div class="card" style="padding:28px;margin-bottom:24px;">
        <h3 style="color:var(--neon-cyan);margin-bottom:20px;">📝 Basic Information</h3>

        <div class="form-group">
          <label class="form-label">Gig Title *</label>
          <input type="text" name="title" class="form-control"
            placeholder="e.g. I will build a stunning React website for your business"
            value="<?= htmlspecialchars($existing['title'] ?? $_POST['title'] ?? '') ?>" maxlength="200" required>
          <div class="form-hint">Minimum 10 characters. Be specific and professional.</div>
        </div>

        <div class="form-group">
          <label class="form-label">Category *</label>
          <select name="category_id" class="form-control" required>
            <option value="">Select a category</option>
            <?php foreach($cats as $c): ?>
            <option value="<?= $c['id'] ?>" <?= (($existing['category_id']??$_POST['category_id']??0)==$c['id'])?'selected':'' ?>>
              <?= $c['icon'] ?> <?= htmlspecialchars($c['name']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Description *</label>
          <textarea name="description" class="form-control" rows="8"
            placeholder="Describe your service in detail. What will you deliver? What do you need from the client? Mention tools, technologies, and experience..."
            required><?= htmlspecialchars($existing['description'] ?? $_POST['description'] ?? '') ?></textarea>
          <div class="form-hint">Minimum 50 characters. More detail = more orders.</div>
        </div>

        <div class="form-group">
          <label class="form-label">Tags <span style="color:var(--text-dim)">(comma separated)</span></label>
          <input type="text" name="tags" class="form-control"
            placeholder="react, typescript, web app, dashboard, e-commerce"
            value="<?= htmlspecialchars($existing['tags'] ?? $_POST['tags'] ?? '') ?>">
        </div>
      </div>

      <!-- Pricing -->
      <div class="card" style="padding:28px;margin-bottom:24px;">
        <h3 style="color:var(--neon-cyan);margin-bottom:20px;">💰 Pricing Packages</h3>

        <div class="grid-3" style="gap:20px;">
          <!-- Basic -->
          <div style="padding:20px;background:rgba(0,255,204,0.04);border:1px solid rgba(0,255,204,0.2);border-radius:var(--radius);">
            <div style="font-family:var(--font-mono);font-size:.8rem;color:var(--neon-cyan);margin-bottom:12px;letter-spacing:2px;">BASIC</div>
            <div class="form-group" style="margin-bottom:12px;">
              <label class="form-label" style="font-size:.7rem;">Price (¥) *</label>
              <input type="number" name="price_basic" class="form-control" min="1" step="1" required
                value="<?= $existing['price_basic'] ?? $_POST['price_basic'] ?? 5 ?>">
            </div>
          </div>
          <!-- Standard -->
          <div style="padding:20px;background:rgba(255,170,0,0.04);border:1px solid rgba(255,170,0,0.2);border-radius:var(--radius);">
            <div style="font-family:var(--font-mono);font-size:.8rem;color:var(--neon-gold);margin-bottom:12px;letter-spacing:2px;">STANDARD</div>
            <div class="form-group" style="margin-bottom:12px;">
              <label class="form-label" style="font-size:.7rem;">Price (¥) <span style="color:var(--text-dim)">optional</span></label>
              <input type="number" name="price_standard" class="form-control" min="1" step="1"
                value="<?= $existing['price_standard'] ?? $_POST['price_standard'] ?? '' ?>">
            </div>
          </div>
          <!-- Premium -->
          <div style="padding:20px;background:rgba(255,0,60,0.04);border:1px solid rgba(255,0,60,0.2);border-radius:var(--radius);">
            <div style="font-family:var(--font-mono);font-size:.8rem;color:var(--neon-red);margin-bottom:12px;letter-spacing:2px;">PREMIUM</div>
            <div class="form-group" style="margin-bottom:12px;">
              <label class="form-label" style="font-size:.7rem;">Price (¥) <span style="color:var(--text-dim)">optional</span></label>
              <input type="number" name="price_premium" class="form-control" min="1" step="1"
                value="<?= $existing['price_premium'] ?? $_POST['price_premium'] ?? '' ?>">
            </div>
          </div>
        </div>

        <div class="grid-2" style="gap:20px;margin-top:20px;">
          <div class="form-group" style="margin:0;">
            <label class="form-label">Delivery Time (days) *</label>
            <select name="delivery_days" class="form-control">
              <?php foreach([1,2,3,5,7,10,14,21,30] as $d): ?>
              <option value="<?= $d ?>" <?= (($existing['delivery_days']??$_POST['delivery_days']??3)==$d)?'selected':'' ?>><?= $d ?> day<?= $d!=1?'s':'' ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group" style="margin:0;">
            <label class="form-label">Revisions Included</label>
            <select name="revisions" class="form-control">
              <?php foreach([0,1,2,3,5,10] as $r): ?>
              <option value="<?= $r ?>" <?= (($existing['revisions']??$_POST['revisions']??1)==$r)?'selected':'' ?>><?= $r==0?'None':($r==10?'Unlimited':$r) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>

      <!-- Media -->
      <div class="card" style="padding:28px;margin-bottom:24px;">
        <h3 style="color:var(--neon-cyan);margin-bottom:20px;">🖼️ Cover Image</h3>
        <?php if($existing && $existing['cover_image']): ?>
        <div style="margin-bottom:16px;">
          <img src="../uploads/<?= htmlspecialchars($existing['cover_image']) ?>" style="max-height:160px;border-radius:var(--radius);border:1px solid var(--border-dim);">
          <div style="font-size:.78rem;color:var(--text-dim);margin-top:6px;">Current image. Upload new to replace.</div>
        </div>
        <?php endif; ?>
        <input type="file" name="cover_image" class="form-control" accept="image/*" onchange="previewImage(this,'img-preview')">
        <img id="img-preview" src="" style="max-height:160px;margin-top:12px;display:none;border-radius:var(--radius);" onload="this.style.display='block'">
        <div class="form-hint">Recommended: 1280×720px. Max 5MB. JPG/PNG/WEBP.</div>
      </div>

      <div style="display:flex;gap:16px;justify-content:flex-end;">
        <a href="<?= $edit_id ? 'gig.php?id='.$edit_id : 'my_gigs.php' ?>" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary btn-lg">
          <?= $edit_id ? '⚡ Save Changes' : '⚡ Publish Gig' ?>
        </button>
      </div>

    </form>
  </div>
</section>

<?php include '../includes/footer.php'; ?>
