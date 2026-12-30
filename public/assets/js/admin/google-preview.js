/**
 * Aperçu Google en direct et compteur de caractères pour le titre SEO.
 */
export function initGooglePreviews() {
  const boxes = document.querySelectorAll('[data-google-preview]');
  boxes.forEach((box) => {
    const prefix = box.dataset.prefix || '/blog/';
    const urlEl = box.querySelector('[data-google-url]');
    const titleEl = box.querySelector('[data-google-title]');
    const descEl = box.querySelector('[data-google-desc]');
    const countEl = box.querySelector('[data-google-count="title"]');

    const seoTitleInput = document.querySelector('[data-google-input="title"]');
    const titleFallback = document.querySelector('[data-google-fallback="title"]');
    const summaryInput = document.querySelector('[data-google-input="summary"]');
    const slugInput = document.querySelector('[data-google-input="slug"]');

    const update = () => {
      const seoTitle = seoTitleInput ? seoTitleInput.value.trim() : '';
      const fallback = titleFallback ? titleFallback.value.trim() : '';
      const displayTitle = seoTitle || fallback || '…';
      if (titleEl) {
        titleEl.textContent = displayTitle;
      }
      if (countEl) {
        countEl.textContent = `${seoTitle.length} caractères`;
      }
      if (descEl && summaryInput) {
        descEl.textContent = summaryInput.value.trim() || '…';
      }
      if (urlEl && slugInput) {
        const slug = slugInput.value.trim() || '…';
        urlEl.textContent = `primevisionsolutions.fr${prefix}${slug}`;
      }
    };

    [seoTitleInput, titleFallback, summaryInput, slugInput].forEach((el) => {
      if (el) {
        el.addEventListener('input', update);
      }
    });
  });
}
