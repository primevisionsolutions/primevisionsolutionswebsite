</main>
<?php require_once SRC_PATH.'/Cms/newsletter.php';
$ftLang = pvs_current_lang();
?>
<footer class="ft">
  <?php if (($page ?? '') !== 'newsletter'): ?>
  <div class="wrap ft-news">
    <div class="ft-news-in">
      <div class="ft-news-t">
        <h2 class="nl-h" id="fh-news"><?= e(t('ft.news_h2', 'Restez informé')) ?></h2>
        <p><?= e(t('ft.news_lead', 'Conseils web, e-commerce, automatisation et IA pour votre entreprise : un ou deux e-mails par mois, sans spam.')) ?></p>
      </div>
      <?= nl_form('footer', 'footer') ?>
    </div>
  </div>
  <?php endif; ?>
  <div class="wrap ft-grid">
    <div class="ft-brand">
      <a class="ft-logo" href="/" aria-label="<?= e(SITE) ?>"><picture class="pic-c"><source srcset="/assets/img/logo-full.webp" type="image/webp"><img src="/assets/img/logo-full.png" alt="<?= e(SITE) ?>" width="900" height="495" loading="lazy" decoding="async"></picture></a>
      <p><?= e(t('ft.brand_desc', 'Création de sites internet, applications sur mesure, boutiques en ligne, chatbots IA et maintenance pour les TPE et PME.')) ?></p>
      <?php if (array_filter($social, fn($s) => $s[1] !== '')): ?>
      <ul class="ft-social" aria-label="<?= match ($ftLang) { 'en' => 'Social media', 'it' => 'Social network', default => 'Réseaux sociaux' } ?>">
        <?php foreach ($social as $k => [$label, $url]): if ($url === '') continue; ?>
        <li><a class="ft-s ft-s-<?= e($k) ?>" href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($label) ?>" title="<?= e($label) ?>"><?= social_icon($k) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>

    <nav class="ft-col ft-nav" aria-labelledby="fh-nav">
      <h2 class="ft-h" id="fh-nav"><?= e(t('ft.col_nav', 'Navigation')) ?></h2>
      <ul class="ft-list">
        <li><a href="/"><?= e(t('nav.home', 'Accueil')) ?></a></li>
        <li><a href="/services"><?= e(t('nav.services', 'Services')) ?></a></li>
        <li><a href="/tarifs"><?= e(t('nav.pricing', 'Tarifs')) ?></a></li>
        <li><a href="/simulateur"><?= e(t('ft.link_sim', 'Simulateur de budget')) ?></a></li>
        <li><a href="/audit-gratuit"><?= e(t('ft.link_audit', 'Audit gratuit de site')) ?></a></li>
        <li><a href="/demo-ia"><?= e(t('ft.link_demo', 'Démo Chatbot Métier')) ?></a></li>
        <li><a href="/configurateur-style"><?= e(t('ft.link_style', 'Configurateur de Style')) ?></a></li>
        <li><a href="/simulateur-mobile"><?= e(t('ft.link_mobile_sim', 'Simulateur d’App Mobile')) ?></a></li>
        <li><a href="/realisations"><?= e(t('nav.portfolio', 'Réalisations')) ?></a></li>
        <li><a href="/blog"><?= e(t('nav.blog', 'Blog')) ?></a></li>
        <li><a href="/about"><?= e(t('nav.about', 'À propos')) ?></a></li>
        <li><a href="/contact"><?= e(t('ft.col_contact', 'Contact')) ?></a></li>
        <li><a href="<?= !empty($pubAdm) ? '/admin/index.php' : '/admin' ?>" rel="nofollow"><?= e(!empty($pubAdm) ? t('tb.dashboard', 'Tableau de bord') : t('tb.login', 'Se connecter')) ?></a></li>
      </ul>
    </nav>

    <?php if (!empty($slugs)): ?>
    <nav class="ft-col ft-svc" aria-labelledby="fh-svc">
      <h2 class="ft-h" id="fh-svc"><?= e(t('ft.col_svc', 'Services')) ?></h2>
      <ul class="ft-list">
        <?php foreach ($services as $fk => $fs): if (isset($slugs[$fk])): ?><li><a href="/<?= e($slugs[$fk]) ?>"><?= e($fs[0]) ?></a></li><?php endif; endforeach; ?>
      </ul>
    </nav>
    <?php endif; ?>

    <div class="ft-col ft-contact" aria-labelledby="fh-contact">
      <h2 class="ft-h" id="fh-contact"><?= e(t('ft.col_contact', 'Contact')) ?></h2>
      <address>
        <a class="ft-line" href="https://www.google.com/maps/search/?api=1&amp;query=<?= urlencode(ADDR_STREET.', '.ADDR_CITY) ?>" target="_blank" rel="noopener noreferrer">
          <span class="ft-ico" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M12 21s7-6.1 7-11.5A7 7 0 005 9.5C5 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg></span>
          <span class="ft-txt"><?= e(ADDR_STREET) ?><br><?= e(ADDR_CITY) ?></span>
        </a>
        <a class="ft-line" href="mailto:<?= e(MAIL) ?>">
          <span class="ft-ico" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg></span>
          <span class="ft-txt"><span class="sr"><?= e(t('cnt.f_email', 'E-mail')) ?> : </span><?= e(MAIL) ?></span>
        </a>
        <?php if (PHONE !== ''): ?>
        <a class="ft-line" href="tel:<?= e(preg_replace('/[^+\d]/', '', PHONE)) ?>">
          <span class="ft-ico" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/></svg></span>
          <span class="ft-txt"><span class="sr"><?= e(t('cnt.f_phone', 'Téléphone')) ?> : </span><?= e(PHONE) ?></span>
        </a>
        <?php endif; ?>
      </address>
      <a class="ft-cta" href="/contact"><span><?= e(t('nav.cta', 'Demander un devis')) ?></span><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
    </div>
  </div>

  <div class="ft-bar">
    <div class="wrap ft-bar-in">
      <p>© <?= date('Y') ?> <?= e(SITE) ?>. <?= e(t('ft.rights', 'Tous droits réservés.')) ?></p>
      <nav class="ft-legal" aria-label="<?= match ($ftLang) { 'en' => 'Legal information', 'it' => 'Informazioni legali', default => 'Informations légales' } ?>"><a href="/mentions-legales"><?= e(t('ft.legal', 'Mentions légales')) ?></a><a href="/confidentialite"><?= e(t('ft.privacy', 'Politique de confidentialité')) ?></a><button type="button" class="ft-link" data-cookie-settings><?= e(t('ft.cookies', 'Informations cookies')) ?></button></nav>
      <a class="ft-top" href="#main" aria-label="<?= match ($ftLang) { 'en' => 'Back to top', 'it' => 'Torna su', default => 'Haut de page' } ?>"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 19V5M6 11l6-6 6 6"/></svg></a>
    </div>
  </div>
