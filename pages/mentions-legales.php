<?php
$page  = 'legal';
$title = t('leg.seo.title', 'Mentions légales | Prime Vision');
$desc  = t('leg.seo.desc', 'Consultez les mentions légales de Prime Vision Solutions : éditeur du site (SIRET, TVA, siège social à Paris), hébergement IONOS et conditions d’utilisation.');
$legLang = pvs_current_lang();
include TEMPLATES_PATH.'/header.php';
?>
<section class="band dark center" style="padding-bottom:3.5rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
  <div class="wrap" style="position:relative">
    <p class="rz-kicker" data-r style="justify-content:center"><?= e(t('leg.kicker')) ?></p>
    <h1 class="post-h1" data-r style="--i:1"><?= e(t('leg.h1')) ?></h1>
    <p class="lead" data-r style="--i:2"><?= e(t('leg.lead')) ?></p>
    <p class="post-meta center-meta" data-r style="--i:3"><span><time datetime="2026-10-20"><?= e(blog_date('2026-10-20')) ?></time></span></p>
  </div>
</section>

<section class="band" style="padding-top:clamp(2.5rem,5vw,4rem)">
  <div class="wrap prose" style="max-width:820px">
    <nav class="crumbs" aria-label="<?= match ($legLang) { 'en' => 'Breadcrumb', 'it' => 'Percorso di navigazione', default => 'Fil d’Ariane' } ?>" style="max-width:none"><a href="/"><?= e(t('nav.home', 'Accueil')) ?></a> <span aria-hidden="true">/</span> <span aria-current="page"><?= e(t('leg.h1', 'Mentions légales')) ?></span></nav>
    <?php if ($legLang === 'en'): ?>
    <article>
      <section>
        <h2>1. Website Publisher</h2>
        <p>The website <strong>primevisionsolutions.fr</strong> is published and operated by <strong>PRIME VISION SOLUTIONS</strong>.</p>
        <dl>
          <?php if (LEGAL_FORM !== ''): ?><dt>Legal form</dt><dd><?= e(LEGAL_FORM) ?></dd><?php endif; ?>
          <?php if (LEGAL_CAPITAL !== ''): ?><dt>Share capital</dt><dd><?= e(LEGAL_CAPITAL) ?></dd><?php endif; ?>
          <?php if (LEGAL_RCS !== ''): ?><dt>Trade register</dt><dd><?= e(LEGAL_RCS) ?></dd><?php endif; ?>
          <?php if (LEGAL_PUBLISHER !== ''): ?><dt>Publication director</dt><dd><?= e(LEGAL_PUBLISHER) ?></dd><?php endif; ?>
          <dt>Registered office</dt><dd><?= e(ADDR_STREET.', '.ADDR_CITY) ?></dd>
          <dt>SIRET registration number</dt><dd>13049327300010</dd>
          <dt>EU VAT number</dt><dd>FR53130493273</dd>
          <dt>Contact</dt><dd><a href="mailto:<?= e(MAIL) ?>"><?= e(MAIL) ?></a></dd>
        </dl>
      </section>
      <section>
        <h2>2. Hosting Provider</h2>
        <p>This website is hosted by <strong>IONOS SARL</strong>, 7 place de la Gare, 57200 Sarreguemines, France.</p>
        <p>Phone: <a href="tel:+33970808911">+33 (0)9 70 80 89 11</a> · Website: <a href="https://www.ionos.fr/" target="_blank" rel="noopener noreferrer">www.ionos.fr</a></p>
      </section>
      <section>
        <h2>3. Intellectual Property</h2>
        <p>All content published on this website (copy, illustrations, graphic elements, logos, interactive tools and technical components) is protected under applicable intellectual property laws. Any unauthorized reproduction, distribution or commercial use of protected material is strictly prohibited except as permitted by law or with prior written consent from the rights holders.</p>
      </section>
      <section>
        <h2>4. Information &amp; Liability</h2>
        <p>PRIME VISION SOLUTIONS strives to keep all information on this website accurate and up to date. Published content and starting prices are provided for informational purposes only and remain subject to change without notice. Access to the website may occasionally be interrupted for maintenance. Nothing on this page excludes any liability that cannot lawfully be excluded under applicable law.</p>
      </section>
      <section>
        <h2>5. External Links</h2>
        <p>Hyperlinks on this website may point to third-party websites whose content and privacy practices remain the sole responsibility of their respective publishers.</p>
      </section>
      <section>
        <h2>6. Personal Data &amp; Cookies</h2>
        <p>To learn how personal data is processed on this website and how to exercise your GDPR rights, please read our <a href="/confidentialite">Privacy Policy</a>.</p>
      </section>
      <section>
        <h2>7. Governing Law</h2>
        <p>These legal notices are governed by French law, subject to any mandatory consumer or data-protection provisions applicable in your jurisdiction.</p>
      </section>
      <section>
        <h2>8. Contact</h2>
        <p>For any question regarding these legal notices: <a href="mailto:<?= e(MAIL) ?>"><?= e(MAIL) ?></a>.</p>
      </section>
    </article>
    <?php elseif ($legLang === 'it'): ?>
    <article>
      <section>
        <h2>1. Editore del sito</h2>
        <p>Il sito <strong>primevisionsolutions.fr</strong> è edito e gestito da <strong>PRIME VISION SOLUTIONS</strong>.</p>
        <dl>
          <?php if (LEGAL_FORM !== ''): ?><dt>Forma giuridica</dt><dd><?= e(LEGAL_FORM) ?></dd><?php endif; ?>
          <?php if (LEGAL_CAPITAL !== ''): ?><dt>Capitale sociale</dt><dd><?= e(LEGAL_CAPITAL) ?></dd><?php endif; ?>
          <?php if (LEGAL_RCS !== ''): ?><dt>Registro delle imprese</dt><dd><?= e(LEGAL_RCS) ?></dd><?php endif; ?>
          <?php if (LEGAL_PUBLISHER !== ''): ?><dt>Direttore della pubblicazione</dt><dd><?= e(LEGAL_PUBLISHER) ?></dd><?php endif; ?>
          <dt>Sede legale</dt><dd><?= e(ADDR_STREET.', '.ADDR_CITY) ?></dd>
          <dt>Numero SIRET</dt><dd>13049327300010</dd>
          <dt>Partita IVA intracomunitaria</dt><dd>FR53130493273</dd>
          <dt>Contatto</dt><dd><a href="mailto:<?= e(MAIL) ?>"><?= e(MAIL) ?></a></dd>
        </dl>
      </section>
      <section>
        <h2>2. Hosting</h2>
        <p>Il sito è ospitato da <strong>IONOS SARL</strong>, 7 place de la Gare, 57200 Sarreguemines, Francia.</p>
        <p>Telefono: <a href="tel:+33970808911">+33 (0)9 70 80 89 11</a> · Sito: <a href="https://www.ionos.fr/" target="_blank" rel="noopener noreferrer">www.ionos.fr</a></p>
      </section>
      <section>
        <h2>3. Proprietà intellettuale</h2>
        <p>I contenuti pubblicati sul sito (testi, illustrazioni, elementi grafici, loghi, strumenti interattivi e componenti tecnici) sono protetti dalle norme vigenti in materia di proprietà intellettuale. Qualsiasi riproduzione, diffusione o utilizzo non autorizzato degli elementi protetti è vietato, salvo eccezioni previste dalla legge o autorizzazione scritta dei titolari dei diritti.</p>
      </section>
      <section>
        <h2>4. Informazioni e responsabilità</h2>
        <p>PRIME VISION SOLUTIONS si impegna a fornire informazioni esatte e aggiornate. I contenuti e i prezzi indicativi pubblicati hanno valore informativo e possono variare senza preavviso. L’accesso al sito può essere temporaneamente sospeso, in particolare per operazioni di manutenzione. Nessuna disposizione di questa pagina esclude responsabilità che non possano essere legalmente escluse.</p>
      </section>
      <section>
        <h2>5. Collegamenti esterni</h2>
        <p>Il sito può contenere collegamenti verso siti di terze parti, i cui contenuti e pratiche ricadono sotto l’esclusiva responsabilità dei rispettivi editori.</p>
      </section>
      <section>
        <h2>6. Dati personali e cookie</h2>
        <p>Per conoscere le modalità di trattamento dei dati personali su questo sito e come esercitare i tuoi diritti GDPR, consulta la nostra <a href="/confidentialite">Informativa sulla privacy</a>.</p>
      </section>
      <section>
        <h2>7. Legge applicabile</h2>
        <p>Le presenti note legali sono regolate dal diritto francese, fatte salve le disposizioni imperative in materia di tutela dei consumatori o protezione dei dati eventualmente applicabili nella tua giurisdizione.</p>
      </section>
      <section>
        <h2>8. Contatto</h2>
        <p>Per qualsiasi domanda relativa alle presenti note legali: <a href="mailto:<?= e(MAIL) ?>"><?= e(MAIL) ?></a>.</p>
      </section>
    </article>
    <?php else: ?>
    <article>
      <section>
        <h2>1. Éditeur du site</h2>
        <p>Le site <strong>primevisionsolutions.fr</strong> est exploité par <strong>PRIME VISION SOLUTIONS</strong>.</p>
        <dl>
          <?php if (LEGAL_FORM !== ''): ?><dt>Forme juridique</dt><dd><?= e(LEGAL_FORM) ?></dd><?php endif; ?>
          <?php if (LEGAL_CAPITAL !== ''): ?><dt>Capital social</dt><dd><?= e(LEGAL_CAPITAL) ?></dd><?php endif; ?>
          <?php if (LEGAL_RCS !== ''): ?><dt>Immatriculation</dt><dd><?= e(LEGAL_RCS) ?></dd><?php endif; ?>
          <?php if (LEGAL_PUBLISHER !== ''): ?><dt>Directeur de la publication</dt><dd><?= e(LEGAL_PUBLISHER) ?></dd><?php endif; ?>
          <dt>Siège social</dt><dd><?= e(ADDR_STREET.', '.ADDR_CITY) ?></dd>
          <dt>SIRET</dt><dd>13049327300010</dd>
          <dt>Numéro de TVA intracommunautaire</dt><dd>FR53130493273</dd>
          <dt>Contact</dt><dd><a href="mailto:<?= e(MAIL) ?>"><?= e(MAIL) ?></a></dd>
        </dl>
      </section>
      <section>
        <h2>2. Hébergement</h2>
        <p>Le site est hébergé par <strong>IONOS SARL</strong>, 7 place de la Gare, 57200 Sarreguemines, France.</p>
        <p>Téléphone : <a href="tel:+33970808911">09 70 80 89 11</a> · Site : <a href="https://www.ionos.fr/" target="_blank" rel="noopener noreferrer">www.ionos.fr</a></p>
      </section>
      <section>
        <h2>3. Propriété intellectuelle</h2>
        <p>Les contenus du site (textes, illustrations, éléments graphiques, logos et éléments techniques) sont protégés par les règles applicables à la propriété intellectuelle. Toute reproduction ou exploitation non autorisée des éléments protégés est interdite, sauf exceptions prévues par la loi ou autorisation des titulaires des droits.</p>
      </section>
      <section>
        <h2>4. Informations et responsabilité</h2>
        <p>PRIME VISION SOLUTIONS s’efforce de fournir des informations exactes et à jour. Ces informations sont données à titre indicatif et peuvent évoluer. Le site peut être temporairement indisponible, notamment pour maintenance. Aucune disposition de cette page n’exclut une responsabilité qui ne peut légalement être exclue.</p>
      </section>
      <section>
        <h2>5. Liens externes</h2>
        <p>Des liens peuvent renvoyer vers des sites tiers, dont les contenus et pratiques relèvent de leurs propres éditeurs.</p>
      </section>
      <section>
        <h2>6. Données personnelles et cookies</h2>
        <p>Pour comprendre les traitements de données personnelles réalisés dans le cadre du site et vos droits, consultez notre <a href="/confidentialite">politique de confidentialité</a>.</p>
      </section>
      <section>
        <h2>7. Droit applicable</h2>
        <p>Les présentes mentions légales sont régies par le droit français, sous réserve des dispositions impératives applicables.</p>
      </section>
      <section>
        <h2>8. Contact</h2>
        <p>Pour toute question : <a href="mailto:<?= e(MAIL) ?>"><?= e(MAIL) ?></a>.</p>
      </section>
    </article>
    <?php endif; ?>
  </div>
</section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
