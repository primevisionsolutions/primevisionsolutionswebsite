/**
 * Gère la phrase à choix de la section esquisse : avance auto sur file14 jusqu'au choix visiteur.
 */
export default function initProjectSketch(container) {
  const dataEl = container.querySelector('[data-sketch-data]');
  const listEl = container.querySelector('[data-sketch-list]');
  const projectSelect = container.querySelector('[data-sketch-select="project"]');
  const activitySelect = container.querySelector('[data-sketch-select="activity"]');
  const prioritySelect = container.querySelector('[data-sketch-select="priority"]');

  if (!dataEl || !listEl || !projectSelect || !activitySelect || !prioritySelect) {
    return;
  }

  let data = null;
  try {
    data = JSON.parse(dataEl.textContent || '{}');
  } catch {
    return;
  }

  const projects = Array.isArray(data.options_projet) ? data.options_projet : [];
  const activities = Array.isArray(data.options_activite) ? data.options_activite : [];
  const priorities = Array.isArray(data.options_priorite) ? data.options_priorite : [];

  if (projects.length === 0 || activities.length === 0 || priorities.length === 0) {
    return;
  }

  let picked = false;

  const renderLines = () => {
    const p = projects[Number(projectSelect.value)] || projects[0];
    const m = activities[Number(activitySelect.value)] || activities[0];
    const b = priorities[Number(prioritySelect.value)] || priorities[0];

    const lines = [p.ligne_1, p.ligne_2, p.ligne_3, m.ligne, b.ligne]
      .filter((line) => typeof line === 'string' && line.trim() !== '');

    listEl.textContent = '';
    lines.forEach((text, index) => {
      const li = document.createElement('li');
      li.className = `home-sketch-item--${index}`;
      li.textContent = text;
      listEl.appendChild(li);
    });
  };

  const onPick = () => {
    picked = true;
    container.classList.add('is-picked');
    listEl.setAttribute('aria-live', 'polite');
    renderLines();
  };

  [projectSelect, activitySelect, prioritySelect].forEach((select) => {
    select.addEventListener('change', onPick);
  });

  container.addEventListener('animationiteration', (event) => {
    if (!picked && event.animationName === 'file14') {
      const next = (Number(activitySelect.value) + 1) % activities.length;
      activitySelect.value = String(next);
      renderLines();
    }
  });
}
