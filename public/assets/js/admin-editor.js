(function () {
  'use strict';

  function countWords(text) {
    const m = (text || '').match(/[\p{L}\p{N}]+/gu);
    return m ? m.length : 0;
  }

  function slugify(str) {
    return (str || '')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/œ/gi, 'oe')
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '');
  }

  function truncate(str, max) {
    const clean = (str || '').replace(/\s+/g, ' ').trim();
    if (clean.length <= max) return clean;
    return clean.slice(0, max - 1).trimEnd() + '…';
  }

  function formatShortFrDate(iso) {
    if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return '';
    const months = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    const parts = iso.split('-');
    const m = parseInt(parts[1], 10) - 1;
    const d = parseInt(parts[2], 10);
    if (m < 0 || m > 11 || !d) return '';
    return d + ' ' + months[m] + ' ' + parts[0];
  }

  // ===== 1. INITIALISATION DE L'ÉDITEUR QUILL 2 (ZÉRO execCommand) =====
  let activeQuill = null;
  const edWrap = document.querySelector('[data-pvs-quill]');

  if (edWrap && window.Quill) {
    const surfaceEl   = document.getElementById('ed');
    const toolbarEl   = document.getElementById('ed-toolbar');
    const srcEl       = document.getElementById('src');
    const htmlBtn     = edWrap.querySelector('[data-ed-action="toggle-html"]');
    const undoBtn     = edWrap.querySelector('[data-ed-action="undo"]');
    const redoBtn     = edWrap.querySelector('[data-ed-action="redo"]');
    const imgBtn      = edWrap.querySelector('[data-ed-action="image-drawer"]');
    const tblBtn      = edWrap.querySelector('[data-ed-action="insert-table"]');
    const imgDrawer   = document.getElementById('ed-img-drawer');
    const imgUrlInput = document.getElementById('ed-img-url');
    const imgAltInput = document.getElementById('ed-img-alt');
    const imgInsert   = document.getElementById('ed-img-insert');
    const imgCancel   = document.getElementById('ed-img-cancel');
    const tblDrawer   = document.getElementById('ed-tbl-drawer');
    const wordsEl     = document.getElementById('ed-stat-words');
    const minsEl      = document.getElementById('ed-stat-mins');
    const h2El        = document.getElementById('ed-stat-h2');
    const tocHintEl   = document.getElementById('ed-toc-hint');
    const form        = edWrap.closest('form');

    const quill = new window.Quill(surfaceEl, {
      theme: 'snow',
      placeholder: 'Rédigez votre contenu ici (titres H2 pour générer automatiquement le sommaire)…',
      modules: {
        toolbar: {
          container: toolbarEl
        },
        table: true,
        history: {
          delay: 600,
          maxStack: 150,
          userOnly: true
        }
      }
    });
    activeQuill = quill;

    function getCleanSemanticHTML() {
      let html = typeof quill.getSemanticHTML === 'function'
        ? quill.getSemanticHTML()
        : quill.root.innerHTML;
      html = (html || '')
        .replace(/&nbsp;/g, ' ')
        .replace(/^(?:<p>(?:\s|<br\s*\/?>)*<\/p>\s*)+/i, '')
        .replace(/(?:\s*<p>(?:\s|<br\s*\/?>)*<\/p>)+$/i, '')
        .trim();
      return html;
    }

    function updateEditorStats(htmlSource) {
      const html = typeof htmlSource === 'string' ? htmlSource : getCleanSemanticHTML();
      const tmp = document.createElement('div');
      tmp.innerHTML = html;
      const text = tmp.textContent || '';
      const words = countWords(text);
      const mins = Math.max(1, Math.ceil(words / 200));
      const h2Count = tmp.querySelectorAll('h2').length;

      if (wordsEl) wordsEl.textContent = String(words);
      if (minsEl) minsEl.textContent = String(words === 0 ? 0 : mins);
      if (h2El) h2El.textContent = String(h2Count);
      if (tocHintEl) {
        if (words >= 350 && h2Count === 0) {
          tocHintEl.textContent = 'Astuce SEO : ajoutez des titres H2 pour générer le sommaire automatique.';
          tocHintEl.classList.add('is-warn');
        } else if (h2Count >= 3) {
          tocHintEl.textContent = 'Sommaire automatique actif (' + h2Count + ' sections H2).';
          tocHintEl.classList.remove('is-warn');
        } else {
          tocHintEl.textContent = '';
          tocHintEl.classList.remove('is-warn');
        }
      }
    }

    // Chargement initial du HTML existant sans polluer la pile Undo
    const initialHtml = (srcEl.value || '').trim();
    if (initialHtml !== '') {
      quill.clipboard.dangerouslyPasteHTML(initialHtml, 'silent');
      quill.history.clear();
    }
    updateEditorStats(initialHtml);

    quill.on('text-change', function () {
      if (srcEl.hidden) {
        const html = getCleanSemanticHTML();
        srcEl.value = html;
        updateEditorStats(html);
      }
    });

    quill.on('selection-change', function (range) {
      if (!tblDrawer || !range) return;
      const tblMod = quill.getModule('table');
      if (tblMod && typeof tblMod.getTable === 'function') {
        const inTable = tblMod.getTable(range)[0] != null;
        tblDrawer.hidden = !inTable;
      }
    });

    srcEl.addEventListener('input', function () {
      if (!srcEl.hidden) {
        updateEditorStats(srcEl.value);
      }
    });

    // Bascule Visuel <-> Code HTML
    if (htmlBtn) {
      htmlBtn.addEventListener('click', function () {
        if (srcEl.hidden) {
          srcEl.value = getCleanSemanticHTML();
          surfaceEl.hidden = true;
          srcEl.hidden = false;
          htmlBtn.classList.add('is-active');
          srcEl.focus();
        } else {
          const updatedHtml = srcEl.value.trim();
          quill.setContents([], 'silent');
          if (updatedHtml !== '') {
            quill.clipboard.dangerouslyPasteHTML(updatedHtml, 'silent');
          }
          srcEl.hidden = true;
          surfaceEl.hidden = false;
          htmlBtn.classList.remove('is-active');
          updateEditorStats(updatedHtml);
          try { quill.focus(); } catch (_) {}
        }
      });
    }

    // Undo / Redo
    if (undoBtn) undoBtn.addEventListener('click', function () { if (srcEl.hidden) quill.history.undo(); });
    if (redoBtn) redoBtn.addEventListener('click', function () { if (srcEl.hidden) quill.history.redo(); });

    // Tiroir d'insertion d'image propre (sans window.prompt)
    let savedRange = null;
    if (imgBtn && imgDrawer) {
      imgBtn.addEventListener('click', function () {
        if (!srcEl.hidden) return;
        savedRange = quill.getSelection(true);
        imgDrawer.hidden = !imgDrawer.hidden;
        if (!imgDrawer.hidden && imgUrlInput) {
          imgUrlInput.value = '';
          if (imgAltInput) imgAltInput.value = '';
          imgUrlInput.focus();
        }
      });
    }
    if (imgCancel && imgDrawer) {
      imgCancel.addEventListener('click', function () {
        imgDrawer.hidden = true;
        quill.focus();
      });
    }
    if (imgInsert && imgUrlInput && imgDrawer) {
      imgInsert.addEventListener('click', function () {
        const url = imgUrlInput.value.trim();
        const alt = imgAltInput ? imgAltInput.value.trim() : '';
        if (!/^(https?:\/\/|\/)/i.test(url)) {
          imgUrlInput.focus();
          return;
        }
        const index = savedRange ? savedRange.index : quill.getLength();
        quill.insertEmbed(index, 'image', url, 'user');
        if (alt !== '') {
          setTimeout(function () {
            const imgs = surfaceEl.querySelectorAll('img[src="' + url.replace(/"/g, '\\"') + '"]');
            const lastImg = imgs[imgs.length - 1];
            if (lastImg) lastImg.setAttribute('alt', alt);
            srcEl.value = getCleanSemanticHTML();
          }, 10);
        }
        imgDrawer.hidden = true;
        quill.setSelection(index + 1, 0, 'silent');
      });
    }

    // Insertion et actions de tableau
    if (tblBtn) {
      tblBtn.addEventListener('click', function () {
        if (!srcEl.hidden) return;
        const tblMod = quill.getModule('table');
        if (tblMod && typeof tblMod.insertTable === 'function') {
          quill.focus();
          tblMod.insertTable(3, 3);
        }
      });
    }
    if (tblDrawer) {
      tblDrawer.addEventListener('click', function (e) {
        const actBtn = e.target.closest('[data-tbl-act]');
        if (!actBtn) return;
        const tblMod = quill.getModule('table');
        if (!tblMod) return;
        const act = actBtn.getAttribute('data-tbl-act');
        if (act === 'row-below') tblMod.insertRowBelow();
        else if (act === 'col-right') tblMod.insertColumnRight();
        else if (act === 'del-row') tblMod.deleteRow();
        else if (act === 'del-col') tblMod.deleteColumn();
        else if (act === 'del-table') { tblMod.deleteTable(); tblDrawer.hidden = true; }
      });
    }

    if (form) {
      form.addEventListener('submit', function () {
        if (srcEl.hidden) {
          srcEl.value = getCleanSemanticHTML();
        }
      });
    }
  }

  // ===== 2. AUTO-SLUG + COMPTEURS SEO + APERÇU GOOGLE SERP EN DIRECT =====
  const form = document.querySelector('form[data-seo-form]') || (edWrap && edWrap.closest('form'));
  if (form) {
    const h1Input    = form.querySelector('[name="h1"]');
    const slugInput  = form.querySelector('[name="slug"]');
    const titleInput = form.querySelector('[name="title"]');
    const descInput  = form.querySelector('[name="desc"]');
    const dateInput  = form.querySelector('[name="date"]');
    const imgInput   = form.querySelector('input[type="file"][name="img"]');

    // Génération automatique du slug tant que l'utilisateur ne l'a pas modifié à la main
    if (h1Input && slugInput && !slugInput.readOnly) {
      let manualSlug = slugInput.value.trim() !== '';
      slugInput.addEventListener('input', function () {
        manualSlug = slugInput.value.trim() !== '';
        refreshSeoAndSerp();
      });
      h1Input.addEventListener('input', function () {
        if (!manualSlug) {
          slugInput.value = slugify(h1Input.value);
        }
      });
    }

    // Onglets SERP Google / Partage Social Open Graph
    const serpBox = document.querySelector('[data-serp-preview]');
    if (serpBox) {
      serpBox.querySelectorAll('[data-serp-tab]').forEach(function (tab) {
        tab.addEventListener('click', function () {
          const target = tab.getAttribute('data-serp-tab');
          serpBox.querySelectorAll('[data-serp-tab]').forEach(function (t) {
            const on = t === tab;
            t.classList.toggle('is-active', on);
            t.setAttribute('aria-selected', on ? 'true' : 'false');
          });
          const pSerp = document.getElementById('adm-pane-serp');
          const pOg   = document.getElementById('adm-pane-og');
          if (pSerp) pSerp.hidden = target !== 'serp';
          if (pOg)   pOg.hidden   = target !== 'og';
        });
      });
    }

    // Aperçu image Open Graph en direct lors de la sélection d'un fichier
    if (imgInput) {
      imgInput.addEventListener('change', function () {
        const ogMedia = document.getElementById('adm-og-media');
        if (!ogMedia || !imgInput.files || !imgInput.files[0]) return;
        const objUrl = URL.createObjectURL(imgInput.files[0]);
        ogMedia.innerHTML = '';
        const img = document.createElement('img');
        img.src = objUrl;
        img.alt = '';
        ogMedia.appendChild(img);
      });
    }

    function updateMeter(key, len, minIdeal, maxIdeal, hardMax, emptyMsg) {
      const countEl  = document.getElementById('seo-cnt-' + key);
      const statusEl = document.getElementById('seo-st-' + key);
      const barEl    = document.getElementById('seo-bar-' + key);
      if (countEl) countEl.textContent = len + ' / ' + hardMax + ' car.';

      let cls = 'is-warn';
      let msg = '';
      if (len === 0) {
        cls = 'is-warn';
        msg = emptyMsg || ('Idéal : ' + minIdeal + '–' + maxIdeal + ' car.');
      } else if (len < minIdeal) {
        cls = 'is-warn';
        msg = 'Un peu court (idéal : ' + minIdeal + '–' + maxIdeal + ' car.)';
      } else if (len <= maxIdeal) {
        cls = 'is-ok';
        msg = 'Longueur optimale pour Google ✓';
      } else if (len <= hardMax) {
        cls = len > maxIdeal + 20 ? 'is-bad' : 'is-warn';
        msg = 'Risque de troncature sur Google (> ' + maxIdeal + ' car.)';
      } else {
        cls = 'is-bad';
        msg = 'Trop long (maximum ' + hardMax + ' car.)';
      }

      if (statusEl) {
        statusEl.textContent = msg;
        statusEl.className = 'seo-meter-status ' + cls;
      }
      if (barEl) {
        const pct = Math.min(100, Math.round((len / maxIdeal) * 82));
        barEl.style.width = (len === 0 ? 0 : Math.max(6, pct)) + '%';
        barEl.className = cls;
      }
    }

    function refreshSeoAndSerp() {
      const h1Val    = h1Input ? h1Input.value.trim() : '';
      const rawTitle = titleInput ? titleInput.value.trim() : '';
      const descVal  = descInput ? descInput.value.trim() : '';
      const slugVal  = slugInput ? (slugInput.value.trim() || slugify(h1Val) || 'votre-adresse') : 'votre-adresse';
      const dateVal  = dateInput ? dateInput.value : '';

      const effectiveTitle = rawTitle !== ''
        ? rawTitle
        : (h1Val !== '' ? h1Val.slice(0, 60) + ' | Prime Vision' : 'Titre de votre page | Prime Vision');

      // Mise à jour des 3 compteurs
      if (h1Input) {
        updateMeter('h1', h1Val.length, 25, 75, 140, 'Saisissez le titre principal H1');
      }
      if (titleInput) {
        const effectiveLen = (rawTitle !== '' ? rawTitle : (h1Val !== '' ? h1Val.slice(0, 60) + ' | Prime Vision' : '')).length;
        updateMeter(
          'title',
          effectiveLen,
          35,
          62,
          120,
          'Auto-généré depuis le H1 (idéal : 35–62 car.)'
        );
      }
      if (descInput) {
        updateMeter('desc', descVal.length, 115, 160, 200, 'À renseigner (idéal : 115–160 car.)');
      }

      // Mise à jour de l'aperçu Google SERP & Open Graph
      if (!serpBox) return;
      const prefix = serpBox.getAttribute('data-url-prefix') || '/blog/';
      const crumbPrefix = prefix === '/blog/' ? ' › blog › ' : ' › ';
      const serpUrlEl   = document.getElementById('adm-serp-url');
      const serpTitleEl = document.getElementById('adm-serp-title');
      const serpDescEl  = document.getElementById('adm-serp-desc');
      const sumTitleEl  = document.getElementById('adm-sum-tlen');
      const sumDescEl   = document.getElementById('adm-sum-dlen');
      const ogTitleEl   = document.getElementById('adm-og-title');
      const ogDescEl    = document.getElementById('adm-og-desc');

      if (serpUrlEl) serpUrlEl.textContent = 'https://primevisionsolutions.fr' + crumbPrefix + slugVal;
      if (serpTitleEl) serpTitleEl.textContent = truncate(effectiveTitle, 63);

      const formattedDate = formatShortFrDate(dateVal);
      const descPreview = descVal !== ''
        ? truncate(descVal, 160)
        : 'Saisissez un résumé attractif de 115 à 160 caractères pour inciter les internautes à cliquer depuis les résultats Google…';

      if (serpDescEl) {
        serpDescEl.innerHTML = '';
        if (formattedDate !== '') {
          const dtSpan = document.createElement('span');
          dtSpan.className = 'adm-serp-date';
          dtSpan.textContent = formattedDate + ' — ';
          serpDescEl.appendChild(dtSpan);
        }
        serpDescEl.appendChild(document.createTextNode(descPreview));
      }

      if (sumTitleEl) sumTitleEl.textContent = effectiveTitle.length + ' car.';
      if (sumDescEl)  sumDescEl.textContent  = descVal.length + ' car.';
      if (ogTitleEl)  ogTitleEl.textContent  = truncate(h1Val || effectiveTitle, 78);
      if (ogDescEl)   ogDescEl.textContent   = truncate(descVal || descPreview, 150);
    }

    [h1Input, slugInput, titleInput, descInput, dateInput].forEach(function (inp) {
      if (inp) inp.addEventListener('input', refreshSeoAndSerp);
    });
    refreshSeoAndSerp();

    // ===== 3. CHARGEMENT D'UNE VERSION DANS L'ÉDITEUR (SANS ÉCRASER AVANT CLIC ENREGISTRER) =====
    document.querySelectorAll('[data-load-revision]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        let snap = null;
        try { snap = JSON.parse(btn.getAttribute('data-load-revision') || 'null'); } catch (_e) { snap = null; }
        if (!snap) return;

        if (h1Input && typeof snap.h1 === 'string') h1Input.value = snap.h1;
        if (titleInput && typeof snap.title === 'string') titleInput.value = snap.title;
        if (descInput && typeof snap.desc === 'string') descInput.value = snap.desc;
        if (dateInput && typeof snap.date === 'string') dateInput.value = snap.date;

        const catInput = form.querySelector('[name="cat"]');
        if (catInput && typeof snap.cat === 'string') catInput.value = snap.cat;

        const kwInput = form.querySelector('[name="keywords"]');
        if (kwInput && Array.isArray(snap.keywords)) kwInput.value = snap.keywords.join(', ');

        const altInput = form.querySelector('[name="imgAlt"]');
        if (altInput && typeof snap.imgAlt === 'string') altInput.value = snap.imgAlt;

        const statusSel = form.querySelector('[name="status"]');
        if (statusSel) {
          const stVal = snap.draft ? 'draft' : 'published';
          statusSel.querySelectorAll('option').forEach(function (o) { o.selected = (o.value === stVal); });
          try { statusSel.value = stVal; } catch (_e) {}
        }

        const srcEl = document.getElementById('src');
        if (srcEl && typeof snap.body === 'string') {
          srcEl.value = snap.body;
          if (activeQuill) {
            activeQuill.setContents([], 'silent');
            if (snap.body.trim() !== '') {
              activeQuill.clipboard.dangerouslyPasteHTML(snap.body, 'silent');
            }
          }
        }

        refreshSeoAndSerp();
        if (typeof form.scrollIntoView === 'function') {
          form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
    });
  }

  // ===== 4. COPIE DU LIEN DE PRÉVISUALISATION DE BROUILLON =====
  document.querySelectorAll('[data-copy-preview]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const relUrl = btn.getAttribute('data-copy-preview') || '';
      if (!relUrl) return;
      const absUrl = new URL(relUrl, window.location.origin).href;
      const orig = btn.textContent;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(absUrl).then(function () {
          btn.textContent = '✓ Lien d’aperçu copié !';
          setTimeout(function () { btn.textContent = orig; }, 2200);
        });
      } else {
        window.prompt('Copiez ce lien privé de prévisualisation :', absUrl);
      }
    });
  });
})();
