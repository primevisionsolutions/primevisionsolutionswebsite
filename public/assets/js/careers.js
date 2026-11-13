/**
 * Prime Vision Solutions — Module interactif Carrières & Candidature
 * Barre latérale gauche de filtres (recherche, pôles, compétences, réinitialisation)
 * + prévisualisation et contrôle du CV téléversé.
 */
(function () {
  'use strict';

  var cfg = window.PVS_CAREERS_I18N || {};
  var cfgEl = document.getElementById('pvs-careers-i18n');
  if (cfgEl && cfgEl.textContent) {
    try { cfg = JSON.parse(cfgEl.textContent) || cfg; } catch (_) {}
  }

  // 1. Filtrage instantané des offres sur /carrieres (colonne gauche -> offres à droite)
  var searchInput = document.getElementById('carSearchInput');
  var clearBtn    = document.getElementById('carSearchClear');
  var deptBtns    = document.querySelectorAll('[data-car-dept]');
  var skillBtns   = document.querySelectorAll('[data-car-skill]');
  var resetBtns   = document.querySelectorAll('[data-car-reset]');
  var jobCards    = document.querySelectorAll('[data-car-card]');
  var countEl     = document.getElementById('carVisibleCount');
  var emptyEl     = document.getElementById('carEmptyState');
  var activeDept  = 'all';
  var activeSkill = '';

  function normalizeText(str) {
    return (str || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '');
  }

  function syncFilterControls() {
    var hasQ = !!(searchInput && searchInput.value.trim() !== '');
    if (clearBtn) {
      clearBtn.hidden = !hasQ;
    }
    var hasAny = (activeDept !== 'all') || (activeSkill !== '') || hasQ;
    resetBtns.forEach(function (rb) {
      // Le bouton reset situé dans l'état vide reste toujours visible quand emptyEl est affiché
      if (emptyEl && emptyEl.contains(rb)) return;
      rb.hidden = !hasAny;
    });
  }

  function applyJobFilter() {
    if (!jobCards.length) return;
    var q = normalizeText(searchInput ? searchInput.value.trim() : '');
    var visible = 0;

    jobCards.forEach(function (card) {
      var dept   = card.getAttribute('data-dept') || '';
      var skills = (card.getAttribute('data-skills') || '').toLowerCase();
      var hay    = normalizeText(card.getAttribute('data-search') || card.textContent || '');

      var matchDept  = (activeDept === 'all' || dept === activeDept);
      var matchSkill = (!activeSkill || skills.indexOf('|' + activeSkill.toLowerCase() + '|') !== -1);
      var matchQ     = (!q || hay.indexOf(q) !== -1);
      var show       = matchDept && matchSkill && matchQ;

      card.hidden = !show;
      if (show) visible++;
    });

    if (countEl) {
      var tpl = visible <= 1 ? (cfg.countOne || '{n} poste ouvert') : (cfg.countMany || '{n} postes ouverts');
      countEl.textContent = tpl.replace('{n}', String(visible));
    }
    if (emptyEl) {
      emptyEl.hidden = visible > 0;
    }
    syncFilterControls();
  }

  if (deptBtns.length) {
    deptBtns.forEach(function (btn) {
      if (btn.classList.contains('is-active')) {
        activeDept = btn.getAttribute('data-car-dept') || 'all';
      }
      btn.addEventListener('click', function (ev) {
        ev.preventDefault();
        activeDept = btn.getAttribute('data-car-dept') || 'all';
        deptBtns.forEach(function (b) {
          var on = (b === btn);
          b.classList.toggle('is-active', on);
          b.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        applyJobFilter();
      });
    });
  }

  if (skillBtns.length) {
    skillBtns.forEach(function (btn) {
      if (btn.classList.contains('is-active')) {
        activeSkill = btn.getAttribute('data-car-skill') || '';
      }
      btn.addEventListener('click', function (ev) {
        ev.preventDefault();
        var val = btn.getAttribute('data-car-skill') || '';
        activeSkill = (activeSkill === val) ? '' : val;
        skillBtns.forEach(function (b) {
          var on = (activeSkill !== '' && b.getAttribute('data-car-skill') === activeSkill);
          b.classList.toggle('is-active', on);
          b.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        applyJobFilter();
      });
    });
  }

  if (searchInput) {
    searchInput.addEventListener('input', applyJobFilter);
    if (searchInput.form) {
      searchInput.form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        applyJobFilter();
      });
    }
  }

  if (clearBtn && searchInput) {
    clearBtn.addEventListener('click', function () {
      searchInput.value = '';
      searchInput.focus();
      applyJobFilter();
    });
  }

  if (resetBtns.length) {
    resetBtns.forEach(function (rb) {
      rb.addEventListener('click', function (ev) {
        ev.preventDefault();
        activeDept  = 'all';
        activeSkill = '';
        if (searchInput) searchInput.value = '';
        deptBtns.forEach(function (b) {
          var on = ((b.getAttribute('data-car-dept') || '') === 'all');
          b.classList.toggle('is-active', on);
          b.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        skillBtns.forEach(function (b) {
          b.classList.remove('is-active');
          b.setAttribute('aria-pressed', 'false');
        });
        applyJobFilter();
      });
    });
  }

  // 2. Zone de dépôt CV (Drag & Drop + contrôle poids/format côté client)
  var dropZone  = document.getElementById('carCvDrop');
  var fileInput = document.getElementById('carCvInput');
  var pickedEl  = document.getElementById('carCvPicked');
  var cvErrEl   = document.getElementById('carCvClientErr');

  function formatBytes(bytes) {
    if (bytes >= 1048576) {
      return (bytes / 1048576).toFixed(2).replace('.', ',') + ' Mo';
    }
    return Math.max(1, Math.round(bytes / 1024)) + ' Ko';
  }

  function updateFilePreview(file) {
    if (!pickedEl || !dropZone) return;
    if (cvErrEl) {
      cvErrEl.textContent = '';
      cvErrEl.hidden = true;
    }
    dropZone.classList.remove('is-invalid');

    if (!file) {
      pickedEl.hidden = true;
      pickedEl.textContent = '';
      return;
    }

    var ext = (file.name.split('.').pop() || '').toLowerCase();
    var allowed = ['pdf', 'doc', 'docx'];
    if (allowed.indexOf(ext) === -1) {
      dropZone.classList.add('is-invalid');
      pickedEl.hidden = true;
      if (cvErrEl) {
        cvErrEl.textContent = cfg.errFormat || 'Format non accepté. Choisissez un fichier PDF, DOC ou DOCX.';
        cvErrEl.hidden = false;
      }
      fileInput.value = '';
      return;
    }

    if (file.size > 5 * 1024 * 1024) {
      dropZone.classList.add('is-invalid');
      pickedEl.hidden = true;
      if (cvErrEl) {
        cvErrEl.textContent = cfg.errSize || 'Le fichier dépasse la taille maximale autorisée (5 Mo).';
        cvErrEl.hidden = false;
      }
      fileInput.value = '';
      return;
    }

    pickedEl.textContent = '✓ ' + file.name + ' (' + formatBytes(file.size) + ')';
    pickedEl.hidden = false;
  }

  if (dropZone && fileInput) {
    fileInput.addEventListener('change', function () {
      updateFilePreview(fileInput.files && fileInput.files[0] ? fileInput.files[0] : null);
    });

    ['dragenter', 'dragover'].forEach(function (evt) {
      dropZone.addEventListener(evt, function (e) {
        e.preventDefault();
        dropZone.classList.add('is-dragover');
      });
    });
    ['dragleave', 'drop'].forEach(function (evt) {
      dropZone.addEventListener(evt, function () {
        dropZone.classList.remove('is-dragover');
      });
    });
  }

  // 3. Protection anti-double clic à l'envoi du formulaire de candidature
  var applyForm = document.getElementById('carApplyForm');
  if (applyForm) {
    applyForm.addEventListener('submit', function () {
      var submitBtn = applyForm.querySelector('button[type="submit"]');
      if (submitBtn && !submitBtn.disabled) {
        submitBtn.disabled = true;
        var span = submitBtn.querySelector('[data-submit-label]');
        if (span && cfg.sending) {
          span.textContent = cfg.sending;
        }
      }
    });
  }
})();