</footer>
<?php
$curPage = $page ?? '';
$showAuditFab = ($curPage !== 'audit-gratuit');
$showSimFab   = ($curPage !== 'simulateur');
if ($showAuditFab || $showSimFab):
?>
<div class="pvs-fab-dock<?= $curPage === 'simulateur' ? ' is-above-simbar' : '' ?>" data-sim-fab role="region" aria-label="<?= match ($ftLang) { 'en' => 'Free interactive tools', 'it' => 'Strumenti interattivi gratuiti', default => 'Outils interactifs gratuits' } ?>">
  <?php if ($showAuditFab): ?>
  <a class="pvs-sim-fab pvs-sim-fab--audit" href="/audit-gratuit" aria-label="<?= e(t('fab.audit_title', 'Audit gratuit de site')) ?>">
    <span class="pvs-sim-fab-rim" aria-hidden="true"></span>
    <span class="pvs-sim-fab-ic" aria-hidden="true">
      <svg viewBox="0 0 24 24" focusable="false"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><path d="M12 3v3M21 12h-3M12 21v-3M3 12h3"/></svg>
    </span>
    <span class="pvs-sim-fab-txt">
      <strong><?= e(t('fab.audit_title', 'Audit gratuit de site')) ?></strong>
      <small><?= e(t('fab.audit_sub', 'Score /100, SEO & PDF')) ?></small>
    </span>
    <span class="pvs-sim-fab-arr" aria-hidden="true">
      <svg viewBox="0 0 24 24" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
    </span>
  </a>
  <?php endif; ?>
  <?php if ($showSimFab): ?>
  <a class="pvs-sim-fab pvs-sim-fab--sim" href="/simulateur" aria-label="<?= e(t('fab.sim_title', 'Simuler mon budget')) ?>">
    <span class="pvs-sim-fab-rim" aria-hidden="true"></span>
    <span class="pvs-sim-fab-ic" aria-hidden="true">
      <svg viewBox="0 0 24 24" focusable="false"><rect x="4" y="3" width="16" height="18" rx="3"/><path d="M8 7h8M8 12h2M14 12h2M8 16h2M14 16h2"/></svg>
    </span>
    <span class="pvs-sim-fab-txt">
      <strong><?= e(t('fab.sim_title', 'Simuler mon budget')) ?></strong>
      <small><?= e(t('fab.sim_sub', 'Temps réel & PDF gratuit')) ?></small>
    </span>
    <span class="pvs-sim-fab-arr" aria-hidden="true">
      <svg viewBox="0 0 24 24" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
    </span>
  </a>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php include __DIR__.'/chatbot-widget.php'; ?>
<?php include __DIR__.'/cookies.php'; ?>
<script src="/assets/js/consent.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/consent.js') ?>" defer></script>
<script src="/assets/js/newsletter.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/newsletter.js') ?>" defer></script>
<script src="/assets/js/main.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/main.js') ?>" defer></script>
<?php if (!empty($extraJs) && is_array($extraJs)): foreach (array_values(array_unique($extraJs)) as $jsRel): $jsDisk = PUBLIC_PATH.$jsRel; if (!is_file($jsDisk)) continue; ?>
<script src="<?= e($jsRel) ?>?v=<?= filemtime($jsDisk) ?>" defer></script>
<?php endforeach; endif; ?>
</body></html>
