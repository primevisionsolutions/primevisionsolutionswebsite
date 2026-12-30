/**
 * Barre d'outils quatre boutons pour les zones contentEditable (Titre p/h2/h3, Gras, Liste, Annuler).
 */
export function applyRichCommand(zone, cmd) {
  if (!zone) {
    return;
  }
  zone.focus();

  if (cmd === 'bold') {
    document.execCommand('bold', false, null);
    return;
  }
  if (cmd === 'list') {
    document.execCommand('insertUnorderedList', false, null);
    return;
  }
  if (cmd === 'undo') {
    document.execCommand('undo', false, null);
    return;
  }
  if (cmd === 'heading') {
    cycleHeading();
  }
}

function cycleHeading() {
  const selection = window.getSelection();
  if (!selection || !selection.rangeCount) {
    document.execCommand('formatBlock', false, '<h2>');
    return;
  }

  let node = selection.anchorNode;
  while (node && node.nodeType !== Node.ELEMENT_NODE) {
    node = node.parentNode;
  }

  const block = node ? node.closest('h2, h3, p, div') : null;
  const tag = block ? block.tagName.toLowerCase() : 'p';
  const next = tag === 'p' || tag === 'div' ? '<h2>' : (tag === 'h2' ? '<h3>' : '<p>');
  document.execCommand('formatBlock', false, next);
}

export function initRichToolbars() {
  const toolbars = document.querySelectorAll('[data-rich-toolbar]');
  toolbars.forEach((toolbar) => {
    toolbar.addEventListener('mousedown', (event) => {
      if (event.target.closest('button[data-rich-cmd]')) {
        event.preventDefault();
      }
    });
  });
}
