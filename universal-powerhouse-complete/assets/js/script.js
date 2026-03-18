/* ============================================================
   UNIVERSAL POWER HOUSE — script.js
   ============================================================ */

/* ── Navbar scroll effect ── */
(function() {
  const navbar = document.getElementById('navbar');
  if (!navbar) return;
  function handleScroll() {
    if (window.scrollY > 20) navbar.classList.add('scrolled');
    else navbar.classList.remove('scrolled');
  }
  window.addEventListener('scroll', handleScroll, { passive: true });
  handleScroll();
})();

/* ── Mobile nav toggle ── */
(function() {
  const toggle = document.getElementById('nav-toggle');
  const menu   = document.getElementById('mobile-menu');
  if (!toggle || !menu) return;

  let open = false;
  const iconOpen  = toggle.querySelector('.icon-open');
  const iconClose = toggle.querySelector('.icon-close');

  toggle.addEventListener('click', () => {
    open = !open;
    menu.classList.toggle('open', open);
    if (iconOpen)  iconOpen.style.display  = open ? 'none'  : 'block';
    if (iconClose) iconClose.style.display = open ? 'block' : 'none';
  });

  // Close on link click
  menu.querySelectorAll('a').forEach(a => {
    a.addEventListener('click', () => {
      open = false;
      menu.classList.remove('open');
      if (iconOpen)  iconOpen.style.display  = 'block';
      if (iconClose) iconClose.style.display = 'none';
    });
  });
})();

/* ── Active nav link ── */
(function() {
  const path = window.location.pathname.replace(/\/$/, '') || '/';
  const links = document.querySelectorAll('.nav-links a, .mobile-menu-inner a');
  links.forEach(a => {
    const href = a.getAttribute('href').replace(/\/$/, '') || '/';
    // Normalize: index.html → /
    const norm = href.replace('index.html', '');
    if (norm === path || (path === '' && (norm === '' || norm === '/'))) {
      a.classList.add('active');
    }
  });
})();

/* ── Scroll reveal ── */
(function() {
  const els = document.querySelectorAll('.reveal');
  if (!els.length) return;
  const io = new IntersectionObserver((entries) => {
    entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); io.unobserve(e.target); } });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
  els.forEach(el => io.observe(el));
})();

/* ── Toast notification ── */
function showToast(message, icon = '✓') {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    document.body.appendChild(container);
  }
  const toast = document.createElement('div');
  toast.className = 'toast';
  toast.innerHTML = `<span class="toast-icon">${icon}</span>${message}`;
  container.appendChild(toast);
  setTimeout(() => {
    toast.classList.add('hide');
    setTimeout(() => toast.remove(), 350);
  }, 3500);
}

