/**
 * Filtre et trie les formules de la page Tarifs : recherche, service, budget et ordre d'affichage.
 */
const LOW_BUDGET = 1500;
const HIGH_BUDGET = 4000;
const SCROLL_TOLERANCE = -60;

const normalize = (text) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

const budgetTests = {
  a: (plan) => !plan.monthly && plan.price <= LOW_BUDGET,
  b: (plan) => !plan.monthly && plan.price >= LOW_BUDGET && plan.price <= HIGH_BUDGET,
  c: (plan) => !plan.monthly && plan.price > HIGH_BUDGET,
  m: (plan) => plan.monthly,
  p: (plan) => plan.highlighted,
};

const readPlan = (element, index) => ({
  element,
  index,
  service: element.getAttribute('data-service') || '',
  price: Number(element.getAttribute('data-price')) || 0,
  monthly: element.getAttribute('data-monthly') === '1',
  highlighted: element.getAttribute('data-highlighted') === '1',
  search: normalize(element.getAttribute('data-search') || ''),
  label: element.querySelector('[data-plan-service]'),
});

const write = (element, text) => {
  if (element.textContent !== text) {
    element.textContent = text;
  }
};

const toggleHidden = (element, hidden) => {
  if (element) {
    element.classList.toggle('pricing-hidden', hidden);
  }
};

export default function initPlanFilter(container) {
  const search = container.querySelector('[data-filter-search]');
  const service = container.querySelector('[data-filter-service]');
  const budget = container.querySelector('[data-filter-budget]');
  const sort = container.querySelector('[data-filter-sort]');
  const count = container.querySelector('[data-filter-count]');
  const reset = container.querySelector('[data-filter-reset]');
  const empty = container.querySelector('[data-filter-empty]');
  const cards = Array.from(container.querySelectorAll('[data-service-card]'));
  const heads = Array.from(container.querySelectorAll('[data-service-head]'));
  const plans = Array.from(container.querySelectorAll('[data-plan]')).map(readPlan);
  if (!search || !service || !budget || !sort || !count || plans.length === 0) {
    return;
  }

  const labelOne = container.getAttribute('data-label-one') || '';
  const labelMany = container.getAttribute('data-label-many') || '';

  // Les forfaits mensuels viennent toujours après les projets.
  const rankPlans = (direction) => [...plans].sort((first, second) => (
    Number(first.monthly) - Number(second.monthly)
    || (direction === 'd' ? second.price - first.price : first.price - second.price)
    || first.index - second.index
  ));

  const applyOrder = (direction) => {
    if (direction === '') {
      plans.forEach((plan) => plan.element.style.removeProperty('--order'));
      return;
    }
    rankPlans(direction).forEach((plan, rank) => {
      plan.element.style.setProperty('--order', String(rank + 1));
    });
  };

  const render = () => {
    const words = normalize(search.value).split(/\s+/).filter(Boolean);
    const budgetTest = budgetTests[budget.value];
    const sorted = sort.value !== '';
    const visibleServices = new Set();
    let visible = 0;

    plans.forEach((plan) => {
      const matches = (service.value === '' || plan.service === service.value)
        && (!budgetTest || budgetTest(plan))
        && words.every((word) => plan.search.includes(word));
      if (matches) {
        visible += 1;
        visibleServices.add(plan.service);
      }
      toggleHidden(plan.element, !matches);
      toggleHidden(plan.label, !sorted);
    });
    applyOrder(sort.value);

    heads.forEach((head) => {
      toggleHidden(head, sorted || !visibleServices.has(head.getAttribute('data-service-head')));
    });
    cards.forEach((card) => {
      const isOn = service.value !== '' && card.getAttribute('data-service-card') === service.value;
      card.classList.toggle('is-active', isOn);
      card.setAttribute('aria-pressed', isOn ? 'true' : 'false');
    });

    write(count, `${visible} ${visible > 1 ? labelMany : labelOne}`);
    toggleHidden(reset, search.value === '' && service.value === '' && budget.value === '' && !sorted);
    toggleHidden(empty, visible > 0);
  };

  search.addEventListener('input', render);
  [service, budget, sort].forEach((select) => select.addEventListener('change', render));

  cards.forEach((card) => {
    card.addEventListener('click', () => {
      const code = card.getAttribute('data-service-card') || '';
      service.value = service.value === code ? '' : code;
      render();
      if (container.getBoundingClientRect().top < SCROLL_TOLERANCE) {
        container.scrollIntoView({ block: 'start' });
      }
    });
  });

  if (reset) {
    reset.addEventListener('click', () => {
      [search, service, budget, sort].forEach((field) => {
        field.value = '';
      });
      render();
    });
  }

  render();
}
