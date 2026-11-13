<?php
$page  = 'services';
$title = t('svc.seo.title');
$desc  = t('svc.seo.desc');
$extraCss = ['/assets/css/services.css'];
$svcLang = pvs_current_lang();

$det = match ($svcLang) {
  'en' => [
    'web' => [
      'globe',
      'A professional website engineered to generate qualified inquiries',
      'Custom mobile-first business website design for SMBs',
      'Your current website looks dated, loads slowly, is hard to read on smartphones — or does not exist yet: prospective clients struggle to find you on Google and hesitate to get in touch.',
      ['Bespoke mobile-first design aligned with your brand', 'Copywriting co-crafted with you around real buyer questions', 'Complete technical & semantic SEO foundation (headings, speed, schema, XML sitemap)', 'Qualified contact form and privacy-friendly analytics'],
      ['Tradesperson, retailer or professional practice looking to be found and contacted effortlessly', 'Architecture studio, engineering firm or renovation contractor showcasing flagship projects', 'Growing SMB whose aging brochure website needs a fast, clean redesign'],
    ],
    'app' => [
      'bolt',
      'A custom web application that replaces spreadsheets and duplicate entry',
      'Custom business web application interface and operational dashboard',
      'Your client files, quotes, job sites or schedules are scattered across spreadsheets and emails: data is entered twice, versions drift apart and tracking operations wastes hours.',
      ['Business software tailored to your exact workflows', 'Secure accounts with role-based permissions per team profile', 'Real-time operational dashboards for clear KPI visibility', 'API integrations with your existing tools to eliminate double data entry'],
      ['Project, engineering or job-site tracking with full audit history', 'Secure client portal for sharing documents, quotes and live status', 'Internal operations hub centralizing sales inquiries and fulfillment'],
    ],
    'mobile' => [
      'smartphone',
      'A smooth iOS, Android or cross-platform mobile app in every pocket',
      'Cross-platform iOS and Android mobile application published on the stores',
      'Your customers expect to book, order or track their files in one tap on their smartphone — or your field teams operate in low-connectivity zones where a browser tab falls short.',
      ['Single cross-platform codebase (Flutter / React Native) or native Swift / Kotlin', 'Targeted push notifications, biometrics, camera/QR scanner, GPS and mobile wallets', 'Encrypted offline-first mode with automatic background sync once back online', 'Secure REST API, web back-office and guided App Store & Google Play release'],
      ['Customer booking, loyalty, click & collect or live tracking mobile app', 'Offline-capable field app for technicians, site inspections, audits or deliveries', 'Budget-controlled iOS & Android SaaS MVP launch'],
    ],
    'data' => [
      'database',
      'Data Analytics, Integration & Engineering (BI, ETL & Data Science)',
      'Data engineering platform, ETL pipelines, Business Intelligence and Data Science',
      'Your core metrics are fragmented across your CRM, invoicing tool, online store and dozens of manually edited Excel sheets: consolidating margins or forecasting inventory takes hours.',
      ['Automated ETL / API data pipelines connected to all your business software', 'Clean, GDPR-compliant centralized SQL/Cloud Data Warehouse', 'Real-time executive BI dashboards with automated anomaly alerts', 'Data Science & Machine Learning models (sales/stock forecasting, lead scoring, churn)'],
      ['Executives & CFOs steering margins, cash flow and customer acquisition live', 'E-commerce, wholesale or logistics teams unifying stock, orders, ERP and carriers', 'Companies leveraging historical data to forecast demand or score opportunities'],
    ],
    'ai' => [
      'spark',
      'AI chatbots and business automations that free up hours every week',
      'Conversational AI assistant and automated business workflows',
      'Your team answers the same repetitive questions every day and manually copies details between web forms, inboxes and internal tools.',
      ['Instant 24/7 answers grounded strictly in your verified company content', 'Automated quote pre-qualification and appointment booking on your website', 'Seamless handoff to a human teammate whenever nuance is required', 'Cross-app administrative workflow automation with smart alerts'],
      ['Service company or agency fielding constant inquiries about scope, timelines and pricing', 'Appointment-driven practice qualifying leads outside office hours', 'SMB synchronizing website forms, CRM, email and invoicing with zero re-typing'],
    ],
    'maint' => [
      'shield',
      'DevOps deployment, security hardening and ongoing maintenance',
      'Technical monitoring, automated backups and website maintenance',
      'Left unattended, any website or web app quickly becomes vulnerable to security flaws, slowdowns, silent broken forms or data loss.',
      ['Scheduled security patches and runtime updates', 'Automated off-site backups with verified restore drills', '24/7 uptime monitoring and zero-downtime DevOps deployments', 'Monthly content or feature update hours included — with no lock-in contract'],
      ['Taking over maintenance of an existing website built by us or another provider', 'SMB without an in-house technical team seeking complete peace of mind', 'Growing business evolving its pages and features every month on a predictable budget'],
    ],
  ],
  'it' => [
    'web' => [
      'globe',
      'Un sito web professionale progettato per generare richieste qualificate',
      'Realizzazione di un sito web aziendale mobile-first su misura per PMI',
      'Il tuo sito attuale è datato, lento, poco leggibile da smartphone — oppure non esiste ancora: i potenziali clienti faticano a trovarti su Google ed esitano a contattarti.',
      ['Design mobile-first su misura allineato alla tua identità', 'Testi redatti insieme a te attorno alle vere domande dei clienti', 'Fondamenta SEO tecniche e semantiche complete (titoli, velocità, Schema.org, sitemap XML)', 'Modulo di contatto qualificato e statistiche conformi al GDPR'],
      ['Artigiano, commerciante o studio professionale che vuole essere trovato e contattato con facilità', 'Studio di architettura, società di ingegneria o impresa di ristrutturazione che valorizza il proprio portfolio', 'PMI in crescita il cui sito vetrina datato richiede un restyling rapido e pulito'],
    ],
    'app' => [
      'bolt',
      'Un’applicazione web su misura che sostituisce fogli Excel e doppi inserimenti',
      'Interfaccia di applicazione web gestionale e dashboard operativa su misura',
      'Pratiche clienti, preventivi, cantieri o pianificazioni sono sparsi tra fogli Excel ed email: i dati vengono inseriti due volte, le versioni divergono e il controllo operativo fa perdere ore.',
      ['Software gestionale cucito esattamente sui tuoi flussi reali', 'Account protetti e permessi granulari per ogni profilo utente', 'Dashboard operative in tempo reale per monitorare subito i KPI', 'Integrazioni API con i tuoi strumenti attuali per eliminare il doppio inserimento'],
      ['Monitoraggio commesse, pratiche tecniche o cantieri con storico completo', 'Portale clienti protetto per condividere documenti, preventivi e stato lavori', 'Piattaforma interna che centralizza richieste commerciali e operatività'],
    ],
    'mobile' => [
      'smartphone',
      'Un’app mobile iOS, Android o cross-platform fluida sempre in tasca',
      'Sviluppo di applicazione mobile iOS e Android cross-platform pubblicata sugli store',
      'I tuoi clienti vogliono prenotare, ordinare o seguire le proprie pratiche con un tocco sullo smartphone — oppure le tue squadre sul campo operano in zone con poca rete dove il browser non basta.',
      ['Base codice unica cross-platform (Flutter / React Native) o nativa Swift / Kotlin', 'Notifiche push mirate, biometria, fotocamera/scanner QR, GPS e pagamenti mobile', 'Modalità offline cifrata con sincronizzazione automatica appena torna la rete', 'API REST sicura, back-office web e pubblicazione assistita su App Store e Google Play'],
      ['App clienti per prenotazioni, fedeltà, click & collect o tracking ordini live', 'Strumento mobile offline per tecnici, cantieri, ispezioni o consegne', 'Lancio di un prodotto SaaS mobile (MVP iOS & Android) a budget controllato'],
    ],
    'data' => [
      'database',
      'Analisi, Integrazione e Ingegneria dei Dati (BI, ETL & Data Science)',
      'Piattaforma di data engineering, pipeline ETL, Business Intelligence e Data Science',
      'I numeri chiave della tua azienda sono frammentati tra CRM, fatturazione, e-commerce e decine di file Excel rielaborati a mano: consolidare i margini o prevedere le scorte richiede ore.',
      ['Pipeline dati automatizzate (ETL / API) collegate a tutti i tuoi software aziendali', 'Data Warehouse SQL/Cloud centralizzato, pulito e conforme al GDPR', 'Dashboard direzionali BI in tempo reale con avvisi automatici sulle anomalie', 'Modelli di Data Science & Machine Learning (previsione vendite/scorte, lead scoring, churn)'],
      ['Imprenditori e CFO che guidano margini, flussi di cassa e acquisizione clienti in tempo reale', 'Team e-commerce, distribuzione o logistica che unificano stock, ordini, ERP e corrieri', 'Aziende che valorizzano lo storico dati per prevedere la domanda o classificare le opportunità'],
    ],
    'ai' => [
      'spark',
      'Chatbot IA e automazioni operative che liberano ore ogni settimana',
      'Assistente conversazionale IA e automazione dei flussi aziendali',
      'Il tuo team risponde ogni giorno alle stesse domande ricorrenti e ricopia manualmente informazioni tra moduli web, caselle email e gestionali interni.',
      ['Risposte immediate 24/7 basate esclusivamente sui tuoi contenuti aziendali verificati', 'Pre-qualificazione automatica dei preventivi e presa appuntamenti sul tuo sito', 'Passaggio fluido a un collaboratore umano ogni volta che serve competenza diretta', 'Automazione amministrativa tra le tue applicazioni con avvisi intelligenti'],
      ['Azienda di servizi o studio contattato di continuo su prestazioni, tempistiche e prezzi', 'Attività su appuntamento che vuole qualificare i contatti anche fuori orario', 'PMI che sincronizza moduli sito, CRM, email e fatturazione senza ricopiare nulla'],
    ],
    'maint' => [
      'shield',
      'Deploy DevOps, messa in sicurezza e manutenzione continua dei tuoi strumenti',
      'Monitoraggio tecnico, backup automatici e manutenzione siti web',
      'Lasciato senza controllo, qualsiasi sito o applicativo diventa presto esposto a falle di sicurezza, rallentamenti, moduli silenziosamente bloccati o perdita di dati.',
      ['Aggiornamenti programmati di sicurezza e ambiente server', 'Backup automatici esternalizzati con procedure di ripristino verificate', 'Monitoraggio disponibilità 24/7 e rilasci DevOps senza interruzioni', 'Ore mensili di modifiche ed evoluzioni incluse — senza vincolo minimo di durata'],
      ['Presa in carico della manutenzione di un sito sviluppato da noi o da terzi', 'PMI senza reparto IT interno che desidera totale tranquillità operativa', 'Azienda che evolve regolarmente pagine e funzionalità con budget prevedibile'],
    ],
  ],
  default => [
    'web' => [
      'globe',
      'Un site internet professionnel qui vous apporte des demandes de contact',
      'Création d’un site internet professionnel et services web PME adaptés aux mobiles',
      'Votre site actuel est daté, lent, peu lisible sur smartphone — ou vous n’en avez pas encore : vos futurs clients peinent à vous trouver sur Google et hésitent à vous contacter.',
      ['Design sur mesure pensé d’abord pour le mobile', 'Textes rédigés avec vous, orientés vers les attentes de vos clients', 'Socle SEO complet (structure sémantique, balises, vitesse, plan du site)', 'Formulaire de contact qualifié et statistiques de fréquentation'],
      ['Artisan, commerçant ou cabinet libéral souhaitant être trouvé et contacté facilement', 'Cabinet d’architecte, bureau d’études ou agence de rénovation valorisant ses réalisations', 'PME dont le site vitrine vieillissant nécessite une refonte rapide et propre'],
    ],
    'app' => [
      'bolt',
      'Une application web sur mesure qui remplace tableurs et ressaisies',
      'Interface d’application web métier et tableau de bord sur mesure',
      'Vos dossiers, chiffrages, chantiers ou plannings sont éparpillés entre tableurs et e-mails : les informations sont ressaisies, les versions divergent et le suivi global fait perdre un temps précieux.',
      ['Un logiciel métier calqué sur vos processus réels', 'Comptes sécurisés et gestion des rôles par profil utilisateur', 'Tableaux de bord clairs pour piloter vos indicateurs en direct', 'Connexions API avec vos outils existants pour supprimer la double saisie'],
      ['Suivi de dossiers, d’études techniques ou de chantiers avec historique complet', 'Portail client sécurisé pour partager documents, devis et avancement', 'Outil interne centralisant demandes commerciales et opérations'],
    ],
    'mobile' => [
      'smartphone',
      'Une application mobile iOS, Android ou cross-plateforme fluide dans la poche',
      'Développement d’application mobile iOS et Android cross-plateforme publiée sur les stores',
      'Vos clients veulent réserver, commander ou suivre leurs dossiers sur smartphone en un geste, ou vos équipes terrain travaillent dans des zones sans réseau où un simple site web ne suffit plus.',
      ['Socle unique cross-plateforme (Flutter / React Native) ou natif Swift / Kotlin', 'Notifications push ciblées, biométrie, caméra/QR code, GPS et paiement mobile', 'Mode hors-ligne chiffré avec synchronisation automatique dès retour du réseau', 'API sécurisée, back-office web et publication App Store & Google Play accompagnée'],
      ['Application client de réservation, fidélité, click & collect ou suivi en temps réel', 'Outil mobile terrain (interventions, chantiers, audits, livraisons) fonctionnant hors connexion', 'Lancement d’un produit SaaS mobile (MVP iOS & Android) à budget maîtrisé'],
    ],
    'data' => [
      'database',
      'Analyse, intégration et ingénierie des données (BI, ETL & Data Science)',
      'Plateforme d’ingénierie des données, pipelines ETL, Business Intelligence et Data Science',
      'Vos chiffres clés sont dispersés entre votre CRM, votre facturation, votre boutique et des dizaines de fichiers Excel retraités manuellement : consolider votre marge ou anticiper vos stocks prend des heures.',
      ['Pipelines d’intégration automatisés (ETL / API) connectés à tous vos logiciels', 'Entrepôt de données centralisé (Data Warehouse SQL/Cloud), propre et conforme RGPD', 'Tableaux de bord décisionnels (BI) en temps réel avec alertes d’anomalies', 'Modèles de Data Science & Machine Learning (prévision des ventes/stocks, scoring, churn)'],
      ['Direction & DAF souhaitant piloter marge, trésorerie et acquisition commerciale en direct', 'E-commerce, négoce ou logistique unifiant stocks, commandes, ERP et transporteurs', 'Entreprise exploitant son historique pour prédire la demande ou scorer ses opportunités'],
    ],
    'ai' => [
      'spark',
      'Un chatbot IA et des automatisations métiers qui libèrent du temps',
      'Assistant conversationnel IA et automatisation de flux métiers',
      'Vos équipes répondent chaque jour aux mêmes questions récurrentes et recopient manuellement des informations entre formulaires, boîtes mail et logiciels internes.',
      ['Réponses instantanées 24h/24 basées uniquement sur vos contenus validés', 'Qualification des demandes de devis et prise de rendez-vous sur votre site', 'Passage de relais fluide à un collaborateur humain dès que le sujet l’exige', 'Automatisation des tâches administratives entre vos applications avec alertes'],
      ['Entreprise de services ou agence sollicitée en continu sur ses prestations, délais et tarifs', 'Activité fonctionnant sur rendez-vous souhaitant qualifier ses contacts hors horaires d’ouverture', 'PME voulant synchroniser site web, CRM, messagerie et facturation sans ressaisie'],
    ],
    'maint' => [
      'shield',
      'Déploiement DevOps, sécurité et maintenance continue de vos outils',
      'Supervision technique, sauvegardes et maintenance de site web',
      'Un site ou une application laissé sans surveillance s’expose vite aux failles de sécurité, aux ralentissements, aux pannes silencieuses de formulaire ou aux pertes de données.',
      ['Mises à jour régulières de sécurité et d’environnement', 'Sauvegardes automatisées avec procédure de restauration vérifiée', 'Surveillance de disponibilité continue et déploiements maîtrisés (DevOps)', 'Heures de modifications mensuelles selon le forfait, sans durée minimale imposée'],
      ['Reprise en maintenance d’un site créé par nous ou par un autre prestataire', 'TPE ou PME sans équipe technique interne souhaitant une tranquillité complète', 'Entreprise faisant évoluer régulièrement ses pages et fonctionnalités à budget maîtrisé'],
    ],
  ],
};

