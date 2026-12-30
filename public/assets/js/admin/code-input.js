export function initCodeInputs() {
  const containers = document.querySelectorAll('[data-code-input]');
  containers.forEach((container) => enhanceCodeInput(container));
}

function enhanceCodeInput(container) {
  const input = container.querySelector('input');
  const slots = Array.from(container.querySelectorAll('ol li'));
  if (!input || slots.length !== 6) {
    return;
  }

  container.classList.add('is-enhanced');

  const keepCursorAtEnd = () => {
    const end = input.value.length;
    input.setSelectionRange(end, end);
  };

  const render = (digits) => {
    const currentIndex = Math.min(digits.length, 5);
    slots.forEach((slot, index) => {
      const char = digits[index] || '';
      const bold = slot.querySelector('b');
      if (bold && bold.textContent !== char) {
        bold.textContent = char;
      }
      slot.classList.toggle('is-filled', char !== '');
      slot.classList.toggle('is-current', index === currentIndex);
    });
  };

  const sync = () => {
    const digits = input.value.replace(/\D/g, '').slice(0, 6);
    if (input.value !== digits) {
      input.value = digits;
    }
    container.classList.remove('is-invalid');
    input.setAttribute('aria-invalid', 'false');
    render(digits);
    keepCursorAtEnd();
  };

  input.addEventListener('input', sync);
  input.addEventListener('focus', keepCursorAtEnd);
  input.addEventListener('click', keepCursorAtEnd);
  input.addEventListener('keydown', (event) => {
    if (/^(Arrow|Home|End)/.test(event.key)) {
      event.preventDefault();
    }
  });

  if (container.classList.contains('is-invalid')) {
    input.value = '';
    render('');
    input.focus();
  } else {
    render(input.value.replace(/\D/g, '').slice(0, 6));
  }
}
