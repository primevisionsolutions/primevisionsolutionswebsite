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

export function initSimpleRichEditors() {
  document.querySelectorAll('[data-simple-rich-editor]').forEach((root) => {
    if (root.dataset.sreBound === '1') {
      return;
    }
    const toolbar = root.querySelector('[data-rich-toolbar]');
    const zone = root.querySelector('[data-simple-rich-zone]');
    const input = root.querySelector('[data-simple-rich-input]');
    if (!zone || !input) {
      return;
    }
    root.dataset.sreBound = '1';

    input.disabled = false;
    zone.innerHTML = input.value;
    const sync = () => {
      input.value = zone.innerHTML;
    };

    if (toolbar) {
      toolbar.addEventListener('click', (event) => {
        const btn = event.target.closest('button[data-rich-cmd]');
        if (!btn) {
          return;
        }
        applyRichCommand(zone, btn.dataset.richCmd);
        sync();
      });
    }

    zone.addEventListener('input', sync);
    const form = root.closest('form');
    if (form) {
      form.addEventListener('submit', sync);
    }
  });
}
