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
}
