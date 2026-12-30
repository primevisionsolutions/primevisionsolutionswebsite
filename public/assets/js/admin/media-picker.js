/**
 * Téléversement d'une image de couverture vers POST /admin/medias (sans médiathèque).
 */
export function initMediaPickers() {
  const pickers = document.querySelectorAll('[data-media-picker]');
  pickers.forEach((picker) => {
    const endpoint = picker.dataset.endpoint || '/admin/medias';
    const locale = picker.dataset.locale || 'fr';
    const fileInput = picker.querySelector('[data-media-file]');
    const uploadBtn = picker.querySelector('[data-media-upload]');
    const removeBtn = picker.querySelector('[data-media-remove]');
    const altInput = picker.querySelector('[data-media-alt]');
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
      if (!csrfTemplate || !csrfTemplate.content) {
        return { form: 'admin_media_upload', token: '' };
      }
      const f = csrfTemplate.content.querySelector('input[name="_form"]');
      const t = csrfTemplate.content.querySelector('input[name="_token"]');
      return {
        form: f ? f.value : 'admin_media_upload',
        token: t ? t.value : '',
      };
    };

    if (uploadBtn && fileInput) {
      uploadBtn.addEventListener('click', async () => {
        showError('');
        const file = fileInput.files && fileInput.files[0];
        if (!file) {
          showError('Choisissez une image valide avant d’envoyer.');
          return;
        }
        const alt = altInput ? altInput.value.trim() : '';
        if (!alt) {
          showError('Renseignez le texte alternatif avant d’envoyer l’image.');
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
        uploadBtn.textContent = uploadBtn.dataset.labelBusy || 'Envoi…';
        try {
          const response = await fetch(endpoint, { method: 'POST', body });
          const data = await response.json();
          if (!response.ok || !data.ok) {
            showError((data && data.error) || 'Impossible de traiter cette image.');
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
          showError('Impossible de traiter cette image.');
        } finally {
          uploadBtn.disabled = false;
          uploadBtn.textContent = uploadBtn.dataset.labelIdle || 'Envoyer l’image';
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
