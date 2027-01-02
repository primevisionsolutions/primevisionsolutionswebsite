/**
 * Filtre, trie et pagine les articles de la page Blog, en reproduisant la grille alternée de la maquette 16.
 */
const INITIAL_LIMIT = 5;
const WIDE_CLASS = 'blog-card--wide';
const NARROW_CLASS = 'blog-card--narrow';
const HIDDEN_CLASS = 'blog-hidden';

const normalize = (text) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

const readWords = (container) => {
  try {
    const parsed = JSON.parse(container.getAttribute('data-words') || '[]');
    return Array.isArray(parsed) ? parsed : [];
  } catch {
    return [];
  }
};

const readArticle = (element) => ({
  element,
  isLatest: element.getAttribute('data-latest') === '1',
  topic: element.getAttribute('data-topic') || '',
  title: element.getAttribute('data-title') || '',
  search: normalize(element.getAttribute('data-search') || ''),
});

const computeSpans = (count) => {
  const spans = [];
  let remaining = count;
  let pair = 2;
  while (remaining > 0) {
    const take = remaining === 4 || remaining < 3 ? Math.min(2, remaining) : pair;
    for (let index = 0; index < take; index += 1) {
      spans.push(take === 3 ? NARROW_CLASS : WIDE_CLASS);
    }
    remaining -= take;
    pair = 5 - pair;
  }
  return spans;
};

const sortArticles = (articles, mode) => {
  const ranked = [...articles];
  if (mode === 'a') {
    ranked.reverse();
  }
  if (mode === 'z') {
    const lang = (document.documentElement.lang || 'fr').toLowerCase().startsWith('en') ? 'en' : 'fr';
    ranked.sort((first, second) => first.title.localeCompare(second.title, lang));
  }
  return ranked;
};

const write = (element, text) => {
  if (element && element.textContent !== text) {
    element.textContent = text;
  }
};

const toggleHidden = (element, hidden) => {
  if (element) {
    element.classList.toggle(HIDDEN_CLASS, hidden);
  }
};

const formatMoreLabel = (remaining, moreOne, moreMany, words) => {
  if (remaining === 1) {
    return moreOne;
  }
  const word = remaining >= 2 && remaining <= 9 ? (words[remaining - 2] || String(remaining)) : String(remaining);
  return moreMany.replace('{n}', word);
};

export default function initArticleFilter(container) {
  const search = container.querySelector('[data-filter-search]');
  const topic = container.querySelector('[data-filter-topic]');
  const sort = container.querySelector('[data-filter-sort]');
  const count = container.querySelector('[data-filter-count]');
  const reset = container.querySelector('[data-filter-reset]');
  const empty = container.querySelector('[data-filter-empty]');
  const more = container.querySelector('[data-filter-more]');
  const moreLabel = container.querySelector('[data-filter-more-label]');
  const latest = container.querySelector('[data-filter-latest]');
  const articles = Array.from(container.querySelectorAll('[data-article]')).map(readArticle);
  if (!search || !topic || !sort || !count || articles.length < 2) {
    return;
  }

  const labelOne = container.getAttribute('data-label-one') || '';
  const labelMany = container.getAttribute('data-label-many') || '';
  const moreOne = container.getAttribute('data-more-one') || '';
  const moreMany = container.getAttribute('data-more-many') || '';
  const words = readWords(container);
  let expanded = false;
  let lastShown = [];

  const render = () => {
    const query = normalize(search.value).split(/\s+/).filter(Boolean);
    const isFiltered = search.value.trim() !== '' || topic.value !== '' || sort.value !== '';
    const ranked = sortArticles(articles, sort.value);
    const matching = ranked.filter((item) => (isFiltered || !item.isLatest)
      && (topic.value === '' || item.topic === topic.value)
      && query.every((word) => item.search.includes(word)));
    const shown = isFiltered || expanded ? matching : matching.slice(0, INITIAL_LIMIT);
    const spans = computeSpans(shown.length);

    articles.forEach((item) => {
      const rank = shown.indexOf(item);
      item.element.classList.remove(WIDE_CLASS, NARROW_CLASS);
      if (rank < 0) {
        toggleHidden(item.element, true);
        item.element.style.setProperty('order', '99');
        return;
      }
      toggleHidden(item.element, false);
      item.element.classList.add(spans[rank]);
      item.element.style.setProperty('order', String(rank));
    });

    const total = isFiltered ? matching.length : matching.length + 1;
    const remaining = matching.length - shown.length;
    write(count, `${total} ${total > 1 ? labelMany : labelOne}`);
    toggleHidden(latest, isFiltered);
    toggleHidden(empty, matching.length > 0);
    toggleHidden(reset, !isFiltered);
    toggleHidden(more, isFiltered || expanded || remaining <= 0);
    if (remaining > 0 && !isFiltered && !expanded) {
      write(moreLabel, formatMoreLabel(remaining, moreOne, moreMany, words));
    }
    lastShown = shown;
  };

  search.addEventListener('input', render);
  search.addEventListener('change', render);
  [topic, sort].forEach((select) => select.addEventListener('change', render));

  if (more) {
    more.addEventListener('click', () => {
      const previousCount = lastShown.length;
      expanded = true;
      render();
      const firstNew = lastShown[previousCount]?.element.querySelector('a');
      if (firstNew) {
        firstNew.focus();
      }
    });
  }

  if (reset) {
    reset.addEventListener('click', () => {
      search.value = '';
      topic.value = '';
      sort.value = '';
      render();
      search.focus();
    });
  }

  render();
}
