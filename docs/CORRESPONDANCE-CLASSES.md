# Correspondance des classes CSS communes

Répartition de `reference/maquettes/_commun/commun.css` (638 lignes) et des composants communs extraits de `02-accueil/propre.css` et `04-service-site-web/propre.css`.

## Règles de priorité et fusions

- `tokens.css` conserve ses 4 `@font-face` et ses 6 variables `:root` d’origine (compatibilité dashboard). Seuls `--gt`, `--bord`, `--bord-fort`, `--bord-champ`, `--bord-nuit`, `--texte-nuit`, `--courbe` et `--courbe-lame` sont ajoutés.
- Dans `commun.css`, plusieurs règles étaient redéfinies plus bas (surcharges successives) : seule la valeur finale active est reprise, à la même place logique :
  - `body` : `18px/28px` (ligne 4) → `17px/27px` (ligne 277) ; mobile `17px/27px` (ligne 249) → `16px/26px` (ligne 366).
  - `.w` : `max-width: 1440px` (ligne 37) → `1360px` (ligne 279).
  - `.t` : `font-weight: 600; letter-spacing: -.022em` (ligne 33) → `font-weight: 400; letter-spacing: -.035em` (ligne 280).
  - `.h2` : `56px/60px` (ligne 41) → `62px/64px` (ligne 282) ; mobile `36px/40px` (ligne 247) → `38px/40px` (ligne 368).
  - `.hd .in` : `84px` (ligne 70) → `72px` (ligne 302) ; mobile `72px` (ligne 235) → `68px` (ligne 370).
  - `.pan` : `top: 84px` (ligne 94) → `72px` (ligne 303), `border-radius: 0 0 36px 36px` (ligne 394) → `0 0 36px 0` (ligne 464) ; mobile `top: 72px` (ligne 236) → `68px` (ligne 371).
  - `.bf i` : `border-radius: 50%` (ligne 388) → `var(--gt)` (ligne 458).
  - `.ch` : `border-radius: 8px 8px 8px 0` (ligne 148) → `99px` (ligne 391) → `99px 99px 99px 0` (issu de `02-accueil/propre.css` ligne 468, sans `!important`).
  - `.bt` et `.bf` : `border-radius: 12px 12px 12px 0` (ligne 48) → `99px 99px 99px 0` (issu de `02-accueil/propre.css` lignes 465-466, sans `!important`).
  - `.ip` / `textarea.ip` : `border-radius: 10px 10px 10px 0` → `16px` / `20px` → `16px 16px 16px 0` / `20px 20px 20px 0` (lignes 461-462, sans `!important`).
  - `.la` : fusions des versions desktop et mobile successives vers la version verticale finale sur mobile (`flex-direction: column; height: 610px; gap: 6px; padding: 0 12px`).
  - `.fq li.f` : `border-radius: 30px` (ligne 410) → `30px 30px 30px 0` (ligne 465) ; mobile `24px 24px 24px 0` (issu de `02-accueil/propre.css` ligne 611).
  - `.fq li > button` : `min-height: 80px; font-weight: 500` → `min-height: 82px; font-weight: 400; letter-spacing: -.015em`.
  - `.p7 footer` : `border-radius: 44px` (ligne 417) → `44px 44px 44px 0` (issu de `02-accueil/propre.css` ligne 488) ; mobile `32px 32px 32px 0` (ligne 608).
  - `.pi` : 4 colonnes (ligne 202) → 5 colonnes `minmax(0,4fr) minmax(0,3fr) repeat(3,minmax(0,2fr))` (ligne 497).
  - `@keyframes lame7` : `round 38px` (ligne 396) → `round 38px 38px 38px 0` (ligne 463).
  - `!important` conservés uniquement dans `@media (prefers-reduced-motion: reduce)` pour garantir l’arrêt total des animations et le masquage de `.site-page-progress`.
- Les styles en ligne présents dans `02-accueil/structure.html` pour l’en-tête, le pied de page, le logo (`--n`), les titres découpés (`--i`) et le formulaire de bas de page ont été convertis en classes CSS nommées (aucun attribut `style=""` dans les gabarits).
- Aucune règle de `commun.css` n’est laissée de côté.

## Table de correspondance

