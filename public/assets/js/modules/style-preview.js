/*
 * Sites d'exemple du configurateur de style : applique les réponses aux miniatures et à l'aperçu complet.
 */

const AXES = ['mood', 'color', 'character', 'layout'];

/** Adresse lisible tirée du nom saisi : sans accents, en minuscules, avec des tirets. */
const slugify = (name) => name
  .normalize('NFD')
  .replace(/[\u0300-\u036f]/g, '')
  .toLowerCase()
  .replace(/[^a-z0-9]+/g, '-')
  .replace(/^-|-$/g, '');

const setText = (element, text) => {
  if (element.textContent !== text) element.textContent = text;
};

export default function createStylePreview(root, config) {
  const all = (selector) => Array.from(root.querySelectorAll(selector));
  const themes = all('[data-style-follow]').map((element) => ({
    element,
    axes: AXES.filter((axis) => element.getAttribute('data-style-follow').split(' ').includes(axis)),
  }));
  const texts = all('[data-style-text]');
  const brands = all('[data-style-brand]');
  const blocks = all('[data-style-block]');
  const devices = all('[data-style-set-device]');
  const photos = themes.flatMap(({ element }) => Array.from(element.querySelectorAll('[data-style-activity]')));
  const frame = root.querySelector('[data-style-frame]');
  const address = root.querySelector('[data-style-address]');

  const render = (state) => {
    const example = config.activities[state.activity];
    const typedName = state.name.trim();

    themes.forEach(({ element, axes }) => axes.forEach((axis) => element.setAttribute(`data-style-${axis}`, state[axis])));
    texts.forEach((element) => setText(element, example[element.getAttribute('data-style-text')] ?? ''));
    brands.forEach((element) => setText(element, typedName || example.entreprise));
    photos.forEach((photo) => { photo.hidden = photo.getAttribute('data-style-activity') !== state.activity; });
    blocks.forEach((block) => block.classList.toggle('is-on', state.contents.has(block.getAttribute('data-style-block'))));

    const slug = typedName ? slugify(typedName) || config.labels.addressDefault : example.adresse;
    setText(address, config.labels.address.replace('{nom}', slug));
    frame.setAttribute('data-style-device', state.device);
    devices.forEach((button) => button.setAttribute('aria-pressed', button.getAttribute('data-style-set-device') === state.device ? 'true' : 'false'));
  };

  return { render };
}
