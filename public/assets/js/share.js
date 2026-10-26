(()=>{
'use strict';
const rm = matchMedia('(prefers-reduced-motion: reduce)').matches;

// 1. Barre de progression de lecture + Sommaire interactif (H2 & H3) avec suivi de section active
const bodyEl = document.querySelector('[data-art-body]') || document.querySelector('.article-body');
const progEl = document.querySelector('[data-art-progress]');
const tocEl  = document.querySelector('[data-toc]');
const pctEl  = tocEl ? tocEl.querySelector('[data-toc-pct]') : null;

if (tocEl) {
  const toggleBtn = tocEl.querySelector('[data-toc-toggle]');
  const toggleLbl = tocEl.querySelector('[data-toc-toggle-lbl]');
  if (toggleBtn) {
    toggleBtn.addEventListener('click', () => {
      const collapsed = tocEl.classList.toggle('is-collapsed');
      toggleBtn.setAttribute('aria-expanded', String(!collapsed));
      if (toggleLbl) {
        toggleLbl.textContent = collapsed
          ? (toggleBtn.dataset.show || 'Afficher')
          : (toggleBtn.dataset.hide || 'Réduire');
      }
    });
  }

  // Défilement fluide au clic sur une entrée du sommaire
  tocEl.querySelectorAll('a[data-toc-link]').forEach(link => {
    link.addEventListener('click', e => {
      const id = link.dataset.tocLink;
      const target = id ? document.getElementById(id) : null;
      if (!target) return;
      e.preventDefault();
      target.scrollIntoView({ behavior: rm ? 'auto' : 'smooth', block: 'start' });
      history.replaceState(null, '', '#' + id);
      setActiveToc(id);
    });
  });
}

const tocLinks = tocEl ? [...tocEl.querySelectorAll('a[data-toc-link]')] : [];
const linkMap  = new Map(tocLinks.map(a => [a.dataset.tocLink, a]));
const headings = tocLinks
  .map(a => document.getElementById(a.dataset.tocLink || ''))
  .filter(Boolean);

let activeId = '';
function setActiveToc(id) {
  if (!id || id === activeId || !linkMap.size) return;
  activeId = id;
  tocLinks.forEach(a => {
    a.classList.remove('is-active', 'is-parent-active');
    a.removeAttribute('aria-current');
  });
  const current = linkMap.get(id);
  if (current) {
    current.classList.add('is-active');
    current.setAttribute('aria-current', 'location');
    const parentId = current.dataset.tocParent;
    if (parentId && linkMap.has(parentId)) {
      linkMap.get(parentId).classList.add('is-parent-active');
    }
  }
}

let rafPending = false;
function updateReadingState() {
  rafPending = false;
  if (bodyEl && (progEl || pctEl)) {
    const rect = bodyEl.getBoundingClientRect();
    const viewH = window.innerHeight || document.documentElement.clientHeight || 1;
    const total = Math.max(1, rect.height - viewH * 0.45);
    const read  = Math.min(total, Math.max(0, -rect.top + viewH * 0.25));
    const ratio = Math.min(1, Math.max(0, read / total));
    if (progEl) progEl.style.setProperty('--art-p', ratio.toFixed(4));
    if (pctEl) {
      pctEl.hidden = false;
      pctEl.textContent = Math.round(ratio * 100) + ' %';
    }
  }

  if (headings.length) {
    const offset = 130;
    let chosen = headings[0].id;
    for (let i = 0; i < headings.length; i++) {
      if (headings[i].getBoundingClientRect().top <= offset) {
        chosen = headings[i].id;
      } else {
        break;
      }
    }
    setActiveToc(chosen);
  }
}

function scheduleReadingUpdate() {
  if (!rafPending) {
    rafPending = true;
    requestAnimationFrame(updateReadingState);
  }
}

if (bodyEl || headings.length) {
  window.addEventListener('scroll', scheduleReadingUpdate, { passive: true });
  window.addEventListener('resize', scheduleReadingUpdate, { passive: true });
  updateReadingState();
}

// 2. Partage d'article : fenêtre de partage réseaux, copie du lien, partage natif (mobile)
const box = document.querySelector('[data-share]');
if (!box) return;
const url = box.dataset.url;
const title = box.dataset.title;
const copyLbl   = box.dataset.copyLbl   || 'Copier le lien';
const copiedLbl = box.dataset.copiedLbl || 'Lien copié';
const copiedMsg = box.dataset.copiedMsg || 'Le lien de l’article est copié dans le presse-papiers.';
const copyErr   = box.dataset.copyErr   || 'Copie impossible : sélectionnez l’adresse dans la barre du navigateur.';
const st = box.querySelector('.sh-st');
let timer;
const say = m => { st.textContent = m; clearTimeout(timer); timer = setTimeout(() => st.textContent = '', 3500); };

box.querySelectorAll('a[data-pop]').forEach(a => a.addEventListener('click', e => {
  if (e.metaKey || e.ctrlKey || e.shiftKey || innerWidth < 700) return;
  e.preventDefault();
  const w = 620, h = 560, l = Math.max(0, screenX + (outerWidth - w) / 2), t = Math.max(0, screenY + (outerHeight - h) / 2);
  const p = window.open(a.href, 'pv-share', 'width=' + w + ',height=' + h + ',left=' + l + ',top=' + t);
  if (p) { p.opener = null; p.focus(); } else window.open(a.href, '_blank', 'noopener,noreferrer');
}));

const cp = box.querySelector('[data-copy]');
const lab = cp ? cp.querySelector('span') : null;
async function copy() {
  try { await navigator.clipboard.writeText(url); return true; } catch (_) {
    const t = document.createElement('textarea');
    t.value = url; t.setAttribute('readonly', ''); t.style.cssText = 'position:fixed;opacity:0';
    document.body.append(t); t.select();
    let ok = false; try { ok = document.execCommand('copy'); } catch (__) {}
    t.remove(); return ok;
  }
}
if (cp && lab) {
  cp.addEventListener('click', async () => {
    if (await copy()) {
      cp.classList.add('is-done'); lab.textContent = copiedLbl; say(copiedMsg);
      setTimeout(() => { cp.classList.remove('is-done'); lab.textContent = copyLbl; }, 2500);
    } else say(copyErr);
  });
}

const nat = box.querySelector('[data-native]');
if (nat && navigator.share) {
  nat.hidden = false;
  nat.addEventListener('click', async () => {
    try { await navigator.share({ title, url }); } catch (e) { if (e && e.name !== 'AbortError') say(copyErr); }
  });
}
})();
