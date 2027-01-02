/**
 * Point d'entrée JavaScript du site : moteur d'animation, composants communs et modules de page.
 */
import { createMotionEnvironment } from './motion/environment.js';
import { initReveal } from './motion/reveal.js';
import { createProgressController } from './motion/progress.js';
import { createStoryController } from './motion/story.js';
import { initVisibility } from './motion/visibility.js';
import { createPageProgress } from './motion/page-progress.js';
import { createHeaderController } from './components/header.js';
import { initMenu } from './components/menu.js';
import { initMotionToggle } from './components/motion-toggle.js';
import { initAccordions } from './components/accordion.js';
import { initForms } from './components/form.js';

document.documentElement.classList.add('js');

const root = document.querySelector('.site-root');
if (root) {
  const menu = initMenu(root);
  initMotionToggle(root);
  initAccordions(root);
  initForms(root);
  initReveal(root);
  initVisibility(root);

  const updateProgress = createProgressController(root);
  const updateStory = createStoryController(root);
  const updatePageProgress = createPageProgress(root);
  const updateHeader = createHeaderController(root, menu.isOpen);

  let rafId = 0;

  const step = () => {
    rafId = 0;
    const animated = root.classList.contains('anim');
    const height = window.innerHeight;
    const scrollY = -root.getBoundingClientRect().top;

    updatePageProgress(animated, height, scrollY);
    const keepGoing = updateProgress(animated, height, scrollY);
    updateStory(animated, height);
    updateHeader(animated, scrollY);

    if (keepGoing) {
      schedule();
    }
  };

  const schedule = () => {
    if (!rafId) {
      rafId = window.requestAnimationFrame(step);
    }
  };

  createMotionEnvironment(root, schedule);
  window.addEventListener('scroll', schedule, { capture: true, passive: true });
  schedule();

  const moduleNamePattern = /^[a-z0-9-]+$/;
  const loaded = new Map();

  root.querySelectorAll('[data-module]').forEach((element) => {
    const name = (element.getAttribute('data-module') || '').trim();
    if (!moduleNamePattern.test(name)) {
      return;
    }
    if (!loaded.has(name)) {
      loaded.set(name, import(`./modules/${name}.js`));
    }
    loaded.get(name).then((mod) => {
      if (typeof mod.default === 'function') {
        mod.default(element, root);
      } else if (typeof mod.init === 'function') {
        mod.init(element, root);
      }
    });
  });
}
