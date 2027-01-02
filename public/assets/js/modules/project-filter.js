/**
 * Filtre et trie les cartes de la page Réalisations : service, recherche, technologie et ordre d'affichage.
 */
const DEFAULT_SORT = 'r';

const normalize = (text) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

const readTechnologies = (element) => {
  try {
    const list = JSON.parse(element.getAttribute('data-technologies') || '[]');
    return Array.isArray(list) ? list : [];
  } catch {
    return [];
  }
};

const readProject = (element) => ({
  element,
  name: element.getAttribute('data-name') || '',
  group: element.getAttribute('data-group') || '',
  search: normalize(element.getAttribute('data-search') || ''),
  technologies: readTechnologies(element),
});

const sortProjects = (projects, mode) => {
  const ranked = [...projects];
  if (mode === 'a') {
    ranked.reverse();
  }
  if (mode === 'z') {
    const lang = (document.documentElement.lang || 'fr').toLowerCase().startsWith('en') ? 'en' : 'fr';
    ranked.sort((first, second) => first.name.localeCompare(second.name, lang));
  }
  return ranked;
};

const write = (element, text) => {
  if (element.textContent !== text) {
    element.textContent = text;
  }
};

const toggleHidden = (element, hidden) => {
  if (element) {
    element.classList.toggle('projects-hidden', hidden);
  }
};

export default function initProjectFilter(container) {
  const search = container.querySelector('[data-filter-search]');
  const technology = container.querySelector('[data-filter-technology]');
  const sort = container.querySelector('[data-filter-sort]');
  const count = container.querySelector('[data-filter-count]');
  const reset = container.querySelector('[data-filter-reset]');
  const empty = container.querySelector('[data-filter-empty]');
  const buttons = Array.from(container.querySelectorAll('[data-filter-group]'));
  const projects = Array.from(container.querySelectorAll('[data-project]')).map(readProject);
  if (!search || !technology || !sort || !count || projects.length === 0) {
    return;
  }

  const labelOne = container.getAttribute('data-label-one') || '';
  const labelMany = container.getAttribute('data-label-many') || '';
  let group = '';

  const render = () => {
    const words = normalize(search.value).split(/\s+/).filter(Boolean);
    let visible = 0;

    projects.forEach((project) => {
      const matches = (group === '' || project.group === group)
        && (technology.value === '' || project.technologies.includes(technology.value))
        && words.every((word) => project.search.includes(word));
      visible += matches ? 1 : 0;
      toggleHidden(project.element, !matches);
    });

    sortProjects(projects, sort.value).forEach((project, rank) => {
      const position = String(rank + 1);
      project.element.style.setProperty('order', position);
      project.element.style.setProperty('z-index', position);
      project.element.style.setProperty('--o', position);
    });

    buttons.forEach((button) => {
      const isOn = button.getAttribute('data-filter-group') === group;
      button.classList.toggle('is-active', isOn);
      button.setAttribute('aria-pressed', isOn ? 'true' : 'false');
    });

    write(count, `${visible} ${visible > 1 ? labelMany : labelOne}`);
    toggleHidden(reset, group === '' && technology.value === '' && search.value === '');
    toggleHidden(empty, visible > 0);
  };

  search.addEventListener('input', render);
  [technology, sort].forEach((select) => select.addEventListener('change', render));
  buttons.forEach((button) => {
    button.addEventListener('click', () => {
      group = button.getAttribute('data-filter-group') || '';
      render();
    });
  });

  if (reset) {
    reset.addEventListener('click', () => {
      group = '';
      technology.value = '';
      search.value = '';
      sort.value = DEFAULT_SORT;
      render();
    });
  }

  render();
}