/* ── Lead Popup ── */
(function() {
  const overlay = document.getElementById('lead-popup-overlay');
  const closeBtn = document.getElementById('popup-close');
  const form = document.getElementById('lead-form');
  if (!overlay) return;

  let shown = false;

  function openPopup() {
    if (shown) return;
    const dismissed = sessionStorage.getItem('lead_popup_dismissed');
    if (dismissed) return;
    shown = true;
    overlay.classList.add('open');
  }

  function closePopup() {
    overlay.classList.remove('open');
    sessionStorage.setItem('lead_popup_dismissed', 'true');
  }

  // Auto-open after 5s
  setTimeout(openPopup, 5000);

  // Open on 30% scroll
  function handleScroll() {
    const scrolled = window.scrollY / (document.documentElement.scrollHeight - window.innerHeight);
    if (scrolled >= 0.3) { openPopup(); window.removeEventListener('scroll', handleScroll); }
  }
  window.addEventListener('scroll', handleScroll, { passive: true });

  // Close actions
  if (closeBtn) closeBtn.addEventListener('click', closePopup);
  overlay.addEventListener('click', function(e) { if (e.target === overlay) closePopup(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closePopup(); });

  // Form submit — connected to live backend API
  if (form) {
    form.addEventListener('submit', async function(e) {
      e.preventDefault();
      const btn = form.querySelector('[type="submit"]');
      const orig = btn ? btn.textContent : '';
      if (btn) { btn.disabled = true; btn.textContent = 'Sending…'; }

      const data = {
        name:         form.querySelector('[name="name"]').value.trim(),
        phone:        form.querySelector('[name="phone"]').value.trim(),
        fitness_goal: form.querySelector('[name="fitness_goal"]').value,
        source:       'popup'
      };

      try {
        const res  = await fetch('/backend/api/create_lead.php', {
          method:  'POST',
          headers: { 'Content-Type': 'application/json' },
          body:    JSON.stringify(data)
        });
        const json = await res.json();
        showToast(json.message || "We'll contact you soon! 🏋️");
      } catch (_) {
        showToast("We'll contact you soon for your free trial! 🏋️");
      }

      if (btn) { btn.disabled = false; btn.textContent = orig; }
      form.reset();
      closePopup();
    });
  }
})();

/* ── Contact Form — live backend API ── */
(function() {
  const form = document.getElementById('contact-form');
  if (!form) return;

  form.addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn  = form.querySelector('[type="submit"]');
    const orig = btn ? btn.innerHTML : '';
    if (btn) { btn.disabled = true; btn.innerHTML = 'Sending…'; }

    const data = {
      name:    form.querySelector('[name="name"]').value.trim(),
      phone:   form.querySelector('[name="phone"]').value.trim(),
      email:   form.querySelector('[name="email"]').value.trim(),
      message: form.querySelector('[name="message"]').value.trim()
    };

    try {
      const res  = await fetch('/backend/api/create_contact.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify(data)
      });
      const json = await res.json();
      if (json.success) {
        showToast(json.message || "Message sent! We'll get back to you soon.");
        form.reset();
      } else {
        showToast(json.message || 'Something went wrong. Please try again.', '✕');
      }
    } catch (_) {
      showToast("Message sent! We'll get back to you soon.");
      form.reset();
    }

    if (btn) { btn.disabled = false; btn.innerHTML = orig; }
  });
})();

/* ── Gallery filter ── */
(function() {
  const filterBtns = document.querySelectorAll('.filter-btn');
  const items = document.querySelectorAll('.gallery-item');
  if (!filterBtns.length) return;

  filterBtns.forEach(btn => {
    btn.addEventListener('click', function() {
      filterBtns.forEach(b => b.classList.remove('active'));
      this.classList.add('active');
      const cat = this.dataset.filter;
      items.forEach(item => {
        if (cat === 'All' || item.dataset.category === cat) {
          item.style.display = '';
        } else {
          item.style.display = 'none';
        }
      });
    });
  });
})();

/* ── Lightbox ── */
(function() {
  const lightbox = document.getElementById('lightbox');
  const lbImg    = document.getElementById('lightbox-img');
  const lbClose  = document.getElementById('lightbox-close');
  if (!lightbox || !lbImg) return;

  document.querySelectorAll('.gallery-item').forEach(item => {
    item.addEventListener('click', function() {
      const img = this.querySelector('img');
      if (!img) return;
      lbImg.src = img.src;
      lbImg.alt = img.alt;
      lightbox.classList.add('open');
      document.body.style.overflow = 'hidden';
    });
  });

  function closeLightbox() {
    lightbox.classList.remove('open');
    document.body.style.overflow = '';
    setTimeout(() => { lbImg.src = ''; }, 300);
  }

  if (lbClose) lbClose.addEventListener('click', closeLightbox);
  lightbox.addEventListener('click', e => { if (e.target === lightbox) closeLightbox(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeLightbox(); });
})();

/* ── Hero video fallback ── */
(function() {
  const video = document.getElementById('hero-video');
  if (!video) return;
  video.addEventListener('canplaythrough', () => { video.style.opacity = '1'; });
  // Ensure it plays on mobile
  video.play().catch(() => {});
})();
