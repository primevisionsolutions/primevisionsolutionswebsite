/**
 * Aperçu Google en direct, interrupteur « Visible dans Google » et conseil de longueur.
 */
export function initGooglePreviews() {
  document.querySelectorAll('[data-google-preview]').forEach((box) => {
    const prefix = box.dataset.prefix || '';
    const urlEl = box.querySelector('[data-google-url]');
    const titleEl = box.querySelector('[data-google-title]');
    const descEl = box.querySelector('[data-google-desc]');
    const adviceEl = box.querySelector('[data-google-advice]');

    const seoTitleInput = document.querySelector('[data-google-input="title"]');
    const titleFallback = document.querySelector('[data-google-fallback="title"]');
    const titleFallbackSecondary = document.querySelector('[data-google-fallback-secondary="title"]');
    const summaryInput = document.querySelector('[data-google-input="summary"]');
    const slugInput = document.querySelector('[data-google-input="slug"]');
    const switchInput = document.querySelector('[data-switch-input="publish-indexable"]');
    const switchButton = document.querySelector('[data-switch-button="publish-indexable"]');
    if (switchInput) {
      switchInput.disabled = false;
    }
    const escapedPrefix = prefix.replace(/^\/+/, '').replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const prefixRegex = escapedPrefix ? new RegExp(`^\\/?${escapedPrefix}`, 'i') : null;

    const computeAdvice = (titleLen, summaryLen, isVisible) => {
      if (!isVisible) {
        return box.dataset.adviceHidden || '';
      }
      if (titleLen > 60) {
        return (box.dataset.adviceTitleLong || '').replace('{count}', String(titleLen));
      }
      if (summaryLen > 155) {
        return (box.dataset.adviceSummaryLong || '').replace('{count}', String(summaryLen));
      }
      if (summaryLen < 50) {
        return box.dataset.adviceSummaryShort || '';
      }
      return box.dataset.adviceOk || '';
    };

    const update = () => {
      const seoTitle = seoTitleInput ? seoTitleInput.value.trim() : '';
      const fallback = titleFallback ? titleFallback.value.trim() : '';
      const fallbackSecondary = titleFallbackSecondary ? titleFallbackSecondary.value.trim() : '';
      const effectiveTitle = seoTitle || fallback || fallbackSecondary;
      const summary = summaryInput ? summaryInput.value.trim() : '';
      const isVisible = switchInput ? switchInput.value === '1' : true;

      if (titleEl) {
        titleEl.textContent = effectiveTitle || box.dataset.fallbackTitle || '';
      }
      if (descEl) {
        descEl.textContent = summary || box.dataset.fallbackDesc || '';
      }
      if (urlEl && slugInput) {
        const rawSlug = slugInput.value.trim();
        const withoutPrefix = prefixRegex ? rawSlug.replace(prefixRegex, '') : rawSlug;
        const cleanSlug = withoutPrefix.replace(/^\/+/, '');
        urlEl.textContent = `primevisionsolutions.fr${prefix}${cleanSlug || '…'}`;
      }
      if (adviceEl) {
        adviceEl.textContent = computeAdvice(effectiveTitle.length, summary.length, isVisible);
      }
    };

    if (switchButton && switchInput) {
      const toggle = () => {
        const next = switchInput.value !== '1';
        switchInput.value = next ? '1' : '0';
        switchButton.setAttribute('aria-checked', next ? 'true' : 'false');
        switchButton.classList.toggle('is-on', next);
        update();
      };
      switchButton.addEventListener('click', toggle);
    }

    [seoTitleInput, titleFallback, titleFallbackSecondary, summaryInput, slugInput].forEach((el) => {
      if (el) {
        el.addEventListener('input', update);
      }
    });
  });
}

/**
 * Interrupteurs booléens simples (Coordonnées, Liens entre pages).
 */
export function initSwitches() {
  document.querySelectorAll('form[data-focus-switch]').forEach((form) => {
    const targetId = form.dataset.focusSwitch || '';
    if (!targetId) {
      return;
    }
    const btn = form.querySelector(`button[role="switch"][data-switch-target="${targetId}"]`);
    if (btn) {
      btn.focus();
    }
  });

  document.querySelectorAll('button[role="switch"][data-switch-target]').forEach((button) => {
    const targetId = button.dataset.switchTarget || '';
    const input = targetId ? document.getElementById(targetId) : null;
    if (!input) {
      return;
    }

    button.addEventListener('click', () => {
      const next = input.value !== '1';
      input.value = next ? '1' : '0';
      button.setAttribute('aria-checked', next ? 'true' : 'false');
      button.classList.toggle('is-on', next);
      if (button.hasAttribute('data-switch-autosubmit') && button.form) {
        const focusInput = button.form.querySelector('[data-focus-switch-input]');
        if (focusInput) {
          focusInput.value = targetId;
        }
        if (typeof button.form.requestSubmit === 'function') {
          button.form.requestSubmit();
        } else {
          button.form.submit();
        }
      }
    });
  });
}
