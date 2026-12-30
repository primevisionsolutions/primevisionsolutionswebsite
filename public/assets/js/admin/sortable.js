/**
 * Gestionnaire générique Monter / Descendre / Retirer / Ajouter pour les listes répétées.
 */
export function initSortables() {
  const containers = document.querySelectorAll('[data-sortable-list]');
  containers.forEach((list) => {
    list.addEventListener('click', (event) => {
      const btn = event.target.closest('[data-sort-action]');
      if (!btn) {
        return;
      }
      const item = btn.closest('[data-sortable-item]');
      if (!item || !list.contains(item)) {
        return;
      }
      const action = btn.dataset.sortAction;
      if (action === 'up' && item.previousElementSibling) {
        list.insertBefore(item, item.previousElementSibling);
      } else if (action === 'down' && item.nextElementSibling) {
        list.insertBefore(item.nextElementSibling, item);
      } else if (action === 'remove') {
        item.remove();
      }
    });
  });

  document.querySelectorAll('[data-sortable-add]').forEach((button) => {
    button.addEventListener('click', () => {
      const targetId = button.dataset.sortableTarget;
      const templateId = button.dataset.sortableTemplate;
      const list = targetId ? document.getElementById(targetId) : null;
      const template = templateId ? document.getElementById(templateId) : null;
      if (!list || !(template instanceof HTMLTemplateElement)) {
        return;
      }
      const fragment = template.content.cloneNode(true);
      list.appendChild(fragment);
      const lastItem = list.lastElementChild;
      const firstField = lastItem ? lastItem.querySelector('input, textarea, select') : null;
      if (firstField) {
        firstField.focus();
      }
    });
  });
}
