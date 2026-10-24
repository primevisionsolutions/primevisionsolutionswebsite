</main>
<footer class="foot">
  <div class="wrap foot-grid">
    <div class="foot-brand">
      <picture><source srcset="/assets/img/logo-full-dark.png" media="(prefers-color-scheme: dark)"><img class="flogo" src="/assets/img/logo-full.png" alt="<?= e(SITE) ?>" width="900" height="495" loading="lazy"></picture>
      <p>Sites web, applications, boutiques en ligne et assistants IA pour les TPE et PME.</p>
      <?php if (array_filter($social, fn($s) => $s[1] !== '')): ?>
      <ul class="foot-social" aria-label="Réseaux sociaux">
        <?php foreach ($social as $k => [$label, $url]): if ($url === '') continue; ?>
        <li><a href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($label) ?> (nouvel onglet)" title="<?= e($label) ?>"><?= social_icon($k) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>

    <nav class="foot-col" aria-labelledby="fh-nav">
      <h2 class="foot-h" id="fh-nav">Navigation</h2>
      <a href="/">Accueil</a><a href="/services">Services</a><a href="/tarifs">Tarifs</a><a href="/realisations">Réalisations</a><a href="/blog">Blog</a><a href="/about">À propos</a><a href="/contact">Contact</a>
    </nav>

    <?php if (!empty($slugs)): ?>
    <nav class="foot-col" aria-labelledby="fh-svc">
      <h2 class="foot-h" id="fh-svc">Services</h2>
      <?php foreach ($services as $fk => $fs): if (isset($slugs[$fk])): ?><a href="/<?= e($slugs[$fk]) ?>"><?= e($fs[0]) ?></a><?php endif; endforeach; ?>
    </nav>
    <?php endif; ?>

    <div class="foot-col" aria-labelledby="fh-contact">
      <h2 class="foot-h" id="fh-contact">Contact</h2>
      <address>
        <span class="foot-line"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 21s7-6.1 7-11.5A7 7 0 005 9.5C5 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg><span><?= e(ADDR_STREET) ?><br><?= e(ADDR_CITY) ?></span></span>
        <a class="foot-line" href="mailto:<?= e(MAIL) ?>"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg><span><?= e(MAIL) ?></span></a>
        <?php if (PHONE !== ''): ?><a class="foot-line" href="tel:<?= e(preg_replace('/[^+\d]/', '', PHONE)) ?>"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/></svg><span><?= e(PHONE) ?></span></a><?php endif; ?>
      </address>
    </div>
  </div>

  <div class="foot-bar">
    <div class="wrap foot-bar-in">
      <p>© <?= date('Y') ?> <?= e(SITE) ?>. Tous droits réservés.</p>
      <nav aria-label="Informations légales"><a href="/mentions-legales">Mentions légales</a><a href="/confidentialite">Politique de confidentialité</a><button type="button" class="foot-link" data-cookie-settings>Gérer les cookies</button></nav>
    </div>
  </div>
</footer>
<?php include __DIR__.'/chatbot-widget.php'; ?>
<?php include __DIR__.'/cookies.php'; ?>
<script src="/assets/js/consent.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/consent.js') ?>" defer></script>
<script src="/assets/js/main.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/main.js') ?>" defer></script>
</body></html>
