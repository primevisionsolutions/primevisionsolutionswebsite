/**
 * Garde la bulle hors du chemin : au-dessus du bandeau des cookies, et masquée devant un bouton de formulaire.
 */
const overlaps = (a, b) => a.left < b.right && a.right > b.left && a.top < b.bottom && a.bottom > b.top;

export function keepClear(widget, root) {
  const closed = widget.querySelector('[data-bot-closed]');
  const launcher = widget.querySelector('[data-bot-launcher]');
  const banner = root.querySelector('.site-cookies');
  let frame = 0;

  const update = () => {
    frame = 0;
    const rect = banner && !banner.hidden ? banner.getBoundingClientRect() : null;
    const lift = rect && rect.right > window.innerWidth - 420 ? Math.max(0, window.innerHeight - rect.top - 14) : 0;
    widget.style.setProperty('--pvbot-lift', `${lift}px`);

    const size = launcher.offsetWidth;
    const style = window.getComputedStyle(launcher);
    const right = window.innerWidth - parseFloat(style.right);
    const bottom = window.innerHeight - parseFloat(style.bottom);
    const area = { left: right - size, right, top: bottom - size, bottom };
    const buttons = root.querySelectorAll('main form button, main form [type="submit"]');
    closed.classList.toggle('is-covering', Array.from(buttons).some((button) => overlaps(area, button.getBoundingClientRect())));
  };

  const schedule = () => {
    if (!frame) {
      frame = window.requestAnimationFrame(update);
    }
  };

  window.addEventListener('scroll', schedule, { capture: true, passive: true });
  window.addEventListener('resize', schedule);
  if (banner) {
    new MutationObserver(schedule).observe(banner, { attributes: true, attributeFilter: ['hidden'] });
  }
  schedule();

  return schedule;
}