| Maquette | Nouveau nom | Fichier CSS | Remarque |
|---|---|---|---|
| `.t` | `.site-title` | `base.css` | Valeur finale (`400`, `-.035em`) |
| `.h2` | `.site-h2` | `base.css` | Valeur finale (`62px/64px`) |
| `.rac` | `.site-root` | `base.css` | `overflow: clip` (style inline maquette) |
| (nouveau) | `.site-nowrap` | `base.css` | Remplace `style="white-space:nowrap"` |
| (nouveau) | `.site-honeypot` | `base.css` | Champ piège accessible hors écran |
| `.w` | `.site-wrap` | `layout.css` | `max-width: 1360px` |
| `.sec` | `.site-section` | `layout.css` | Extrait de `02-accueil/propre.css` |
| `.fl8` | `.site-section--watermark` | `layout.css` | Extrait de `02-accueil/propre.css` |
| `.hd` | `.site-header` | `layout.css` | |
| `.hd.cache` | `.site-header.is-hidden` | `layout.css` | |
| `.hd .in` | `.site-header-inner` | `layout.css` | `72px` / `68px` mobile |
| (style inline) | `.site-brand` | `layout.css` | Logo en-tête `176px` |
| `.nl` | `.site-nav` | `layout.css` | |
| `.nl` (droite) | `.site-nav-actions` | `layout.css` | `gap: 20px` |
| (style inline) | `.site-lang-switcher`, `.site-lang-link` | `layout.css` | Boutons FR/EN/IT |
| `.tel` | `.site-nav-phone` | `layout.css` | Masqué entre 901 et 1240 px |
| (style inline) | `.site-nav-chevron` | `layout.css` | `margin-left: 8px` |
| `.nb` | `.site-nav-toggle` | `layout.css` | Bouton Menu mobile |
| `.pan` | `.site-panel` | `layout.css` | `[hidden]` ajouté pour accessibilité |
| `.pan.desk` | `.site-panel--desktop` | `layout.css` | Masqué ≤ 900 px |
| `.pan .g` | `.site-panel-grid` | `layout.css` | Grille 3 colonnes |
| `.mob` | `.site-mobile-menu` | `layout.css` | |
| `.sv`, `.sv li.x` | `.site-split`, `.site-split-item` | `layout.css` | |
| `.pile` | `.site-stack` | `layout.css` | |
| `.en` | `.site-grid-3` | `layout.css` | |
| `.ou` | `.site-grid-2` | `layout.css` | |
| `.nuit` | `.site-dark` | `layout.css` / `base.css` | Focus ambre clair + filigrane sombre |
| `.pas`, `.pas.off` | `.site-step`, `.site-step.is-dimmed` | `layout.css` / `motion.css` | |
| `.p7` | `.site-footer-shell` | `layout.css` | |
| `.p7 footer` | `.site-footer` | `layout.css` | |
| `.pi` | `.site-footer-grid` | `layout.css` | Grille 5 colonnes finale |
| (style inline) | `.site-footer-intro`, `.site-footer-brand`, `.site-footer-col-title`, `.site-footer-newsletter`, `.site-footer-newsletter-row`, `.site-footer-status`, `.site-footer-bottom`, `.site-footer-legal-note` | `layout.css` | Styles inline du pied de page |
| `.bt` | `.site-btn` | `components.css` | |
| `.am` | `.site-btn--amber`, `.site-btn-arrow--amber` | `components.css` | |
| `.bf` | `.site-btn-arrow`, `.site-btn-arrow--dark-icon` | `components.css` | |
| `.li` | `.site-link-underline` | `components.css` | |
| `.lk` | `.site-link` | `components.css` | |
| `.f` | `.site-rule` | `components.css` | |
| `.ch` | `.site-chip` | `components.css` | |
| `.au` | `.site-card-amber` | `components.css` | |
| `.ip` | `.site-input` | `components.css` | |
| `.la`, `.la .on`, `.la .n`, `.la .v` | `.site-blades`, `.is-active`, `.site-blade-caption`, `.site-blade-label` | `components.css` | |
| `.b10` | `.site-sandbox` | `components.css` | |
| `.mt` | `.site-meta-row` | `components.css` | |
| `.fa16` | `.site-breadcrumb` | `components.css` | Extrait de `04-service-site-web/propre.css` |
| `.fq`, `.fq li.f`, `.pm`, `.rep` | `.site-faq`, `.site-faq-item`, `.site-faq-plus`, `.site-faq-answer` | `components.css` | Réponses visibles sans JS (`.js` requis pour fermer) |
| `.c6`, `.fo`, `.l`, `.k` | `.site-lead-section`, `.site-lead-box`, `.site-lead-intro`, `.site-lead-address`, `.site-lead-form`, `.site-lead-full`, `.site-lead-consent`, `.site-lead-actions`, `.site-lead-status`, `.site-lead-error`, `.site-turnstile` | `components.css` | Extrait de `02-accueil/propre.css` |
| `.pz11` | `.site-motion-toggle` | `components.css` | |
| `.fil`, `.fil .fg` | `.site-watermark`, `.site-watermark-drop` | `components.css` | |
| `.f-co` | `.site-watermark--lead` | `components.css` | Filigrane du bloc de demande (`02-accueil/propre.css`) |
| `.pt` | `.site-dot` | `components.css` | |
| `.lg8`, `.le`, `.go` | `.site-logo`, `.site-logo-letter`, `.site-logo-drop`, `.site-logo-drop--0`, `.site-logo-drop--1` | `components.css` | Index `--n` en CSS via `nth-of-type` |
| `.mo` | `.site-word`, `.site-word--0` .. `--24` | `components.css` | Index `--i` en CSS |
| `.pg12` | `.site-page-progress` | `components.css` / `motion.css` | |
| (nouveau) | `.site-price` | `components.css` | `white-space: nowrap` pour prix HT |
| `.fige` | `.site-is-paused` | `motion.css` | |
| `.hors` | `.is-offscreen` | `motion.css` | |
| `.anim` | `.anim` | `motion.css` | Nom inchangé (active les animations si autorisées) |
| `.bl32`, `.hd26`, `.un32`, `.tu32`, `.f-32`, `.de32`, `.im32`, `.mt32`, `.li32`, `.ba32`, `.nb31`, `.gr32`, `.g32`, `.p32`, `.vi31`, `.pl32`, `.tu26` | `.blog-hero`, `.blog-head`, `.blog-latest`, `.blog-latest-card`, `.blog-latest-watermark`, `.blog-latest-label`, `.blog-thumb`, `.blog-meta`, `.blog-list`, `.blog-filters`, `.blog-count`, `.blog-grid`, `.blog-card--wide`, `.blog-card--narrow`, `.blog-empty`, `.blog-actions`, `.blog-more`, `.blog-audit-card` | `pages/blog.css` | Page Blog (`16-blog/propre.css`) ; `.u16`/`.u26`/`.li10b`/`.av16` réutilisent `.service-next`/`.service-pills`/`.service-pills-label` de `pages/service.css` |
| `.en33`, `.bl33`, `.fo33`, `.f-33`, `.ti33`, `.ar33`, `.so33`, `.sm33`, `.on33`, `.br33`, `.ed30`/`.ed33`, `.co33`, `.tb33`, `.qr33`, `.se33`, `.px33`, `.bo33`, `.pa33`, `.ms33`, `.pi33`, `.su33`, `.te33` | `.article-hero`, `.article-banner`, `.article-banner-bg`, `.article-header-watermark`, `.article-title-col`, `.article-content`, `.article-toc`, `.article-toc-mobile`, `.is-active`, `.article-lead`, `.article-body`, `.article-callout`, `.article-table`, `.article-faq`, `.article-service`, `.article-service-watermark`, `.article-service-price`, `.article-service-actions`, `.article-share`, `.article-share-status`, `.article-footer`, `.article-related`, `.article-related-head` | `pages/article.css` | Modèle d’un article (`17-article-a/propre.css`) ; réutilise `blog.css` et `service.css` |
| `.ca34`, `.hd34`, `.mo34`, `.im34`, `.f-34`, `.pt34`, `.te33`, `.lo34`, `.of34`, `.pl34`, `.in34`, `.bo34`, `.av34`, `.et34`, `.bl34`, `.li34` | `.careers-hero`, `.careers-head`, `.careers-mosaic`, `.careers-photo`, `.careers-watermark`, `.careers-offers`, `.careers-section-head`, `.careers-list`, `.careers-row`, `.careers-row-meta`, `.careers-row-info`, `.careers-row-actions`, `.careers-benefits`, `.careers-steps`, `.careers-process`, `.careers-spontaneous` | `pages/careers.css` | Page Carrières (`18-carrieres/propre.css`) ; réutilise `.blog-filters`, `.blog-count`, `.blog-empty`, `.blog-hidden` de `blog.css` et `.service-drop` (`.g16`) de `service.css` |
| `.oe35`, `.he35`, `.f-35`, `.co35`, `.pa35`, `.tx35`, `.ed35`, `.pl35`, `.pz35`, `.fo35`, `.bl35`, `.in35`, `.l35`, `.la35`, `.cv35`, `.gl35`, `.ok35`, `.er35`, `.ac35`, `.en35`, `.au35` | `.job-hero`, `.job-banner`, `.job-watermark`, `.job-content`, `.job-facts`, `.job-main`, `.job-body`, `.job-benefits`, `.job-pause`, `.job-apply-section`, `.job-apply-box`, `.job-apply-intro`, `.job-field-full`, `.job-cv-label`, `.job-cv-drop`, `.is-dragover`, `.is-selected`, `.job-error`, `.job-consent`, `.job-submit`, `.job-others` | `pages/job-offer.css` | Modèle d’une offre (`19-offre-a/propre.css`) ; réutilise `.article-body` (`article.css`) et `.careers-section-head` (`careers.css`) |
| `.ou25`, `.og25`, `.ch25`, `.fm25`, `.ex25`, `.av25`, `.dg25`, `.gt25`, `.nu25`, `.lq25`, `.wv25`, `.su25`, `.r25`, `.rp25`, `.no25`, `.ty25`, `.gp25`, `.ve25`, `.co25`, `.re25`, `.dt25`, `.ps25`, `.pl25`, `.pg25`, `.ls25`, `.nm25`, `.va25`, `.pt25`, `.pd25`, `.li25`, `.v25`, `.bv25`, `.ca25`, `.go25`, `.sw25`, `.sr25`, `.gl25`, `.et25`, `.ms25`, `.im25`, `.pf25`, `.fe25`, `.tp25`, `.sc25`, `.pr25`, `.h25`, `.et5b`, `.p20`, `.p25`, `.pg20`, `.pi20`, `.ph23`, `.ph25`, `.su25`, `.px25` | `.audit-hero`, `.audit-hero-grid`, `.audit-hero-lead`, `.audit-form`, `.audit-form-bar`, `.audit-examples`, `.audit-hero-note`, `.audit-drop-col`, `.audit-drop`, `.audit-drop--hero`, `.audit-drop--panel`, `.audit-drop-num`, `.audit-drop-liquid`, `.audit-drop-wave`, `.audit-drop-status`, `.audit-report`, `.audit-report-grid`, `.audit-score-card`, `.audit-switch`, `.audit-verdict`, `.audit-counters`, `.audit-reset`, `.audit-detail-card`, `.audit-tabs`, `.audit-tab`, `.audit-mini-drop`, `.audit-mini-fill`, `.audit-list`, `.audit-row-name`, `.audit-row-val`, `.audit-row-pts`, `.audit-report-foot`, `.audit-report-links`, `.audit-views`, `.audit-bento`, `.audit-bento-card`, `.audit-bento-google`, `.audit-serp`, `.audit-serp-site`, `.audit-serp-title`, `.audit-serp-tags`, `.audit-bento-msg`, `.audit-chat`, `.audit-chat-thumb`, `.audit-chat-reply`, `.audit-bento-pdf`, `.audit-sheet`, `.audit-sheet-top`, `.audit-sheet-score`, `.audit-sheet-prio`, `.audit-review`, `.audit-wide-photo`, `.audit-steps`, `.audit-tiers`, `.audit-tiers-grid`, `.audit-square-photo`, `.audit-next-grid`, `.audit-next-dark`, `.audit-next-price`, `.audit-lead-section` | `pages/audit.css` | Page Audit gratuit (`20-audit/propre.css`) ; réutilise `.service-drop`, `.service-head-grid`, `.service-caption`, `.service-next`, `.service-next-grid`, `.service-next-card`, `.service-pills`, `.service-pills-label` (`pages/service.css`) et `.site-lead-*`, `.site-faq`, `.site-breadcrumb`, `.site-motion-toggle` (`components.css`) |
| `.ou26`, `.hd26`, `.sv26`, `.sm26`, `.sc26`, `.sn26`, `.fn26`, `.ad26`, `.nb26`, `.gt24`, `.hr26`, `.mr26`, `.g26`, `.z26`, `.gh26`, `.rl26`, `.k26`, `.bu26`, `.la26`, `.lg26`, `.l26`, `.go26`, `.q26`, `.pr26`, `.ux26`, `.ta26`, `.mb26`, `.mp26`, `.tl20`, `.hr20`, `.tc26`, `.et16`, `.cr26`, `.kp26`, `.ch26`, `.cv26`, `.tr26`, `.ti26`, `.pu26`, `.vh26`, `.ra26`, `.et26`, `.pg26`, `.qt26`, `.ph26`, `.dv26`, `.tp26`, `.tx26`, `.li26`, `.cm26`, `.in26`, `.to26`, `.mt26`, `.dl26`, `.ac26`, `.ma26`, `.nt26`, `.ap26`, `.ca26`, `.ma6x`, `.ur26`, `.tm26`, `.ds26`, `.pz26`, `.br26`, `.x26`, `.xt26`, `.xd26`, `.xp26`, `.h26`, `.u26`, `.tu26`, `.re26` | `.estimate-hero`, `.estimate-head`, `.estimate-services`, `.estimate-grid`, `.estimate-stage`, `.estimate-scene`, `.estimate-frame`, `.estimate-address`, `.estimate-navbar`, `.estimate-big-text`, `.estimate-web-hero`, `.estimate-web-card`, `.estimate-zone-grid`, `.estimate-zone`, `.estimate-zone-ghost`, `.estimate-zone-real`, `.estimate-mini-card`, `.estimate-chat`, `.estimate-zone--lang`, `.estimate-lang`, `.estimate-zone--wide`, `.estimate-seo`, `.estimate-seo-q`, `.estimate-products`, `.estimate-ux-cards`, `.estimate-table`, `.estimate-mobile`, `.estimate-phone-col`, `.estimate-phone`, `.estimate-phone-time`, `.estimate-phone-body`, `.estimate-phone-top`, `.estimate-course`, `.estimate-kpis`, `.estimate-chart`, `.estimate-convo`, `.estimate-tier-card`, `.estimate-card-head`, `.estimate-tier-price`, `.estimate-sr-only`, `.estimate-range`, `.estimate-tier-steps`, `.estimate-pages-card`, `.estimate-qty`, `.estimate-pages-list`, `.estimate-pages-hint`, `.estimate-quote`, `.estimate-quote-top`, `.estimate-tax-toggle`, `.estimate-lines`, `.estimate-included-title`, `.estimate-included-list`, `.estimate-total`, `.estimate-total-amount`, `.estimate-total-meta`, `.estimate-quote-actions`, `.estimate-quote-cta`, `.estimate-pdf-status`, `.estimate-after`, `.estimate-calendar`, `.estimate-plans`, `.estimate-priority-btn`, `.estimate-plans-title`, `.estimate-plan-desc`, `.estimate-pause`, `.estimate-bar`, `.estimate-examples`, `.estimate-example-title`, `.estimate-example-delay`, `.estimate-example-price`, `.estimate-method`, `.estimate-next`, `.estimate-selection-recap` | `pages/estimate.css` | Page Simulateur de budget (`21-simulateur/propre.css`) ; réutilise `.service-head-grid`, `.service-drop`, `.service-next`, `.service-pills` (`pages/service.css`), `.blog-audit-card` (`pages/blog.css`), `.audit-review`, `.audit-wide-photo`, `.audit-steps`, `.audit-faq-watermark`, `.audit-delay--*` (`pages/audit.css`) et `.site-lead-*`, `.site-faq`, `.site-breadcrumb`, `.site-motion-toggle` (`components.css`) |
| `.ou27`, `.f-20`, `.ha27`, `.st27`, `.fl27`, `.z27`, `.ce27`, `.tt27`, `.d7so`, `.ph27`, `.ip27`, `.an27`, `.d7of`, `.ec27`, `.hr27`, `.nm27`, `.na27`, `.bj27`, `.hl27`, `.ho27`, `.ct27`, `.rc27`, `.se27`, `.gt24`, `.bt27`, `.no27`, `.d7vu`, `.tb27`, `.pl27`, `.co27`, `.so27`, `.pz27`, `.te27`, `.re27`, `.cd27`, `.cp16`, `.es27`, `.xx27`, `.dd27`, `.cm27`, `.n` | `.mobile-sim-hero`, `.mobile-sim-watermark`, `.mobile-sim-random`, `.mobile-sim-stage`, `.mobile-sim-options`, `.mobile-sim-zone`, `.mobile-sim-center`, `.mobile-sim-phones`, `.is-dark`, `.mobile-sim-phone`, `.mobile-sim-phone--ios`, `.mobile-sim-phone--android`, `.is-off`, `.mobile-sim-screen`, `.mobile-sim-status`, `.mobile-sim-name`, `.mobile-sim-app`, `.mobile-sim-hello`, `.mobile-sim-offline`, `.mobile-sim-home`, `.mobile-sim-card`, `.mobile-sim-shortcuts`, `.mobile-sim-list`, `.mobile-sim-list-title`, `.mobile-sim-pay`, `.mobile-sim-notif`, `.is-visible`, `.mobile-sim-tabbar`, `.mobile-sim-systems`, `.mobile-sim-colors`, `.mobile-sim-dark`, `.mobile-sim-tools`, `.mobile-sim-try`, `.mobile-sim-cards`, `.mobile-sim-code`, `.mobile-sim-note`, `.mobile-sim-bar`, `.mobile-sim-tax`, `.mobile-sim-delay`, `.mobile-sim-compare`, `.mobile-sim-compare-dark` | `pages/mobile-estimate.css` | Page Simulateur mobile (`22-simulateur-mobile/propre.css`) ; réutilise `service.css`, `blog.css`, `audit.css` et `estimate.css` |
| `.th28`, `.fr28`, `.na28b`, `.dv28`, `.vp28`, `.mk28`, `.tb28`, `.he28`, `.lo28`, `.na28`, `.lg28`, `.bt28`, `.b228`, `.hr28`, `.tx28`, `.t28`, `.p28`, `.bs28`, `.ph28`, `.pi28`, `.sv28`, `.bk28`, `.k28`, `.bo28`, `.s28`, `.ch28`, `.ga28`, `.av28`, `.rd28`, `.cr28`, `.ta28`, `.fq28`, `.as28`, `.ft28`, `.mi28`, `.mh28`, `.mt28`, `.mb28`, `.mp28`, `.np`, `.sn28`, `.ou28`, `.st28`, `.pr28`, `.qu28`, `.qh28`, `.g4`, `.g3`, `.cc28`, `.ca28`, `.cp28`, `.cn28`, `.cx28`, `.c0`, `.c1`, `.qb28`, `.qf28`, `.nf28`, `.rs28`, `.qz28`, `.pz26`, `.d8on`, `.d8ok`, `.d8cu`, `.d8no`, `.d8m*`, `.d8t*`/`.d8s*`, `.d8h*`/`.d8l*`, `.d8d*`, `.i0a`–`.i3a` | `.style-theme`, `.style-frame`, `.style-browser`, `.style-devices`, `.style-viewport`, `.style-site`, `.style-site-top`, `.style-site-header`, `.style-site-logo`, `.style-site-menu`, `.style-site-lang`, `.style-site-btn`, `.style-site-btn-ghost`, `.style-site-hero`, `.style-site-intro`, `.style-site-title`, `.style-site-text`, `.style-site-actions`, `.style-site-photo`, `.style-photo`, `.style-site-services`, `.style-site-block`, `.style-site-block--chat`, `.style-site-inner`, `.style-site-heading`, `.style-site-figures`, `.style-site-gallery`, `.style-site-quote`, `.style-site-booking`, `.style-site-slots`, `.style-site-prices`, `.style-site-faq`, `.style-site-chat`, `.style-site-footer`, `.style-mini`, `.style-mini-brand`, `.style-mini-title`, `.style-mini-btn`, `.style-mini-photo`, `.style-mini--plain`, `.style-snippet`, `.style-hero`, `.style-finder`, `.style-progress`, `.style-step`, `.style-step-head`, `.style-grid--4`, `.style-grid--3`, `.style-grid--compact`, `.style-card`, `.style-card-foot`, `.style-card-name`, `.style-card-state`, `.style-state-off`, `.style-state-on`, `.style-nav`, `.style-result-head`, `.style-name-field`, `.style-recap`, `.style-nav--bar`, `.style-pause`, `.is-on`, `.is-done`, `.is-current`, `[hidden]`, `[data-style-mood]`, `[data-style-character]`, `[data-style-layout]`, `[data-style-device]`, `.style-photo--main[data-style-activity]` | `pages/style-preview.css`, `pages/style.css` | Page Configurateur de style (`23-configurateur/page.html`) ; réutilise `service.css`, `blog.css`, `audit.css` et `estimate.css` |
