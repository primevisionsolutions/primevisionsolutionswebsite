import { initSimpleRichEditors } from './rich-editor.js';

/**
 * Gestion des listes ordonnables (8 sous-types) et des images dans « Textes et prix ».
 */
function bindContentImage(picker) {
  if (picker.dataset.ciBound === '1') {
    return;
  }
  picker.dataset.ciBound = '1';
  const endpoint = picker.dataset.endpoint;
  const locale = picker.dataset.locale || 'fr';
  const fileInput = picker.querySelector('[data-ci-file-input]');
  const fileValue = picker.querySelector('[data-ci-file-value]');
  const isMediaInput = picker.querySelector('[data-ci-is-media]');
  const altInput = picker.querySelector('[data-ci-alt]');
  const uploadBtn = picker.querySelector('[data-ci-upload]');
  const previewWrap = picker.querySelector('[data-ci-preview-wrap]');
  const previewImg = picker.querySelector('[data-ci-preview]');
  const errorEl = picker.querySelector('[data-ci-error]');
  const csrfTemplate = picker.querySelector('[data-content-image-csrf]');
  if (!uploadBtn || !fileInput) {
    return;
  }

  const showError = (msg) => {
    if (!errorEl) {
      return;
    }
    errorEl.textContent = msg;
    errorEl.classList.toggle('is-hidden', !msg);
  };

  uploadBtn.addEventListener('click', async () => {
    showError('');
    const file = fileInput.files && fileInput.files[0];
    if (!file) {
      showError(picker.dataset.errorFile || '');
      return;
    }
    const alt = altInput ? altInput.value.trim() : '';
    if (!alt) {
      showError(picker.dataset.errorAlt || '');
      return;
    }
    const f = csrfTemplate?.content?.querySelector('input[name="_form"]');
    const t = csrfTemplate?.content?.querySelector('input[name="_token"]');
    const body = new FormData();
    body.append('file', file);
    body.append('alt', alt);
    body.append('locale', locale);
    body.append('_form', f ? f.value : '');
    body.append('_token', t ? t.value : '');

    uploadBtn.disabled = true;
    uploadBtn.textContent = uploadBtn.dataset.labelBusy || '';
    try {
      const response = await fetch(endpoint, { method: 'POST', body });
      const data = await response.json();
      if (!response.ok || !data.ok) {
        showError((data && data.error) || picker.dataset.errorFailed || '');
        return;
      }
      if (fileValue) {
        fileValue.value = String(data.url || '').replace(/^\/media\//, '');
      }
      if (isMediaInput) {
        isMediaInput.value = '1';
      }
      if (previewImg) {
        previewImg.src = data.url;
        previewImg.alt = data.alt || alt;
      }
      if (previewWrap) {
        previewWrap.classList.remove('is-hidden');
      }
      fileInput.value = '';
    } catch {
      showError(picker.dataset.errorFailed || '');
    } finally {
      uploadBtn.disabled = false;
      uploadBtn.textContent = uploadBtn.dataset.labelIdle || '';
    }
  });
}

function reindexRow(item, baseName, baseId, index) {
  item.querySelectorAll('[data-cl-field]').forEach((wrap) => {
    const sub = wrap.dataset.clField || '';
    const subId = `${baseId}-${index}-${sub}`;
    const subName = `${baseName}[${index}][${sub}]`;
    const labelEl = wrap.querySelector('[data-cl-label-for]');
    if (labelEl) {
      if (labelEl.tagName === 'LABEL') {
        labelEl.htmlFor = subId;
      } else {
        labelEl.id = `${subId}-label`;
      }
    }
    const checkLabel = wrap.querySelector('[data-cl-check-label]');
    if (checkLabel) {
      checkLabel.htmlFor = subId;
    }
    wrap.querySelectorAll('[data-cl-sub], [data-cl-prop]').forEach((input) => {
      const prop = input.dataset.clProp;
      input.name = prop ? `${subName}[${prop}]` : subName;
      if (input.type === 'hidden' && !prop) {
        return;
      }
      if (prop === 'label' || prop === 'url') {
        input.id = `${subId}-${prop}-in`;
      } else {
        input.id = prop ? `${subId}-${prop}` : subId;
      }
    });
    const richHidden = wrap.querySelector('[data-simple-rich-input]');
    if (richHidden) {
      richHidden.name = subName;
    }
    const richZone = wrap.querySelector('[data-simple-rich-zone]');
    if (richZone) {
      richZone.setAttribute('aria-labelledby', `${subId}-label`);
    }
  });
}

export function initContentLists() {
  document.querySelectorAll('[data-content-list]').forEach((root) => {
    const baseName = root.dataset.baseName || '';
    const baseId = root.dataset.baseId || 'cl';
    const container = root.querySelector('[data-cl-items]');
    const template = root.querySelector('[data-cl-template]');
    const addBtn = root.querySelector('[data-cl-add]');
    if (!container) {
      return;
    }

    const reindex = () => {
      container.querySelectorAll('[data-cl-item]').forEach((item, index) => {
        reindexRow(item, baseName, baseId, index);
      });
    };

    container.addEventListener('click', (event) => {
      const btn = event.target.closest('[data-cl-action]');
      if (!btn) {
        return;
      }
      const item = btn.closest('[data-cl-item]');
      if (!item || !container.contains(item)) {
        return;
      }
      const action = btn.dataset.clAction;
      if (action === 'up' && item.previousElementSibling) {
        container.insertBefore(item, item.previousElementSibling);
      } else if (action === 'down' && item.nextElementSibling) {
        container.insertBefore(item.nextElementSibling, item);
      } else if (action === 'remove') {
        item.remove();
      }
      reindex();
    });

    if (addBtn && template instanceof HTMLTemplateElement) {
      addBtn.addEventListener('click', () => {
        container.appendChild(template.content.cloneNode(true));
        reindex();
        const last = container.lastElementChild;
        if (last) {
          last.querySelectorAll('[data-content-image]').forEach(bindContentImage);
          initSimpleRichEditors();
          const firstField = last.querySelector('input:not([type="hidden"]), textarea, select, [contenteditable="true"]');
          if (firstField) {
            firstField.focus();
          }
        }
      });
    }

    reindex();
  });

  document.querySelectorAll('[data-content-image]').forEach(bindContentImage);
}
