/**
 * Téléversement d'une image de couverture vers POST /admin/medias (sans médiathèque).
 */
export function initMediaPickers() {
  document.querySelectorAll('[data-media-picker]').forEach((picker) => {
    const endpoint = picker.dataset.endpoint;
    const locale = picker.dataset.locale;
    const errFile = picker.dataset.errorFile || '';
    const errAlt = picker.dataset.errorAlt || '';
    const errFailed = picker.dataset.errorFailed || '';
    const fileInput = picker.querySelector('[data-media-file]');
    const uploadBtn = picker.querySelector('[data-media-upload]');
    const removeBtn = picker.querySelector('[data-media-remove]');
    const altInput = picker.querySelector('[data-media-alt]');
    const altSourceSelector = picker.dataset.altSource || '';
    const altSource = altSourceSelector ? document.querySelector(altSourceSelector) : null;
    const idInput = picker.querySelector('[data-media-id]');
    const previewWrap = picker.querySelector('[data-media-preview-wrap]');
    const previewImg = picker.querySelector('[data-media-preview]');
    const errorEl = picker.querySelector('[data-media-error]');
    const csrfTemplate = picker.querySelector('[data-media-csrf]');

    const showError = (msg) => {
      if (!errorEl) {
        return;
      }
      errorEl.textContent = msg;
      errorEl.classList.toggle('is-hidden', !msg);
    };

    const readCsrf = () => {
      const f = csrfTemplate?.content?.querySelector('input[name="_form"]');
      const t = csrfTemplate?.content?.querySelector('input[name="_token"]');
      return { form: f ? f.value : '', token: t ? t.value : '' };
    };

    if (uploadBtn && fileInput) {
      uploadBtn.addEventListener('click', async () => {
        showError('');
        const file = fileInput.files && fileInput.files[0];
        if (!file) {
          showError(errFile);
          return;
        }
        const activeAltInput = altSource || altInput;
        const alt = activeAltInput ? activeAltInput.value.trim() : '';
        if (!alt) {
          showError(errAlt);
          return;
        }

        const csrf = readCsrf();
        const body = new FormData();
        body.append('file', file);
        body.append('alt', alt);
        body.append('locale', locale);
        body.append('_form', csrf.form);
        body.append('_token', csrf.token);

        uploadBtn.disabled = true;
        uploadBtn.textContent = uploadBtn.dataset.labelBusy || '';
        try {
          const response = await fetch(endpoint, { method: 'POST', body });
          const data = await response.json();
          if (!response.ok || !data.ok) {
            showError((data && data.error) || errFailed);
            return;
          }
          if (idInput) {
            idInput.value = String(data.id);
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
          showError(errFailed);
        } finally {
          uploadBtn.disabled = false;
          uploadBtn.textContent = uploadBtn.dataset.labelIdle || '';
        }
      });
    }

    if (removeBtn) {
      removeBtn.addEventListener('click', () => {
        if (idInput) {
          idInput.value = '';
        }
        if (previewImg) {
          previewImg.removeAttribute('src');
        }
        if (previewWrap) {
          previewWrap.classList.add('is-hidden');
        }
        showError('');
      });
    }
  });
}

/**
 * Téléversement multiple pour une galerie ordonnée (aucune chaîne en dur, tout via data-*).
 */
export function initGalleryPickers() {
  document.querySelectorAll('[data-gallery-picker]').forEach((picker) => {
    const endpoint = picker.dataset.endpoint;
    const locale = picker.dataset.locale || 'fr';
    const maxItems = Number(picker.dataset.maxItems || '12');
    const list = picker.querySelector('[data-gallery-list]');
    const fileInput = picker.querySelector('[data-gallery-file]');
    const altInput = picker.querySelector('[data-gallery-new-alt]');
    const uploadBtn = picker.querySelector('[data-gallery-upload]');
    const errorEl = picker.querySelector('[data-gallery-error]');
    const csrfTemplate = picker.querySelector('[data-gallery-csrf]');
    if (!uploadBtn || !fileInput || !list) {
      return;
    }

    const showError = (msg) => {
      if (!errorEl) {
        return;
      }
      errorEl.textContent = msg;
      errorEl.classList.toggle('is-hidden', !msg);
    };

    const readCsrf = () => {
      const f = csrfTemplate?.content?.querySelector('input[name="_form"]');
      const t = csrfTemplate?.content?.querySelector('input[name="_token"]');
      return { form: f ? f.value : '', token: t ? t.value : '' };
    };

    const buildCard = (data, alt) => {
      const card = document.createElement('div');
      card.className = 'admin-block-card';
      card.setAttribute('data-sortable-item', '');
      card.setAttribute('data-gallery-item', '');

      const hidden = document.createElement('input');
      hidden.type = 'hidden';
      hidden.name = 'gallery_media_ids[]';
      hidden.value = String(data.id);
      card.appendChild(hidden);

      const preview = document.createElement('div');
      preview.className = 'admin-media-preview';
      const img = document.createElement('img');
      img.src = data.url;
      img.alt = alt;
      preview.appendChild(img);
      card.appendChild(preview);

      const field = document.createElement('div');
      field.className = 'admin-field';
      const altId = `gallery-alt-${data.id}`;
      const label = document.createElement('label');
      label.className = 'admin-label';
      label.htmlFor = altId;
      label.textContent = picker.dataset.labelAlt || '';
      const input = document.createElement('input');
      input.id = altId;
      input.type = 'text';
      input.className = 'admin-input';
      input.name = `gallery_alts[${data.id}]`;
      input.value = alt;
      input.maxLength = 255;
      field.appendChild(label);
      field.appendChild(input);
      card.appendChild(field);

      const actions = document.createElement('div');
      actions.className = 'admin-block-actions';
      [['up', 'admin-link', picker.dataset.labelUp], ['down', 'admin-link', picker.dataset.labelDown], ['remove', 'admin-link admin-link--danger', picker.dataset.labelRemove]].forEach(([act, cls, text]) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = cls;
        btn.dataset.sortAction = act;
        btn.textContent = text || '';
        actions.appendChild(btn);
      });
      card.appendChild(actions);

      return card;
    };

    uploadBtn.addEventListener('click', async () => {
      showError('');
      if (list.querySelectorAll('[data-gallery-item]').length >= maxItems) {
        showError(picker.dataset.errorMax || '');
        return;
      }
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

      const csrf = readCsrf();
      const body = new FormData();
      body.append('file', file);
      body.append('alt', alt);
      body.append('locale', locale);
      body.append('_form', csrf.form);
      body.append('_token', csrf.token);

      uploadBtn.disabled = true;
      uploadBtn.textContent = uploadBtn.dataset.labelBusy || '';
      try {
        const response = await fetch(endpoint, { method: 'POST', body });
        const data = await response.json();
        if (!response.ok || !data.ok) {
          showError((data && data.error) || picker.dataset.errorFailed || '');
          return;
        }
        list.appendChild(buildCard(data, data.alt || alt));
        fileInput.value = '';
        if (altInput) {
          altInput.value = '';
        }
      } catch {
        showError(picker.dataset.errorFailed || '');
      } finally {
        uploadBtn.disabled = false;
        uploadBtn.textContent = uploadBtn.dataset.labelIdle || '';
      }
    });
  });
}
