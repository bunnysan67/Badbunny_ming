/* ============================================================
   NEON DYNASTY — Global JavaScript
   ============================================================ */

// ── Navbar mobile toggle ───────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {

  // Mobile nav
  const toggle = document.getElementById('nav-toggle');
  const navLinks = document.getElementById('nav-links');
  if (toggle && navLinks) {
    toggle.addEventListener('click', () => {
      navLinks.classList.toggle('open');
    });
    document.addEventListener('click', (e) => {
      if (!toggle.contains(e.target) && !navLinks.contains(e.target)) {
        navLinks.classList.remove('open');
      }
    });
  }

  // ── Dropdown menus ────────────────────────────────────────
  document.querySelectorAll('.dropdown-trigger').forEach(trigger => {
    trigger.addEventListener('click', function (e) {
      e.stopPropagation();
      const menu = this.nextElementSibling;
      document.querySelectorAll('.dropdown-menu.open').forEach(m => {
        if (m !== menu) m.classList.remove('open');
      });
      menu.classList.toggle('open');
    });
  });
  document.addEventListener('click', () => {
    document.querySelectorAll('.dropdown-menu.open').forEach(m => m.classList.remove('open'));
  });

  // ── Tabs ──────────────────────────────────────────────────
  document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', function () {
      const group = this.closest('.tabs-container') || document;
      const target = this.dataset.tab;
      group.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
      group.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
      this.classList.add('active');
      const panel = group.querySelector('#' + target);
      if (panel) panel.classList.add('active');
    });
  });

  // ── Flash alerts auto-dismiss ─────────────────────────────
  const flash = document.querySelector('.flash-alert');
  if (flash) {
    setTimeout(() => {
      flash.style.opacity = '0';
      flash.style.transition = 'opacity .4s';
      setTimeout(() => flash.remove(), 400);
    }, 4000);
  }

  // ── Modals ────────────────────────────────────────────────
  document.querySelectorAll('[data-modal-open]').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.modalOpen;
      const modal = document.getElementById(id);
      if (modal) modal.classList.add('open');
    });
  });
  document.querySelectorAll('[data-modal-close], .modal-overlay').forEach(el => {
    el.addEventListener('click', function (e) {
      if (e.target === this || this.hasAttribute('data-modal-close')) {
        const overlay = this.closest('.modal-overlay') || document.getElementById(this.dataset.modalClose);
        if (overlay) overlay.classList.remove('open');
      }
    });
  });

  // ── Star rating picker ────────────────────────────────────
  document.querySelectorAll('.star-rating-input').forEach(container => {
    const stars = container.querySelectorAll('.star');
    const input = container.querySelector('input[type=hidden]');
    stars.forEach((star, idx) => {
      star.addEventListener('mouseover', () => {
        stars.forEach((s, i) => s.classList.toggle('filled', i <= idx));
      });
      star.addEventListener('mouseout', () => {
        const val = parseInt(input ? input.value : 0);
        stars.forEach((s, i) => s.classList.toggle('filled', i < val));
      });
      star.addEventListener('click', () => {
        const val = idx + 1;
        if (input) input.value = val;
        stars.forEach((s, i) => s.classList.toggle('filled', i < val));
      });
    });
  });

  // ── Wishlist AJAX ─────────────────────────────────────────
  document.querySelectorAll('.wishlist-btn').forEach(btn => {
    btn.addEventListener('click', function (e) {
      e.preventDefault(); e.stopPropagation();
      const gigId = this.dataset.gig;
      fetch('ajax/wishlist.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'gig_id=' + gigId
      })
      .then(r => r.json())
      .then(data => {
        if (data.status === 'added') {
          this.classList.add('active');
          this.textContent = '❤️';
          showToast('Added to wishlist', 'success');
        } else if (data.status === 'removed') {
          this.classList.remove('active');
          this.textContent = '🤍';
          showToast('Removed from wishlist', 'info');
        } else if (data.status === 'login') {
          window.location = 'pages/login.php';
        }
      });
    });
  });

  // ── Package tabs on gig page ──────────────────────────────
  document.querySelectorAll('.pkg-tab').forEach(tab => {
    tab.addEventListener('click', function () {
      document.querySelectorAll('.pkg-tab').forEach(t => t.classList.remove('active'));
      document.querySelectorAll('.pkg-panel').forEach(p => p.style.display = 'none');
      this.classList.add('active');
      const pkg = document.getElementById('pkg-' + this.dataset.pkg);
      if (pkg) pkg.style.display = 'block';
    });
  });

  // ── Smooth scroll on anchor clicks ───────────────────────
  document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', function (e) {
      const id = this.getAttribute('href').slice(1);
      const el = document.getElementById(id);
      if (el) { e.preventDefault(); el.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
    });
  });

  // ── Number counter animation ──────────────────────────────
  function animateCount(el) {
    const target = parseInt(el.dataset.count);
    let current = 0;
    const step = Math.ceil(target / 60);
    const timer = setInterval(() => {
      current = Math.min(current + step, target);
      el.textContent = current.toLocaleString();
      if (current >= target) clearInterval(timer);
    }, 20);
  }
  const counterObserver = new IntersectionObserver(entries => {
    entries.forEach(e => { if (e.isIntersecting) { animateCount(e.target); counterObserver.unobserve(e.target); } });
  });
  document.querySelectorAll('[data-count]').forEach(el => counterObserver.observe(el));

  // ── Fade-in on scroll ─────────────────────────────────────
  const fadeObserver = new IntersectionObserver(entries => {
    entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); } });
  }, { threshold: 0.1 });
  document.querySelectorAll('.fade-in').forEach(el => fadeObserver.observe(el));

});

