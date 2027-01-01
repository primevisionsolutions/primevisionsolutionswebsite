/**
 * Formulaire de contact en trois étapes : contrôle de chaque étape et récapitulatif en direct.
 */
const SUMMARY_LENGTH = 170;
const MESSAGE_MIN = 10;
const FOCUS_DELAY = 60;
const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const PHONE_PATTERN = /^[0-9 +().-]{6,25}$/;
const SITE_PATTERN = /^https?:\/\/[^\s/]+\.[^\s/]{2,}(\/\S*)?$/i;

const write = (element, text) => {
  if (element && element.textContent !== text) {
    element.textContent = text;
  }
};

const isValidSite = (site) => {
  const address = /^https?:\/\//i.test(site) ? site : `https://${site}`;

  return site === '' || SITE_PATTERN.test(address);
};

// Champs contrôlés à chaque étape, dans l'ordre d'affichage.
const stepRules = [
  { service: (read) => read('service') !== '' },
  {
    message: (read) => read('message').length >= MESSAGE_MIN,
    site: (read) => isValidSite(read('site')),
  },
  {
    nom: (read) => read('nom') !== '',
    email: (read) => EMAIL_PATTERN.test(read('email')),
    tel: (read) => read('tel') === '' || PHONE_PATTERN.test(read('tel')),
    consentement: (read) => read('consentement') !== '',
  },
];

const shorten = (text) => (text.length > SUMMARY_LENGTH ? `${text.slice(0, SUMMARY_LENGTH)}…` : text);

