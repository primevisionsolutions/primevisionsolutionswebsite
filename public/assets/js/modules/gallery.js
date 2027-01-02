/**
 * Galerie d'une réalisation : navigation bouclée, flèches du clavier et masquage accessible.
 */
export default function init(container) {
  const slides = Array.from(container.querySelectorAll('[data-gallery-slide]'));
  const total = slides.length;
  if (total < 2) {
    return;
  }

  const prevButton = container.querySelector('[data-gallery-prev]');
  const nextButton = container.querySelector('[data-gallery-next]');
  const captionEl = container.querySelector('[data-gallery-caption]');
  const counterEl = container.querySelector('[data-gallery-counter]');
  const separator = container.getAttribute('data-separator') || '';

  let captions = [];
  try {
    const parsed = JSON.parse(container.getAttribute('data-captions') || '[]');
    captions = Array.isArray(parsed) ? parsed : [];
  } catch {
    captions = [];
  }

  let current = 0;

  const render = () => {
    slides.forEach((slide, index) => {
      const isCurrent = index === current;
      slide.classList.toggle('is-current', isCurrent);
      slide.hidden = !isCurrent;
      if (isCurrent) {
        slide.removeAttribute('aria-hidden');
      } else {
        slide.setAttribute('aria-hidden', 'true');
      }
    });

    if (captionEl) {
      captionEl.textContent = typeof captions[current] === 'string' ? captions[current] : '';
    }
    if (counterEl) {
      counterEl.textContent = `${current + 1} ${separator} ${total}`;
    }
  };

  const go = (delta) => {
    current = (current + total + delta) % total;
    render();
  };

  if (prevButton) {
    prevButton.addEventListener('click', () => go(-1));
  }
  if (nextButton) {
    nextButton.addEventListener('click', () => go(1));
  }

  container.addEventListener('keydown', (event) => {
    if (event.key === 'ArrowLeft') {
      event.preventDefault();
      go(-1);
    } else if (event.key === 'ArrowRight') {
      event.preventDefault();
      go(1);
    }
  });

  render();
}
