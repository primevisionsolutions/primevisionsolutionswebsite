export function initWeeklyChart() {
  document.querySelectorAll('[data-bar-height]').forEach((bar) => {
    const height = bar.dataset.barHeight || '2%';
    bar.style.setProperty('--bar-height', height);
  });

  document.querySelectorAll('[data-bar-width]').forEach((bar) => {
    const width = bar.dataset.barWidth || '0%';
    bar.style.setProperty('--bar-width', width);
  });

  const chart = document.querySelector('[data-weekly-chart]');
  const numberEl = document.querySelector('[data-weekly-count]');
  const captionEl = document.querySelector('[data-weekly-caption]');
  if (!chart || !numberEl || !captionEl) {
    return;
  }

  const defaultCount = numberEl.textContent || '0';
  const defaultCaption = captionEl.textContent || '';
  const buttons = Array.from(chart.querySelectorAll('button'));

  const reset = () => {
    buttons.forEach((btn) => btn.classList.remove('is-active'));
    numberEl.textContent = defaultCount;
    captionEl.textContent = defaultCaption;
  };

  buttons.forEach((btn) => {
    const activate = () => {
      buttons.forEach((b) => b.classList.remove('is-active'));
      btn.classList.add('is-active');
      numberEl.textContent = btn.dataset.count || '0';
      captionEl.textContent = btn.dataset.caption || '';
    };
    btn.addEventListener('mouseenter', activate);
    btn.addEventListener('focus', activate);
    btn.addEventListener('click', activate);
    btn.addEventListener('mouseleave', reset);
    btn.addEventListener('blur', reset);
  });
}
