(() => {
  const toggle = document.querySelector('[data-nav-toggle]');
  const nav = document.querySelector('[data-nav]');
  if (toggle && nav) {
    toggle.addEventListener('click', () => {
      const open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // Auto-dismiss flashes
  document.querySelectorAll('.alert').forEach((el) => {
    setTimeout(() => {
      el.style.opacity = '0';
      el.style.transition = 'opacity .4s ease';
      setTimeout(() => el.remove(), 400);
    }, 4500);
  });

  // Confirm destructive actions
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (e) => {
      const msg = el.getAttribute('data-confirm') || 'Are you sure?';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  // Stagger movie cards
  document.querySelectorAll('.movie-card').forEach((card, i) => {
    card.style.animationDelay = `${Math.min(i * 0.05, 0.4)}s`;
  });

  // Button ripple
  document.querySelectorAll('.btn').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      const rect = btn.getBoundingClientRect();
      const ripple = document.createElement('span');
      const size = Math.max(rect.width, rect.height);
      ripple.className = 'btn-ripple';
      ripple.style.width = ripple.style.height = `${size}px`;
      ripple.style.left = `${e.clientX - rect.left - size / 2}px`;
      ripple.style.top = `${e.clientY - rect.top - size / 2}px`;
      btn.appendChild(ripple);
      setTimeout(() => ripple.remove(), 550);
    });
  });

  // Form submit loading state
  document.querySelectorAll('[data-loading-form]').forEach((form) => {
    form.addEventListener('submit', () => {
      const btn = form.querySelector('button[type="submit"]');
      if (btn) btn.classList.add('is-loading');
    });
  });

  // Live table filter
  document.querySelectorAll('[data-table-filter]').forEach((input) => {
    const wrap = input.closest('.table-wrap');
    const table = wrap && wrap.querySelector('[data-filter-table]');
    if (!table) return;

    input.addEventListener('input', () => {
      const q = input.value.trim().toLowerCase();
      table.querySelectorAll('tbody tr.data-row').forEach((row) => {
        const text = Array.from(row.querySelectorAll('[data-filter-text]'))
          .map((el) => el.textContent || '')
          .join(' ')
          .toLowerCase();
        row.classList.toggle('is-hidden', q !== '' && !text.includes(q));
      });
    });
  });

  // Count-up chips / stats
  const animateCount = (el) => {
    const target = Number(el.getAttribute('data-count'));
    if (!Number.isFinite(target)) return;
    const duration = 700;
    const start = performance.now();
    const tick = (now) => {
      const t = Math.min(1, (now - start) / duration);
      const eased = 1 - Math.pow(1 - t, 3);
      el.textContent = String(Math.round(target * eased));
      if (t < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  };
  document.querySelectorAll('[data-count]').forEach(animateCount);
})();