$labels = [];
foreach (['web','app','mobile','data','ai','maint'] as $lk) {
  $labels[$lk] = (string)($services[$lk][0] ?? $lk);
}
$others = match ($svcLang) {
  'en' => [
    'shop' => ['cart', 'Open your own direct e-commerce channel with a structured product catalog, secure checkout, shipping rules and autonomous order management.'],
    'ux'   => ['user', 'Clarify user journeys and validate your future website or software on an interactive clickable prototype before investing in engineering.'],
  ],
  'it' => [
    'shop' => ['cart', 'Apri il tuo canale e-commerce diretto con catalogo prodotti strutturato, pagamento sicuro, gestione spedizioni e controllo autonomo degli ordini.'],
    'ux'   => ['user', 'Chiarisci i percorsi utente e valida il tuo futuro sito o software su un prototipo interattivo cliccabile prima di investire nello sviluppo.'],
  ],
  default => [
    'shop' => ['cart', 'Ouvrez votre propre canal e-commerce avec catalogue structuré, paiement sécurisé, gestion des livraisons et suivi autonome des commandes.'],
    'ux'   => ['user', 'Clarifiez vos parcours utilisateurs et validez votre futur site ou logiciel sur prototype cliquable avant d’investir dans le code.'],
  ],
};
$needs = match ($svcLang) {
  'en' => [
    ['Rank on Google and receive qualified quote requests',            'web'],
    ['Sell my products online with secure card & wallet checkout',    'shop'],
    ['Launch my mobile app on iPhone (iOS) and Android',              'mobile'],
    ['Replace spreadsheets with tailored business web software',      'app'],
    ['Unify my company data (ETL/BI) and forecast sales',             'data'],
    ['Qualify leads 24/7 and automate repetitive admin workflows',    'ai'],
    ['Validate screens on a clickable prototype before writing code', 'ux'],
    ['Secure, back up and continuously evolve my website',            'maint'],
  ],
  'it' => [
    ['Posizionarmi su Google e ricevere richieste di preventivo',      'web'],
    ['Vendere i miei prodotti online con pagamento sicuro',            'shop'],
    ['Lanciare la mia app mobile su iPhone (iOS) e Android',           'mobile'],
    ['Sostituire i fogli Excel con un gestionale web su misura',       'app'],
    ['Unificare i dati aziendali (ETL/BI) e prevedere le vendite',     'data'],
    ['Qualificare i contatti 24/7 e automatizzare il lavoro',          'ai'],
    ['Validare le schermate su prototipo cliccabile prima del codice', 'ux'],
    ['Mettere in sicurezza, salvare e far crescere il mio sito',       'maint'],
  ],
  default => [
    ['Être visible sur Google et recevoir des demandes de devis',   'web'],
    ['Vendre mes produits en ligne avec paiement sécurisé',         'shop'],
    ['Lancer mon application mobile sur iPhone (iOS) et Android',   'mobile'],
    ['Remplacer mes tableurs par un logiciel métier adapté',       'app'],
    ['Unifier mes données (ETL/BI) et anticiper mes ventes',        'data'],
    ['Qualifier mes prospects 24h/24 et automatiser mes tâches',   'ai'],
    ['Valider mes écrans sur maquette cliquable avant de coder',   'ux'],
    ['Sécuriser, sauvegarder et faire évoluer mon site web',       'maint'],
  ],
};

