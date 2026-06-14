<?php // includes/footer.php ?>
<footer>
  <div class="container">
    <div class="grid-4" style="gap:40px;">
      <!-- Brand -->
      <div>
        <div class="footer-brand">龍 NEON DYNASTY</div>
        <div class="footer-chinese">龍鳳呈祥</div>
        <p style="font-size:.85rem;margin-top:12px;max-width:220px;">Where ancient wisdom meets digital mastery. Student talent powering the future.</p>
        <div style="display:flex;gap:12px;margin-top:16px;">
          <a href="#" class="btn btn-outline btn-sm" style="padding:6px 10px;">𝕏</a>
          <a href="#" class="btn btn-outline btn-sm" style="padding:6px 10px;">in</a>
          <a href="#" class="btn btn-outline btn-sm" style="padding:6px 10px;">⌬</a>
        </div>
      </div>
      <!-- Explore -->
      <div>
        <div class="section-eyebrow" style="margin-bottom:16px;">EXPLORE</div>
        <ul class="footer-links">
          <li><a href="<?= $base ?>pages/gigs.php">Browse Gigs</a></li>
          <li><a href="<?= $base ?>pages/freelancers.php">Top Talents</a></li>
          <li><a href="<?= $base ?>pages/categories.php">Categories</a></li>
          <li><a href="<?= $base ?>pages/post_gig.php">Post a Service</a></li>
        </ul>
      </div>
      <!-- Account -->
      <div>
        <div class="section-eyebrow" style="margin-bottom:16px;">ACCOUNT</div>
        <ul class="footer-links">
          <li><a href="<?= $base ?>pages/register.php">Join Dynasty</a></li>
          <li><a href="<?= $base ?>pages/login.php">Sign In</a></li>
          <li><a href="<?= $base ?>pages/dashboard.php">Dashboard</a></li>
          <li><a href="<?= $base ?>pages/settings.php">Settings</a></li>
        </ul>
      </div>
      <!-- Legal -->
      <div>
        <div class="section-eyebrow" style="margin-bottom:16px;">DYNASTY</div>
        <ul class="footer-links">
          <li><a href="#">About Us</a></li>
          <li><a href="#">How It Works</a></li>
          <li><a href="#">Privacy Policy</a></li>
          <li><a href="#">Terms of Service</a></li>
          <li><a href="#">Contact</a></li>
        </ul>
      </div>
    </div>

    <div class="footer-bottom">
      <p>© <?= date('Y') ?> NEON DYNASTY. All rights reserved. Built with ⚡ and 龍 power.</p>
      <div style="display:flex;gap:16px;align-items:center;">
        <span style="font-family:var(--font-mono);font-size:.72rem;color:var(--text-dim);">v1.0.0 • XAMPP EDITION</span>
        <div style="width:8px;height:8px;background:var(--neon-cyan);border-radius:50%;box-shadow:0 0 8px var(--neon-cyan);animation:pulse-glow 2s infinite;"></div>
      </div>
    </div>
  </div>
</footer>

<!-- Back to top -->
<button onclick="window.scrollTo({top:0,behavior:'smooth'})"
  style="position:fixed;bottom:24px;left:24px;
    background:var(--bg-card);border:1px solid var(--border-dim);
    color:var(--neon-cyan);width:40px;height:40px;border-radius:var(--radius);
    cursor:pointer;font-size:1rem;z-index:100;transition:var(--transition);"
  onmouseover="this.style.borderColor='var(--neon-cyan)'"
  onmouseout="this.style.borderColor='var(--border-dim)'"
  data-tip="Back to top">↑</button>

<script src="<?= $base ?>js/app.js"></script>
</body>
</html>
