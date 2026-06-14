<?php
require_once 'includes/config.php';
$page_title = '404 — Page Not Found';
$base = '';
http_response_code(404);
include 'includes/header.php';
?>
<div style="min-height:calc(100vh - 200px);display:flex;align-items:center;justify-content:center;text-align:center;padding:60px 20px;">
  <div>
    <div style="font-family:var(--font-mono);font-size:8rem;color:rgba(0,255,204,0.1);line-height:1;margin-bottom:16px;">404</div>
    <div style="font-size:4rem;margin-bottom:16px;">龍?</div>
    <h1 style="color:var(--neon-red);margin-bottom:12px;">Page Not Found</h1>
    <p style="max-width:400px;margin:0 auto 32px;">The dragon couldn't find this page. It may have been moved or deleted.</p>
    <div style="display:flex;gap:12px;justify-content:center;">
      <a href="index.php" class="btn btn-primary">⚡ Return Home</a>
      <a href="pages/gigs.php" class="btn btn-outline">Browse Gigs</a>
    </div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
