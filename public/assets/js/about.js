(() => {
  'use strict';

  const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduceMotion) return;

  // 1. Halo lumineux interactif sur les cartes Bento ([data-glow])
  if (matchMedia('(pointer: fine)').matches) {
    const cards = document.querySelectorAll('[data-glow]');
    cards.forEach((card) => {
      let raf = 0;
      let lx = 0;
      let ly = 0;
      card.addEventListener('pointermove', (e) => {
        const rect = card.getBoundingClientRect();
        lx = e.clientX - rect.left;
        ly = e.clientY - rect.top;
        if (raf) return;
        raf = requestAnimationFrame(() => {
          raf = 0;
          card.style.setProperty('--mx', lx.toFixed(1) + 'px');
          card.style.setProperty('--my', ly.toFixed(1) + 'px');
        });
      }, { passive: true });
    });
  }

  // 2. Compteurs fluides dans le héros ([data-count])
  const counters = document.querySelectorAll('[data-count]');
  if (!counters.length || !('IntersectionObserver' in window)) return;

  const animateCount = (el) => {
    const target = parseInt(el.getAttribute('data-count') || '0', 10);
    const suffix = el.getAttribute('data-suffix') || '';
    if (!Number.isFinite(target) || target <= 1) {
      el.textContent = target + suffix;
      return;
    }
    const duration = 1050;
    const t0 = performance.now();
    const tick = (now) => {
      const p = Math.min(1, (now - t0) / duration);
      const eased = 1 - Math.pow(1 - p, 3);
      const val = Math.round(target * eased);
      el.textContent = val + suffix;
      if (p < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  };

  const io = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      io.unobserve(entry.target);
      animateCount(entry.target);
    });
  }, { threshold: 0.45 });

  counters.forEach((c) => io.observe(c));
})();
