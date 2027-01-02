/**
 * Suit l'étape active d'un récit [data-pas] au-delà de 900 px et met à jour .is-dimmed.
 */
export function createStoryController(root) {
  let activeIndex = -1;

  return (animated, height) => {
    if (!animated || window.innerWidth <= 900) {
      return;
    }

    const steps = root.querySelectorAll('[data-pas]');
    if (steps.length === 0) {
      return;
    }

    let nextIndex = 0;
    steps.forEach((step, index) => {
      if (step.getBoundingClientRect().top < height * 0.5) {
        nextIndex = index;
      }
    });

    if (nextIndex === activeIndex) {
      return;
    }

    activeIndex = nextIndex;
    steps.forEach((step, index) => {
      step.classList.toggle('is-dimmed', index !== activeIndex);
    });

    root.querySelectorAll('[data-story-stage]').forEach((stage) => {
      stage.querySelectorAll('[data-story-img]').forEach((img, index) => {
        img.classList.toggle('is-active', index <= activeIndex);
      });
      stage.querySelectorAll('[data-story-badge]').forEach((badge, index) => {
        badge.hidden = index !== activeIndex;
      });
    });

    root.dispatchEvent(new CustomEvent('site:story-step', { detail: { index: activeIndex } }));
  };
}
