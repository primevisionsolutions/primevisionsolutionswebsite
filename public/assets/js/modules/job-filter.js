/**
 * Filtre les offres d'emploi de la page Carrières par recherche, équipe et compétence.
 */
const HIDDEN_CLASS = 'blog-hidden';

const normalize = (text) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

const readSkills = (element) => {
  try {
    const parsed = JSON.parse(element.getAttribute('data-skills') || '[]');
    return Array.isArray(parsed) ? parsed : [];
  } catch {
    return [];
  }
};

const readOffer = (element) => ({
  element,
  department: element.getAttribute('data-department') || '',
  skills: readSkills(element),
  search: normalize(element.getAttribute('data-search') || ''),
});

const toggleHidden = (element, hidden) => {
  if (element) {
    element.classList.toggle(HIDDEN_CLASS, hidden);
  }
};

const write = (element, text) => {
  if (element && element.textContent !== text) {
    element.textContent = text;
  }
};

export default function initJobFilter(container) {
  const search = container.querySelector('[data-filter-search]');
  const department = container.querySelector('[data-filter-department]');
  const skill = container.querySelector('[data-filter-skill]');
  const count = container.querySelector('[data-filter-count]');
  const reset = container.querySelector('[data-filter-reset]');
  const empty = container.querySelector('[data-filter-empty]');
  const offers = Array.from(container.querySelectorAll('[data-job-offer]')).map(readOffer);
  if (!search || !department || !skill || !count || offers.length === 0) {
    return;
  }

  const labelOne = container.getAttribute('data-label-one') || '';
  const labelMany = container.getAttribute('data-label-many') || '';

  const render = () => {
    const query = normalize(search.value).split(/\s+/).filter(Boolean);
    const selectedDepartment = department.value;
    const selectedSkill = skill.value;
    const isFiltered = query.length > 0 || selectedDepartment !== '' || selectedSkill !== '';
    let visible = 0;

    offers.forEach((offer) => {
      const matches = (selectedDepartment === '' || offer.department === selectedDepartment)
        && (selectedSkill === '' || offer.skills.includes(selectedSkill))
        && query.every((word) => offer.search.includes(word));
      toggleHidden(offer.element, !matches);
      if (matches) {
        visible += 1;
      }
    });

    write(count, `${visible} ${visible > 1 ? labelMany : labelOne}`);
    toggleHidden(empty, visible > 0);
    toggleHidden(reset, !isFiltered);
  };

  search.addEventListener('input', render);
  search.addEventListener('change', render);
  department.addEventListener('change', render);
  skill.addEventListener('change', render);

  if (reset) {
    reset.addEventListener('click', () => {
      search.value = '';
      department.value = '';
      skill.value = '';
      render();
      search.focus();
    });
  }

  render();
}
