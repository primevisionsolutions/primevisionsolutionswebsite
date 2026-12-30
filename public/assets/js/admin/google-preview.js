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
    const summaryInput = document.querySelector('[data-google-input="summary"]');
    const slugInput = document.querySelector('[data-google-input="slug"]');
    const switchInput = document.querySelector('[data-switch-input="article-indexable"]');
    const switchButton = document.querySelector('[data-switch-button="article-indexable"]');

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
      const effectiveTitle = seoTitle || fallback;
      const summary = summaryInput ? summaryInput.value.trim() : '';
      const isVisible = switchInput ? switchInput.value === '1' : true;

      if (titleEl) {
        titleEl.textContent = effectiveTitle || box.dataset.fallbackTitle || '';
      }
      if (descEl) {
        descEl.textContent = summary || box.dataset.fallbackDesc || '';
      }
      if (urlEl && slugInput) {
        const cleanSlug = slugInput.value.trim().replace(/^\/?blog\//i, '').replace(/^\/+/, '');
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
      switchButton.addEventListener('keydown', (event) => {
        if (event.key === ' ' || event.key === 'Enter') {
          event.preventDefault();
          toggle();
        }
      });
    }

    [seoTitleInput, titleFallback, summaryInput, slugInput].forEach((el) => {
      if (el) {
        el.addEventListener('input', update);
      }
    });
  });
}