$siteUrl = 'https://primevisionsolutions.fr';
$li = [];
$n = 0;
foreach ($services as $k => $s) {
  if (isset($slugs[$k])) {
    $li[] = ['@type' => 'ListItem', 'position' => ++$n, 'url' => pvs_canonical_for_lang($siteUrl.'/'.$slugs[$k]), 'name' => $s[0]];
  }
}
$extraSchemas = [
  ['@type' => 'ItemList', '@id' => pvs_canonical_for_lang($siteUrl.'/services').'#list', 'name' => match ($svcLang) { 'en' => 'Prime Vision Solutions Digital Services', 'it' => 'Servizi digitali Prime Vision Solutions', default => 'Services digitaux Prime Vision Solutions' }, 'itemListElement' => $li],
];
if (!empty($faq)) {
  $extraSchemas[] = [
    '@type'      => 'FAQPage',
    '@id'        => pvs_canonical_for_lang($siteUrl.'/services').'#faq',
    'mainEntity' => array_map(
      static fn(array $qa): array => [
        '@type'          => 'Question',
        'name'           => $qa[0],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
      ],
      $faq
    ),
  ];
}
include TEMPLATES_PATH.'/header.php';
?>

<section class="band dark center sv-hero"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative">
  <p class="sv-kicker" data-r><?= e(t('svc.kicker')) ?></p>
  <h1 class="post-h1" data-r style="--i:1"><?= e(t('svc.h1')) ?></h1>
  <p class="lead" data-r style="--i:2"><?= e(t('svc.lead')) ?></p>
  <div class="actions" data-r style="--i:3"><a class="btn" href="/contact"><?= e(t('nav.cta')) ?></a><a class="btn alt" href="/tarifs"><?= e(t('home.hero.cta2')) ?></a></div>