export default function initContactSteps(container) {
  const form = container.querySelector('form');
  const panels = Array.from(container.querySelectorAll('[data-step-panel]'));
  const stepButtons = Array.from(container.querySelectorAll('[data-step-go]'));
  const status = container.querySelector('[data-contact-status]');
  const offer = form ? form.elements.namedItem('offre') : null;
  if (!form || panels.length !== stepRules.length || stepButtons.length !== stepRules.length) {
    return;
  }

  let current = Number(container.getAttribute('data-step')) || 0;
  let reached = current;
  let isSending = false;

  const read = (name) => String(new FormData(form).get(name) || '').trim();
  const initialService = read('service');
  const initialOffer = offer ? offer.value : '';

  const fieldsOf = (name) => Array.from(form.querySelectorAll(`[name="${name}"]`));

  const setError = (name, message) => {
    write(form.querySelector(`[data-error-for="${name}"]`), message);
    fieldsOf(name).forEach((field) => {
      if (message !== '') {
        field.setAttribute('aria-invalid', 'true');
      } else {
        field.removeAttribute('aria-invalid');
      }
    });
  };

  const clearErrors = () => {
    stepRules.forEach((rules) => Object.keys(rules).forEach((name) => setError(name, '')));
    write(status, '');
  };

  const invalidFields = (step) => Object.keys(stepRules[step]).filter((name) => !stepRules[step][name](read));

  const renderSteps = () => {
    panels.forEach((panel, index) => panel.classList.toggle('is-current', index === current));
    stepButtons.forEach((button, index) => {
      button.classList.toggle('is-active', index === current);
      button.classList.toggle('is-done', index !== current && (index < reached || index < current));
      button.setAttribute('aria-current', index === current ? 'step' : 'false');
      button.disabled = index > reached;
    });
  };

  const openStep = (step) => {
    current = step;
    reached = Math.max(reached, step);
    clearErrors();
    renderSteps();
    window.setTimeout(() => {
      const title = panels[step].querySelector('[data-step-title]');
      if (title) {
        title.focus({ preventScroll: true });
      }
      if (container.getBoundingClientRect().top < 0) {
        container.scrollIntoView({ block: 'start' });
      }
    }, FOCUS_DELAY);
  };

  const focusField = (name) => {
    window.setTimeout(() => {
      const field = fieldsOf(name)[0];
      if (field) {
        field.focus();
      }
    }, FOCUS_DELAY);
  };

  const showErrors = (names) => {
    stepRules.flatMap((rules) => Object.keys(rules)).forEach((name) => {
      setError(name, names.includes(name) ? container.getAttribute(`data-error-${name}`) || '' : '');
    });
    write(status, '');
    focusField(names[0]);
  };

  // On revient librement en arrière ; on n'avance que si l'étape affichée est valide.
  const goTo = (step) => {
    const errors = step > current ? invalidFields(current) : [];
    if (errors.length > 0) {
      showErrors(errors);
      return;
    }
    openStep(step);
  };

  const optionText = (name) => {
    const select = form.elements.namedItem(name);
    const option = select ? select.options[select.selectedIndex] : null;

    return option && !option.hasAttribute('data-unspecified') ? option.textContent.trim() : '';
  };

  const serviceText = () => {
    const radio = form.querySelector('[name="service"]:checked');
    if (!radio) {
      return '';
    }
    const name = radio.closest('label').querySelector('b');

    return radio.getAttribute('data-letter-text') || (name ? name.textContent.trim() : '');
  };

  const letterTexts = {
    service: serviceText,
    project: () => [optionText('type'), shorten(read('message')), read('site')]
      .filter(Boolean)
      .map((text) => text.replace(/[.\s]+$/, ''))
      .join('. '),
    budget: () => [optionText('budget'), optionText('delai')].filter(Boolean).join(', '),
    reply: () => ['nom', 'entreprise', 'email', 'tel'].map(read).filter(Boolean).join(', '),
  };

  const renderLetter = () => {
    Object.keys(letterTexts).forEach((key) => {
      const row = container.querySelector(`[data-letter="${key}"]`);
      const value = row ? row.querySelector('dd') : null;
      if (!value) {
        return;
      }
      const text = letterTexts[key]();
      write(value, text || value.getAttribute('data-empty') || '');
      row.classList.toggle('is-filled', text !== '');
    });
  };

  const onEdit = (event) => {
    const name = event.target.getAttribute('name');
    if (!name) {
      return;
    }
    // La formule choisie sur une autre page ne vaut que pour son service.
    if (name === 'service' && offer) {
      offer.value = read('service') === initialService ? initialOffer : '';
    }
    if (form.querySelector(`[data-error-for="${name}"]`)) {
      setError(name, '');
    }
    write(status, '');
    renderLetter();
  };

  form.addEventListener('input', onEdit);
  form.addEventListener('change', onEdit);

  stepButtons.forEach((button, index) => button.addEventListener('click', () => goTo(index)));
  form.querySelectorAll('[data-step-next]').forEach((button) => button.addEventListener('click', () => goTo(current + 1)));
  form.querySelectorAll('[data-step-back]').forEach((button) => button.addEventListener('click', () => goTo(current - 1)));

  form.addEventListener('submit', (event) => {
    // La touche Entrée, avant la dernière étape, vaut « Continuer ».
    if (current < stepRules.length - 1) {
      event.preventDefault();
      goTo(current + 1);
      return;
    }

    const faulty = stepRules.findIndex((rules, index) => invalidFields(index).length > 0);
    if (faulty === -1) {
      // Un double clic n'envoie pas la demande deux fois.
      if (isSending) {
        event.preventDefault();
      }
      isSending = true;
      return;
    }
    event.preventDefault();
    if (faulty !== current) {
      current = faulty;
      renderSteps();
    }
    showErrors(invalidFields(faulty));
  });

  window.addEventListener('pageshow', () => {
    isSending = false;
    renderLetter();
  });

  renderLetter();

  const firstError = form.querySelector('[data-error-for]:not(:empty)');
  if (firstError) {
    focusField(firstError.getAttribute('data-error-for'));
  } else if (status && status.textContent !== '') {
    window.setTimeout(() => status.focus(), FOCUS_DELAY);
  }
}
