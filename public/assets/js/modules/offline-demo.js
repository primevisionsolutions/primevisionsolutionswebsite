/**
 * Démonstration interactive du mode hors réseau (logique exacte de comportement.js, maquette 07).
 */
export default function initOfflineDemo(container) {
  const switchBtn = container.querySelector('[data-offline-switch]');
  const switchLabel = container.querySelector('[data-offline-switch-label]');
  const screenEl = container.querySelector('[data-offline-screen]');
  const badgeEl = container.querySelector('[data-offline-badge]');
  const resetBtn = container.querySelector('[data-offline-reset]');
  const officeTitleEl = container.querySelector('[data-offline-office-title]');
  const taskBtns = Array.from(container.querySelectorAll('[data-offline-task]'));

  if (!switchBtn || !screenEl || !badgeEl || !officeTitleEl || taskBtns.length !== 3) {
    return;
  }

  const d = container.dataset;
  const labels = {
    btnOff: d.btnOff ?? '',
    btnOn: d.btnOn ?? '',
    badgeOn: d.badgeOn ?? '',
    badgeWait: d.badgeWait ?? '',
    badgeOff: d.badgeOff ?? '',
    taskTodo: [d['taskTodo-0'] ?? '', d['taskTodo-1'] ?? '', d['taskTodo-2'] ?? ''],
    taskSaved: d.taskSaved ?? '',
    taskSent: d.taskSent ?? '',
    officeNone: d.officeNone ?? '',
    officeOne: d.officeOne ?? '',
    officeMany: d.officeMany ?? '',
    officeAll: d.officeAll ?? '',
    stateTodo: d.stateTodo ?? '',
    stateWait: d.stateWait ?? '',
    stateDone: d.stateDone ?? '',
  };

  let online = 0;
  let tasks = [1, 0, 0];

  const stateClasses = ['', 'is-wait', 'is-done'];
  const officeStates = [labels.stateTodo, labels.stateWait, labels.stateDone];

  const applyStateClass = (el, state) => {
    el.classList.remove('is-wait', 'is-done');
    const cls = stateClasses[state];
    if (cls) {
      el.classList.add(cls);
    }
  };

  const render = () => {
    const sent = tasks.filter((x) => x === 2).length;
    const waiting = tasks.filter((x) => x === 1).length;

    switchBtn.classList.toggle('is-on', online === 1);
    switchBtn.classList.toggle('is-off', online === 0);
    switchBtn.setAttribute('aria-checked', online ? 'true' : 'false');
    if (switchLabel) {
      switchLabel.textContent = online ? labels.btnOn : labels.btnOff;
    }

    screenEl.classList.toggle('is-on', online === 1);
    screenEl.classList.toggle('is-off', online === 0);
    badgeEl.textContent = online
      ? labels.badgeOn
      : (waiting ? labels.badgeWait.replace('{n}', String(waiting)) : labels.badgeOff);

    officeTitleEl.textContent = sent === 3
      ? labels.officeAll
      : (sent === 1
        ? labels.officeOne.replace('{n}', '1')
        : (sent > 1 ? labels.officeMany.replace('{n}', String(sent)) : labels.officeNone));

    tasks.forEach((state, index) => {
      const btn = taskBtns[index];
      if (btn) {
        applyStateClass(btn, state);
      }
      const subEl = container.querySelector(`[data-offline-task-sub="${index}"]`);
      if (subEl) {
        subEl.textContent = state === 0 ? labels.taskTodo[index] : (state === 1 ? labels.taskSaved : labels.taskSent);
      }
      const officeItem = container.querySelector(`[data-offline-office-item="${index}"]`);
      if (officeItem) {
        applyStateClass(officeItem, state);
      }
      const officeState = container.querySelector(`[data-offline-office-state="${index}"]`);
      if (officeState) {
        officeState.textContent = officeStates[state];
      }
    });
  };

  switchBtn.addEventListener('click', () => {
    if (online) {
      online = 0;
    } else {
      online = 1;
      tasks = tasks.map((x) => (x ? 2 : 0));
    }
    render();
  });

  taskBtns.forEach((btn, index) => {
    btn.addEventListener('click', () => {
      tasks = tasks.map((y, j) => (j === index ? (y ? y : (online ? 2 : 1)) : y));
      render();
    });
  });

  if (resetBtn) {
    resetBtn.addEventListener('click', () => {
      online = 0;
      tasks = [1, 0, 0];
      render();
    });
  }

  render();
}