</div></section>

<section class="band sv-over"><div class="wrap">
  <h2 data-r><?= e(t('svc.over.h2')) ?></h2>
  <div class="sv-grid sv-g3"><?php $i = 0; foreach ($det as $k => $d): if (!isset($services[$k], $slugs[$k])) continue; ?>
    <a class="sv-card" href="#<?= e($k) ?>" data-r style="--i:<?= $i++ % 3 ?>"><span class="sv-ic"><?= icon($d[0]) ?></span><h3><?= e($services[$k][0]) ?></h3><p><?= e($services[$k][1]) ?></p><span class="sv-more"><?= e(t('ck.detail_btn')) ?><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></a>
  <?php endforeach; ?></div>
</div></section>

<?php $i = 0; foreach ($det as $k => [$ic, $h2, $imgAlt, $prob, $ben, $use]): if (!isset($services[$k], $slugs[$k])) continue; $dark = $i % 2 === 0; $rev = $i++ % 2 === 1; ?>
<section class="band svc sv-sec<?= $dark ? ' dark' : '' ?><?= $rev ? ' rev' : '' ?>" id="<?= e($k) ?>"><div class="wrap">
  <div>
    <p class="sv-eyebrow" data-r><?= e($labels[$k]) ?></p>
    <h2 data-r><a href="/<?= e($slugs[$k]) ?>"><?= e($h2) ?></a></h2>
    <p class="lead" data-r><?= e($services[$k][1]) ?></p>
    <h3 data-r><?= e(t('svc.prob_lbl', 'Le problème que nous résolvons')) ?></h3><p data-r><?= e($prob) ?></p>
    <h3 data-r><?= e(t('svc.gain_lbl', 'Ce que vous y gagnez')) ?></h3><ul class="checks" data-r><?php foreach ($ben as $b): ?><li><?= e($b) ?></li><?php endforeach; ?></ul>
    <h3 data-r><?= e(t('svc.ex_lbl', 'Exemples de cas d’usage')) ?></h3><ul class="sv-uses" data-r><?php foreach ($use as $u): ?><li><?= e($u) ?></li><?php endforeach; ?></ul>
    <?php if ($k === 'ai'): ?><p class="sv-note" data-r><?= e(t('svc.ai_note', 'Garde-fou systématique : chaque assistant s’appuie exclusivement sur vos informations vérifiées et prévoit un transfert vers votre équipe humaine.')) ?></p><?php endif; ?>
    <div class="actions" data-r>
      <a class="btn" href="/contact?service=<?= e($k) ?>"><?= e(t('nav.cta')) ?></a>
      <?php if ($k === 'mobile'): ?><a class="btn alt" href="/simulateur-mobile"><?= icon('smartphone') ?> <?= e(t('svc.mob_sim', 'Tester le simulateur mobile')) ?></a><?php endif; ?>
      <a class="btn alt" href="/<?= e($slugs[$k]) ?>"><?= e(t('svc.more_btn', 'En savoir plus')) ?><span class="sr"> : <?= e(mb_strtolower($labels[$k])) ?></span></a>
      <a class="btn alt" href="/tarifs#<?= e($k) ?>"><?= e(t('home.hero.cta2')) ?><span class="sr"> : <?= e(mb_strtolower($labels[$k])) ?></span></a>
    </div>
  </div>
  <div data-r style="--i:1"><?php if ($k === 'ai'): ?><div class="ph-wrap2"><?php include TEMPLATES_PATH.'/chat.php'; ?></div><?php else: ?><?= vis($k, 'illus', $imgAlt) ?><?php endif; ?></div>