// ── Toast notifications ────────────────────────────────────
function showToast(msg, type = 'info') {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    container.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:9999;display:flex;flex-direction:column;gap:8px;';
    document.body.appendChild(container);
  }
  const colors = { success: '#00ffcc', error: '#ff003c', warning: '#ffaa00', info: '#4488ff' };
  const toast = document.createElement('div');
  toast.style.cssText = `
    padding:12px 20px;
    background:rgba(13,13,34,0.95);
    border:1px solid ${colors[type] || colors.info};
    border-left:3px solid ${colors[type] || colors.info};
    color:${colors[type] || colors.info};
    border-radius:3px;
    font-family:'Share Tech Mono',monospace;
    font-size:.82rem;
    backdrop-filter:blur(16px);
    transform:translateX(100px);opacity:0;
    transition:all .3s;
    max-width:300px;
    box-shadow:0 4px 20px rgba(0,0,0,0.5);
  `;
  toast.textContent = msg;
  container.appendChild(toast);
  requestAnimationFrame(() => {
    toast.style.transform = 'translateX(0)';
    toast.style.opacity = '1';
  });
  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transform = 'translateX(100px)';
    setTimeout(() => toast.remove(), 300);
  }, 3500);
}

// ── Confirm dialog ─────────────────────────────────────────
function ndConfirm(msg, callback) {
  const overlay = document.createElement('div');
  overlay.className = 'modal-overlay open';
  overlay.innerHTML = `
    <div class="modal-box" style="max-width:400px;">
      <div class="modal-head"><h3>⚡ Confirm Action</h3></div>
      <div class="modal-body"><p style="color:var(--text-secondary)">${msg}</p></div>
      <div class="modal-foot">
        <button class="btn btn-outline btn-sm" id="nd-cancel">Cancel</button>
        <button class="btn btn-danger btn-sm" id="nd-confirm">Confirm</button>
      </div>
    </div>`;
  document.body.appendChild(overlay);
  overlay.querySelector('#nd-cancel').addEventListener('click', () => overlay.remove());
  overlay.querySelector('#nd-confirm').addEventListener('click', () => { overlay.remove(); callback(); });
}

// ── Preview image before upload ────────────────────────────
function previewImage(input, imgId) {
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = e => {
      const img = document.getElementById(imgId);
      if (img) img.src = e.target.result;
    };
    reader.readAsDataURL(input.files[0]);
  }
}

// ── Fade-in CSS helper ─────────────────────────────────────
const style = document.createElement('style');
style.textContent = `.fade-in{opacity:0;transform:translateY(20px);transition:opacity .5s ease,transform .5s ease}.fade-in.visible{opacity:1;transform:translateY(0)}`;
document.head.appendChild(style);
