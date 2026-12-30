import { applyRichCommand } from './rich-editor.js';

/**
 * Éditeur ordonné de zones de texte riche et de blocs complémentaires (encadré, termes, tableau, questions).
 */
export function initBlockEditors() {
  let uid = 0;
  const nextId = (prefix) => {
    uid += 1;
    return `${prefix}-${uid}`;
  };

  document.querySelectorAll('[data-block-editor]').forEach((root) => {
    const zonesEl = root.querySelector('[data-block-zones]');
    const input = root.querySelector('[data-block-input]');
    const toolbar = root.querySelector('[data-rich-toolbar]');
    const form = root.closest('form');
    if (!zonesEl || !input) {
      return;
    }

    const labels = parseJson(root.dataset.labels, {});
    const labelledBy = root.dataset.labelledby || '';
    const initialZones = parseJson(root.dataset.initialZones, []);
    let activeZone = null;

    // Active l'envoi de body_json uniquement lorsque JS est actif.
    input.disabled = false;

    const createButton = (text, className, onClick) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = className;
      btn.textContent = text;
      btn.addEventListener('click', onClick);
      return btn;
    };

    const createField = (labelText, value, multiline = false) => {
      const wrap = document.createElement('div');
      wrap.className = 'admin-field';
      const fieldId = nextId('block-field');
      const label = document.createElement('label');
      label.className = 'admin-label';
      label.htmlFor = fieldId;
      label.textContent = labelText;
      const control = document.createElement(multiline ? 'textarea' : 'input');
      control.id = fieldId;
      control.className = 'admin-input';
      if (multiline) {
        control.rows = 2;
      } else {
        control.type = 'text';
      }
      control.value = value || '';
      wrap.append(label, control);
      return { wrap, control };
    };

    const createRichZone = (html = '') => {
      const el = document.createElement('div');
      el.className = 'admin-rich-zone';
      el.contentEditable = 'true';
      el.setAttribute('role', 'textbox');
      el.setAttribute('aria-multiline', 'true');
      if (labelledBy) {
        el.setAttribute('aria-labelledby', labelledBy);
      }
      el.dataset.zoneType = 'richtext';
      if (html) {
        const parsed = new DOMParser().parseFromString(html, 'text/html');
        Array.from(parsed.body.childNodes).forEach((node) => el.appendChild(document.importNode(node, true)));
      } else {
        el.appendChild(document.createElement('p'));
      }
      el.addEventListener('focus', () => {
        activeZone = el;
      });
      return el;
    };

    const createBlockActions = (card) => {
      const actions = document.createElement('div');
      actions.className = 'admin-block-actions';
      actions.append(
        createButton(labels.moveUp, 'admin-link', () => {
          if (card.previousElementSibling) {
            zonesEl.insertBefore(card, card.previousElementSibling);
          }
        }),
        createButton(labels.moveDown, 'admin-link', () => {
          if (card.nextElementSibling) {
            zonesEl.insertBefore(card.nextElementSibling, card);
          }
        }),
        createButton(labels.remove, 'admin-link admin-link--danger', () => {
          card.remove();
          ensureRichZone();
        }),
      );
      return actions;
    };

    const createCardShell = (type, headingText) => {
      const card = document.createElement('section');
      card.className = 'admin-block-card';
      card.dataset.zoneType = type;
      const head = document.createElement('div');
      head.className = 'admin-block-card-head';
      const title = document.createElement('strong');
      title.textContent = headingText;
      head.append(title, createBlockActions(card));
      card.appendChild(head);
      return card;
    };

    const createCalloutCard = (data = {}) => {
      const card = createCardShell('callout', labels.calloutLabel);
      const titleF = createField(labels.calloutTitle, data.title ?? labels.calloutDefaultTitle);
      titleF.control.dataset.field = 'title';
      const textF = createField(labels.calloutText, data.text || '', true);
      textF.control.dataset.field = 'text';
      card.append(titleF.wrap, textF.wrap);
      return card;
    };

    const createPairListCard = (type, cardLabel, firstKey, firstLabel, secondKey, secondLabel, data = {}) => {
      const card = createCardShell(type, cardLabel);
      const list = document.createElement('div');
      list.className = 'admin-block-pairs';

      const addPair = (item = {}) => {
        const row = document.createElement('div');
        row.className = 'admin-block-pair';
        row.dataset.pairRow = '1';
        const f1 = createField(firstLabel, item[firstKey] || '');
        f1.control.dataset.pairField = firstKey;
        const f2 = createField(secondLabel, item[secondKey] || '', true);
        f2.control.dataset.pairField = secondKey;
        const rm = createButton(labels.remove, 'admin-link admin-link--danger', () => row.remove());
        row.append(f1.wrap, f2.wrap, rm);
        list.appendChild(row);
        return f1.control;
      };

      const items = Array.isArray(data.items) && data.items.length ? data.items : [{}];
      items.forEach(addPair);
      card.append(list, createButton(labels.addItem, 'admin-btn admin-btn--secondary', () => addPair({}).focus()));
      return card;
    };

    const createTableCard = (data = {}) => {
      const card = createCardShell('table', labels.tableLabel);
      const headers = Array.isArray(data.headers) && data.headers.length ? data.headers : ['', ''];
      const rows = Array.isArray(data.rows) && data.rows.length ? data.rows : [headers.map(() => '')];
      const headerRow = document.createElement('div');
      headerRow.className = 'admin-block-table-row';
      headerRow.dataset.tableHeaders = '1';
      const body = document.createElement('div');
      body.className = 'admin-block-table-body';

      const addHeaderCell = (value = '', colIndex = 1) => {
        const cell = document.createElement('input');
        cell.type = 'text';
        cell.className = 'admin-input';
        cell.placeholder = labels.tableHeader;
        cell.setAttribute('aria-label', `${labels.tableHeader} ${colIndex}`);
        cell.value = value;
        headerRow.appendChild(cell);
      };

      const cellAria = (rowIndex, colIndex) =>
        (labels.tableCellAria || '').replace('{row}', String(rowIndex)).replace('{col}', String(colIndex));

      const addBodyRow = (values = []) => {
        const row = document.createElement('div');
        row.className = 'admin-block-table-row';
        row.dataset.tableRow = '1';
        const rowIndex = body.children.length + 1;
        const colCount = headerRow.children.length;
        for (let i = 0; i < colCount; i += 1) {
          const cell = document.createElement('input');
          cell.type = 'text';
          cell.className = 'admin-input';
          cell.setAttribute('aria-label', cellAria(rowIndex, i + 1));
          cell.value = values[i] || '';
          row.appendChild(cell);
        }
        row.appendChild(createButton(labels.remove, 'admin-link admin-link--danger', () => row.remove()));
        body.appendChild(row);
      };

      headers.forEach((h, i) => addHeaderCell(h, i + 1));
      rows.forEach(addBodyRow);

      const controls = document.createElement('div');
      controls.className = 'admin-block-inserts';
      controls.append(
        createButton(labels.tableAddCol, 'admin-btn admin-btn--secondary', () => {
          const colIndex = headerRow.children.length + 1;
          addHeaderCell('', colIndex);
          body.querySelectorAll('[data-table-row]').forEach((row, rIdx) => {
            const cell = document.createElement('input');
            cell.type = 'text';
            cell.className = 'admin-input';
            cell.setAttribute('aria-label', cellAria(rIdx + 1, colIndex));
            row.insertBefore(cell, row.lastElementChild);
          });
        }),
        createButton(labels.tableAddRow, 'admin-btn admin-btn--secondary', () => addBodyRow([])),
      );
      card.append(headerRow, body, controls);
      return card;
    };

    const buildZoneElement = (zone) => {
      const data = zone && zone.data ? zone.data : {};
      switch (zone ? zone.type : 'richtext') {
        case 'callout':
          return createCalloutCard(data);
        case 'terms':
          return createPairListCard('terms', labels.termsLabel, 'term', labels.term, 'description', labels.description, data);
        case 'faq':
          return createPairListCard('faq', labels.faqLabel, 'question', labels.question, 'answer', labels.answer, data);
        case 'table':
          return createTableCard(data);
        default:
          return createRichZone(data.html || '');
      }
    };

    const ensureRichZone = () => {
      if (!zonesEl.querySelector('[data-zone-type="richtext"]')) {
        const z = createRichZone('');
        zonesEl.appendChild(z);
        activeZone = z;
      }
    };

    const focusFirstField = (card) => {
      const first = card.querySelector('input, textarea');
      if (first) {
        first.focus();
      }
    };

    const insertBlockAtCursor = (type) => {
      const newCard = buildZoneElement({ type, data: {} });
      const sel = window.getSelection();
      if (activeZone && zonesEl.contains(activeZone) && sel && sel.rangeCount && activeZone.contains(sel.anchorNode)) {
        let blockNode = sel.anchorNode;
        while (blockNode && blockNode.parentNode !== activeZone) {
          blockNode = blockNode.parentNode;
        }
        if (blockNode && blockNode.nextSibling) {
          const afterZone = createRichZone('');
          afterZone.textContent = '';
          let cursor = blockNode.nextSibling;
          while (cursor) {
            const next = cursor.nextSibling;
            afterZone.appendChild(cursor);
            cursor = next;
          }
          zonesEl.insertBefore(newCard, activeZone.nextSibling);
          zonesEl.insertBefore(afterZone, newCard.nextSibling);
          activeZone = afterZone;
          focusFirstField(newCard);
          return;
        }
        zonesEl.insertBefore(newCard, activeZone.nextSibling);
        zonesEl.insertBefore(createRichZone(''), newCard.nextSibling);
        focusFirstField(newCard);
        return;
      }
      zonesEl.append(newCard, createRichZone(''));
      focusFirstField(newCard);
    };

    const serialize = () => {
      const result = [];
      Array.from(zonesEl.children).forEach((child) => {
        const type = child.dataset.zoneType;
        if (type === 'richtext') {
          result.push({ type: 'richtext', data: { html: child.innerHTML } });
        } else if (type === 'callout') {
          result.push({
            type: 'callout',
            data: {
              title: child.querySelector('[data-field="title"]')?.value || '',
              text: child.querySelector('[data-field="text"]')?.value || '',
            },
          });
        } else if (type === 'terms' || type === 'faq') {
          const firstKey = type === 'terms' ? 'term' : 'question';
          const secondKey = type === 'terms' ? 'description' : 'answer';
          const items = Array.from(child.querySelectorAll('[data-pair-row]')).map((row) => ({
            [firstKey]: row.querySelector(`[data-pair-field="${firstKey}"]`)?.value || '',
            [secondKey]: row.querySelector(`[data-pair-field="${secondKey}"]`)?.value || '',
          }));
          result.push({ type, data: { items } });
        } else if (type === 'table') {
          const headers = Array.from(child.querySelectorAll('[data-table-headers] input')).map((el) => el.value);
          const rows = Array.from(child.querySelectorAll('[data-table-row]')).map((row) =>
            Array.from(row.querySelectorAll('input')).map((el) => el.value),
          );
          result.push({ type: 'table', data: { headers, rows } });
        }
      });
      input.value = JSON.stringify(result);
    };

    const zones = Array.isArray(initialZones) && initialZones.length ? initialZones : [{ type: 'richtext', data: { html: '' } }];
    zones.forEach((z) => zonesEl.appendChild(buildZoneElement(z)));
    activeZone = zonesEl.querySelector('[data-zone-type="richtext"]');

    if (toolbar) {
      toolbar.addEventListener('click', (event) => {
        const btn = event.target.closest('button[data-rich-cmd]');
        if (btn) {
          ensureRichZone();
          applyRichCommand(activeZone || zonesEl.querySelector('[data-zone-type="richtext"]'), btn.dataset.richCmd);
        }
      });
    }

    root.querySelectorAll('[data-insert-block]').forEach((btn) => {
      btn.addEventListener('click', () => insertBlockAtCursor(btn.dataset.insertBlock));
    });

    if (form) {
      form.addEventListener('submit', serialize);
    }
  });
}

function parseJson(raw, fallback) {
  try {
    return raw ? JSON.parse(raw) : fallback;
  } catch {
    return fallback;
  }
}