</div></section>
<?php endforeach; ?>

<section class="band sv-more-s"><div class="wrap">
  <h2 data-r><?= e(t('svc.oth.h2', 'Et aussi : création de boutique en ligne et design UX/UI')) ?></h2>
  <div class="sv-grid sv-g2"><?php $i = 0; foreach ($others as $k => [$ic, $tOther]): if (!isset($services[$k], $slugs[$k])) continue; ?>
    <article class="sv-card" id="<?= e($k) ?>" data-r style="--i:<?= $i++ ?>"><span class="sv-ic"><?= icon($ic) ?></span><h3><a href="/<?= e($slugs[$k]) ?>"><?= e($services[$k][0]) ?></a></h3><p><?= e($services[$k][1]) ?> <?= e($tOther) ?></p>
      <span class="sv-links"><a class="btn alt" href="/<?= e($slugs[$k]) ?>"><?= e(t('svc.more_btn', 'En savoir plus')) ?><span class="sr"> : <?= e(mb_strtolower($services[$k][0])) ?></span></a><a class="btn" href="/contact?service=<?= e($k) ?>"><?= e(t('nav.cta')) ?></a><a class="btn alt" href="/tarifs#<?= e($k) ?>"><?= e(t('home.hero.cta2')) ?><span class="sr"> : <?= e(mb_strtolower($services[$k][0])) ?></span></a></span></article>
  <?php endforeach; ?></div>
</div></section>

<section class="band dark sv-need"><div class="wrap">
  <h2 data-r><?= e(t('svc.need.h2')) ?></h2>
  <ul class="sv-needs"><?php foreach ($needs as $j => [$tNeed, $k]): if (!isset($slugs[$k])) continue; ?>
    <li data-r style="--i:<?= $j % 3 ?>"><a href="/<?= e($slugs[$k]) ?>"><span><?= e($tNeed) ?></span><b><?= e($services[$k][0]) ?></b><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a></li>
  <?php endforeach; ?></ul>
  <p data-r><a href="/contact"><?= e(t('nav.cta')) ?></a></p>
</div></section>

<?php if (!empty($faq)): ?>
<section class="band"><div class="wrap"><h2 class="center" data-r><?= e(t('home.faq.h2')) ?></h2>
  <div class="faq" data-r><?php foreach ($faq as [$q, $a]): ?><details><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<section class="band cta-band dark center"><?= parallax_img('parallax-2', '-.05') ?><div class="wrap"><h2 data-r><?= e(t('svc.cta.h2')) ?></h2><p class="lead" data-r style="--i:1"><?= e(t('svc.cta.lead')) ?></p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact"><?= e(t('nav.cta')) ?></a><a class="btn alt" href="/tarifs"><?= e(t('home.hero.cta2')) ?></a></div></div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
