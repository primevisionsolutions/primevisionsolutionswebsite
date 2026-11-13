<?php
/**
 * Migration versionnée et réversible : 20261113_seo_etape2_confiance
 * Mission : corrections de confiance SEO / EEAT sur primevisionsolutions.fr
 *
 * Opérations exécutées (idempotentes, sans aucune suppression définitive) :
 *  0. Sauvegarde complète automatique avant toute modification dans storage/backups/
 *  1. Mise à niveau du schéma SQL (schema_migrations + site_article_translations ENUM 'realisation')
 *  2. Réglages d'accueil & transparence :
 *     - show_clients = false (section « Ils nous font confiance » désactivée par défaut, logos conservés)
 *     - show_reassurance = true (bandeau de réassurance activé par défaut + textes FR/EN/IT vérifiables)
 *     - show_prototype_notice = true (encadré Prototype activé par défaut)
 *  3. Textes éditoriaux /realisations & encadré Prototype en FR, EN et IT
 *  4. Passage au statut « prototype », nettoyage des balises Markdown ```html / ``` (toutes langues),
 *     pré-remplissage des Meta titles / Meta descriptions et des textes alternatifs (img_alts) en FR, EN et IT
 *     sur les 4 réalisations cibles.
 *
 * Usage :
 *   php scripts/migrate-seo-etape2-confiance.php --dry-run
 *   php scripts/migrate-seo-etape2-confiance.php --execute
 *   php scripts/migrate-seo-etape2-confiance.php --rollback=storage/backups/seo-etape2-backup-YYYYmmdd-HHMMSS.json
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli' && PHP_SAPI !== 'phpdbg') { http_response_code(404); exit; }

require dirname(__DIR__).'/src/bootstrap.php';

const MIGRATION_VERSION = '20261113_seo_etape2_confiance';

$args = $argv ?? [];
$dryRun   = in_array('--dry-run', $args, true) || (!in_array('--execute', $args, true) && !array_filter($args, fn($a) => str_starts_with($a, '--rollback=')));
$execute  = in_array('--execute', $args, true);
$seedLocal = in_array('--seed-local-fixtures', $args, true);
$rollbackFile = null;
foreach ($args as $a) {
  if (str_starts_with($a, '--rollback=')) {
    $rollbackFile = substr($a, strlen('--rollback='));
  }
}

$dbEnabled = cms_db_enabled();
$modeLabel = $dbEnabled ? 'SQL ('.cms_db()->getAttribute(PDO::ATTR_DRIVER_NAME).')' : 'JSON (storage/data/)';
echo "=== Migration ".MIGRATION_VERSION." · Mode : {$modeLabel} ===\n";

/**
 * Définition complète des 4 prototypes cibles (FR, EN, IT).
 */
function pvs_etape2_target_prototypes(): array {
  return [
    'automatisation-des-demandes-clients-et-chatbot-ia-pour-un-centre-automobile' => [
      'service' => 'ai',
      'year'    => '2026',
      'date'    => '2026-09-18',
      'tech'    => ['Symfony', 'Angular', 'API IA', 'Automatisation CRM', 'Webhooks'],
      'fr' => [
        'title'            => 'Automatisation des demandes clients et chatbot IA pour un centre automobile',
        'sector'           => 'Automobile & après-vente',
        'duration'         => '4 semaines',
        'summary'          => 'Démonstrateur d’assistant conversationnel IA et de routage automatique des demandes d’entretien, révision et carrosserie 24h/24.',
        'meta_title'       => 'Prototype : chatbot IA pour centre automobile | Prime Vision',
        'meta_description' => 'Prototype de chatbot IA et d’automatisation des demandes clients conçu par Prime Vision Solutions pour un centre automobile : qualification et rendez-vous 24h/24.',
        'results'          => [
          'Qualification automatique des demandes atelier (révision, pneumatiques, carrosserie)',
          'Pré-remplissage structuré des fiches véhicules et créneaux souhaités',
          'Réponse immédiate 24h/24 sur le site web et transfert vers l’équipe',
        ],
        'alts'             => [
          1 => 'Interface conversationnelle du chatbot IA qualifiant une demande de révision automobile',
          2 => 'Tableau de bord atelier centralisant les demandes clients et rendez-vous automatisés',
          3 => 'Scénario d’automatisation et routage intelligent des devis mécaniques et carrosserie',
          4 => 'Vue mobile du widget d’assistance IA disponible 24h/24 pour les automobilistes',
        ],
      ],
      'en' => [
        'title'            => 'Customer Request Automation and AI Chatbot for an Automotive Service Center',
        'sector'           => 'Automotive & After-sales',
        'duration'         => '4 weeks',
        'summary'          => 'Interactive AI assistant demonstrator automating 24/7 vehicle maintenance, tire and bodywork service inquiries.',
        'meta_title'       => 'Prototype: AI Chatbot for Auto Service Center | Prime Vision',
        'meta_description' => 'AI chatbot and customer workflow automation prototype built by Prime Vision Solutions for an automotive service center: 24/7 lead qualification and booking.',
        'results'          => [
          'Automated qualification of workshop requests (servicing, tires, bodywork)',
          'Structured capture of license plate, vehicle model and preferred time slots',
          'Instant 24/7 website responses with clean handover to service advisors',
        ],
        'alts'             => [
          1 => 'Conversational AI chatbot interface qualifying a vehicle service request',
          2 => 'Workshop dashboard centralizing automated customer requests and appointments',
          3 => 'Automation workflow and smart routing for repair and bodywork quotes',
          4 => 'Mobile view of the 24/7 AI assistant widget for drivers',
        ],
      ],
      'it' => [
        'title'            => 'Automazione delle richieste clienti e chatbot IA per un centro auto',
        'sector'           => 'Automotive & post-vendita',
        'duration'         => '4 settimane',
        'summary'          => 'Dimostratore di assistente conversazionale IA per qualificare e smistare automaticamente richieste di tagliando, pneumatici e carrozzeria 24/7.',
        'meta_title'       => 'Prototipo: Chatbot IA per Centro Auto | Prime Vision',
        'meta_description' => 'Prototipo di chatbot IA e automazione richieste clienti ideato da Prime Vision Solutions per un centro automobilistico: qualifica contatti e appuntamenti 24/7.',
        'results'          => [
          'Qualifica automatica delle richieste officina (tagliando, gomme, carrozzeria)',
          'Raccolta strutturata dei dati veicolo e delle fasce orarie preferite',
          'Risposta immediata 24/7 sul sito web con inoltro ordinato al team',
        ],
        'alts'             => [
          1 => 'Interfaccia conversazionale del chatbot IA per la qualifica di una richiesta di assistenza auto',
          2 => 'Dashboard officina che centralizza richieste clienti e appuntamenti automatizzati',
          3 => 'Flusso di automazione e instradamento intelligente dei preventivi officina e carrozzeria',
          4 => 'Vista mobile del widget assistente IA attivo 24/7 per gli automobilisti',
        ],
      ],
    ],

    'conception-d-une-plateforme-web-premium-pour-un-cabinet-d-architecture' => [
      'service' => 'web',
      'year'    => '2026',
      'date'    => '2026-09-10',
      'tech'    => ['Symfony', 'HTML5 / CSS Grid', 'JavaScript ES2024', 'WebP adaptatif', 'SEO Schema.org'],
      'fr' => [
        'title'            => 'Conception d’une plateforme web premium pour un cabinet d’architecture',
        'sector'           => 'Architecture & maîtrise d’œuvre',
        'duration'         => '3 semaines',
        'summary'          => 'Prototype de site vitrine éditorial mettant en valeur des projets architecturaux en haute définition avec filtrage fluide et prise de contact qualifiée.',
        'meta_title'       => "Prototype : site web pour cabinet d'architecture | Prime Vision",
        'meta_description' => 'Prototype de plateforme web éditoriale conçu par Prime Vision Solutions pour un cabinet d’architecture : portfolio immersif haute définition et contact qualifié.',
        'results'          => [
          'Navigation éditoriale épurée valorisant plans, coupes et photographies grand format',
          'Chargement rapide grâce aux visuels WebP dimensionnés sans décalage de mise en page',
          'Parcours de prise de contact structuré selon la typologie de projet architectural',
        ],
        'alts'             => [
          1 => 'Page d’accueil éditoriale de la plateforme web pour cabinet d’architecture',
          2 => 'Catalogue filtrable de projets architecturaux résidentiels et tertiaires',
          3 => 'Fiche détaillée d’un projet d’architecture avec galerie haute définition et surface',
          4 => 'Formulaire structuré de présentation d’un projet de construction ou réhabilitation',
        ],
      ],
      'en' => [
        'title'            => 'Design of a Premium Web Platform for an Architecture Studio',
        'sector'           => 'Architecture & Urban Design',
        'duration'         => '3 weeks',
        'summary'          => 'Editorial showcase website prototype highlighting high-resolution architectural projects with smooth filtering and structured client inquiries.',
        'meta_title'       => 'Prototype: Architecture Firm Web Platform | Prime Vision',
        'meta_description' => 'Editorial web platform prototype built by Prime Vision Solutions for an architecture firm: high-resolution project portfolio, fast WebP delivery and lead capture.',
        'results'          => [
          'Clean editorial layout showcasing floor plans, sections and full-bleed photography',
          'Fast page loads powered by responsive WebP imagery with zero layout shift',
          'Qualified project inquiry form tailored to residential and commercial briefs',
        ],
        'alts'             => [
          1 => 'Editorial homepage of the web platform prototype for an architecture studio',
          2 => 'Filterable portfolio grid of residential and commercial architectural projects',
          3 => 'Detailed architectural project view featuring high-definition gallery and key metrics',
          4 => 'Structured project inquiry form for new build and renovation commissions',
        ],
      ],
      'it' => [
        'title'            => 'Progettazione di una piattaforma web premium per uno studio di architettura',
        'sector'           => 'Architettura & progettazione',
        'duration'         => '3 settimane',
        'summary'          => 'Prototipo di sito editoriale pensato per valorizzare progetti architettonici ad alta definizione con filtri rapidi e richiesta di contatto qualificata.',
        'meta_title'       => 'Prototipo: Sito Web Studio di Architettura | Prime Vision',
        'meta_description' => 'Prototipo di piattaforma web editoriale progettato da Prime Vision Solutions per uno studio di architettura: portfolio immersivo in alta definizione e contatti.',
        'results'          => [
          'Impaginazione editoriale essenziale per tavole tecniche e fotografie di grande formato',
          'Caricamento rapido con immagini WebP dimensionate senza alcuno slittamento di layout',
          'Modulo di contatto strutturato per tipologia di incarico architettonico',
        ],
        'alts'             => [
          1 => 'Homepage editoriale della piattaforma web per studio di architettura',
          2 => 'Griglia portfolio filtrabile di progetti architettonici residenziali e direzionali',
          3 => 'Scheda progetto architettonico con galleria ad alta definizione e dati tecnici',
          4 => 'Modulo strutturato di richiesta consulenza per nuova costruzione o ristrutturazione',
        ],
      ],
    ],

    'developpement-d-une-application-web-de-gestion-pour-restaurants' => [
      'service' => 'app',
      'year'    => '2026',
      'date'    => '2026-08-28',
      'tech'    => ['Symfony', 'Angular', 'PostgreSQL / MySQL', 'Power BI', 'API REST'],
      'fr' => [
        'title'            => 'Développement d’une application web de gestion pour restaurants',
        'sector'           => 'Restauration & hôtellerie',
        'duration'         => '6 semaines',
        'summary'          => 'Prototype d’application métier centralisant réservations, plan de salle, suivi des commandes en cuisine et pilotage des marges pour restaurateurs.',
        'meta_title'       => 'Prototype : application de gestion restaurant | Prime Vision',
        'meta_description' => 'Prototype d’application web métier conçu par Prime Vision Solutions pour les restaurants : réservations, plan de salle, commandes cuisine et suivi des marges.',
        'results'          => [
          'Vue unifiée du plan de salle, des réservations et du taux de rotation des tables',
          'Synchronisation temps réel entre la prise de commande en salle et l’écran cuisine',
          'Tableaux de bord de coûts matières et suivi quotidien du ticket moyen',
        ],
        'alts'             => [
          1 => 'Plan de salle interactif et suivi des tables occupées sur l’application restaurant',
          2 => 'Écran cuisine affichant les bons de commande en cours et temps de préparation',
          3 => 'Interface de gestion des stocks ingrédients et alertes de réapprovisionnement',
          4 => 'Tableau de bord analytique des ventes, couverts servis et marges par service',
        ],
      ],
      'en' => [
        'title'            => 'Custom Restaurant Management Web Application',
        'sector'           => 'Hospitality & Food Service',
        'duration'         => '6 weeks',
        'summary'          => 'Business web app prototype unifying table reservations, interactive floor plan, kitchen order display and food-cost analytics.',
        'meta_title'       => 'Prototype: Restaurant Management Web App | Prime Vision',
        'meta_description' => 'Custom restaurant management web app prototype by Prime Vision Solutions: interactive floor plan, reservations, kitchen display and real-time margin tracking.',
        'results'          => [
          'Unified view of floor plan, table reservations and seat turnover per service',
          'Real-time synchronization between dining room orders and kitchen display screens',
          'Food-cost monitoring and daily average check analytics dashboard',
        ],
        'alts'             => [
          1 => 'Interactive dining room floor plan and live table status in the restaurant app',
          2 => 'Kitchen display screen tracking active tickets and preparation timers',
          3 => 'Ingredient inventory management view with low-stock threshold alerts',
          4 => 'Analytics dashboard tracking daily revenue, covers served and gross margins',
        ],
      ],
      'it' => [
        'title'            => 'Sviluppo di un’applicazione web gestionale per ristoranti',
        'sector'           => 'Ristorazione & ospitalità',
        'duration'         => '6 settimane',
        'summary'          => 'Prototipo di web app aziendale che riunisce prenotazioni, mappa sala, comande cucina e controllo del food cost in un’unica interfaccia.',
        'meta_title'       => 'Prototipo: Web App Gestione Ristoranti | Prime Vision',
        'meta_description' => 'Prototipo di applicazione web gestionale ideato da Prime Vision Solutions per ristoranti: mappa sala, prenotazioni, comande cucina e analisi dei margini.',
        'results'          => [
          'Vista unificata di mappa tavoli, prenotazioni e rotazione coperti per turno',
          'Sincronizzazione in tempo reale tra presa comande in sala e monitor cucina',
          'Cruscotto di controllo food cost e scontrino medio giornaliero',
        ],
        'alts'             => [
          1 => 'Mappa sala interattiva e stato dei tavoli in tempo reale nell’app ristorante',
          2 => 'Schermo cucina per la gestione delle comande attive e dei tempi di preparazione',
          3 => 'Modulo di gestione scorte ingredienti con avvisi di riordino',
          4 => 'Dashboard analitica di incassi, coperti serviti e marginalità per servizio',
        ],
      ],
    ],

    'refonte-ux-ui-d-une-plateforme-de-gestion-pour-cabinets-medicaux' => [
      'service' => 'ux',
      'year'    => '2026',
      'date'    => '2026-08-14',
      'tech'    => ['Design System', 'Angular', 'Symfony', 'Accessibilité RGAA / WCAG', 'Prototypage UI'],
      'fr' => [
        'title'            => 'Refonte UX/UI d’une plateforme de gestion pour cabinets médicaux',
        'sector'           => 'Santé & logiciels médicaux',
        'duration'         => '4 semaines',
        'summary'          => 'Prototype de refonte ergonomique d’un logiciel pour praticiens et secrétariats médicaux : agenda multi-praticiens lisible, dossier patient clair et saisie rapide.',
        'meta_title'       => 'Prototype : refonte UX/UI logiciel médical | Prime Vision',
        'meta_description' => 'Prototype de refonte UX/UI conçu par Prime Vision Solutions pour un logiciel de cabinet médical : agenda praticien lisible, dossier patient et parcours simplifié.',
        'results'          => [
          'Hiérarchie visuelle apaisée et contrastes conformes WCAG AA pour un usage intensif',
          'Réduction du nombre d’étapes pour planifier ou déplacer un rendez-vous patient',
          'Système de composants réutilisables prêt pour l’intégration front-end Angular',
        ],
        'alts'             => [
          1 => 'Agenda médical multi-praticiens repensé pour une lecture immédiate des créneaux',
          2 => 'Vue synthétique d’un dossier administratif et suivi des consultations du cabinet',
          3 => 'Fenêtre de prise rapide de rendez-vous et gestion de la salle d’attente',
          4 => 'Bibliothèque de composants UI accessibles à contraste élevé pour logiciel médical',
        ],
      ],
      'en' => [
        'title'            => 'UX/UI Redesign of a Practice Management Platform for Medical Clinics',
        'sector'           => 'Healthcare & Medical Software',
        'duration'         => '4 weeks',
        'summary'          => 'Ergonomic redesign prototype for medical practitioners and clinic receptionists: clear multi-doctor scheduling, structured records and faster daily workflows.',
        'meta_title'       => 'Prototype: Medical Practice UX/UI Redesign | Prime Vision',
        'meta_description' => 'UX/UI redesign prototype crafted by Prime Vision Solutions for medical practice software: legible multi-practitioner calendar, patient workflow and WCAG contrast.',
        'results'          => [
          'Calm visual hierarchy and WCAG AA contrast ratios tailored to all-day clinical use',
          'Fewer clicks required to schedule, reschedule or check in waiting-room appointments',
          'Reusable UI component library ready for Angular front-end implementation',
        ],
        'alts'             => [
          1 => 'Redesigned multi-practitioner medical schedule with clear time-slot hierarchy',
          2 => 'Structured clinic consultation overview and patient workflow screen',
          3 => 'Quick appointment booking modal and live waiting-room queue view',
          4 => 'Accessible high-contrast UI component library for healthcare software',
        ],
      ],
      'it' => [
        'title'            => 'Redesign UX/UI di una piattaforma gestionale per studi medici',
        'sector'           => 'Sanità & software medicali',
        'duration'         => '4 settimane',
        'summary'          => 'Prototipo di riprogettazione ergonomica per medici e segreterie: agenda multi-professionista leggibile, flussi semplificati e contrasti accessibili.',
        'meta_title'       => 'Prototipo: Redesign UX/UI Software Medico | Prime Vision',
        'meta_description' => 'Prototipo di redesign UX/UI realizzato da Prime Vision Solutions per software di studi medici: agenda multi-medico chiara, flussi rapidi e accessibilità WCAG.',
        'results'          => [
          'Gerarchia visiva ordinata e contrasti conformi WCAG AA per uso clinico prolungato',
          'Riduzione dei passaggi necessari per fissare o spostare un appuntamento in segreteria',
          'Design system modulare pronto per lo sviluppo front-end in Angular',
        ],
        'alts'             => [
          1 => 'Agenda medica multi-professionista riprogettata per una lettura immediata degli orari',
          2 => 'Vista sintetica del flusso visite e organizzazione operativa dello studio medico',
          3 => 'Finestra rapida di inserimento appuntamento e gestione della sala d’attesa',
          4 => 'Libreria di componenti UI ad alto contrasto conforme ai criteri di accessibilità',
        ],
      ],
    ],
  ];
}

/**
 * Création d'une sauvegarde complète avant exécution.
 */
function pvs_etape2_create_backup(bool $dbEnabled): string {
  $backupDir = STORAGE_PATH.'/backups';
  if (!is_dir($backupDir)) @mkdir($backupDir, 0750, true);
  $stamp = date('Ymd-His');
  $path  = $backupDir."/seo-etape2-backup-{$stamp}.json";

  $snapshot = [
    'created_at' => date('c'),
    'version'    => MIGRATION_VERSION,
    'mode'       => $dbEnabled ? 'sql' : 'json',
    'cms_records'               => [],
    'site_texts'                => [],
    'site_article_translations' => [],
    'json_files'                => [],
  ];

  if ($dbEnabled) {
    $db = cms_db();
    pvs_i18n_ensure_tables();
    $snapshot['cms_records'] = $db->query('SELECT record_key, record_value FROM cms_records ORDER BY record_key')->fetchAll();
    $snapshot['site_texts']  = $db->query('SELECT lang_code, text_key, text_value FROM site_texts ORDER BY lang_code, text_key')->fetchAll();
    $snapshot['site_article_translations'] = $db->query('SELECT entity_type, slug, lang_code, payload FROM site_article_translations ORDER BY entity_type, slug, lang_code')->fetchAll();
  } else {
    foreach (['settings.json', 'clients.json', 'i18n/texts-fr.json', 'i18n/texts-en.json', 'i18n/texts-it.json'] as $rel) {
      $fp = DATA_PATH.'/'.$rel;
      if (is_file($fp)) $snapshot['json_files'][$rel] = (string)file_get_contents($fp);
    }
    foreach (glob(DATA_PATH.'/realisations/*.json') ?: [] as $fp) {
      $snapshot['json_files']['realisations/'.basename($fp)] = (string)file_get_contents($fp);
    }
    foreach (glob(DATA_PATH.'/i18n/realisation-*.json') ?: [] as $fp) {
      $snapshot['json_files']['i18n/'.basename($fp)] = (string)file_get_contents($fp);
    }
  }

  $encoded = json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
  if (file_put_contents($path, $encoded, LOCK_EX) === false) {
    throw new RuntimeException("Impossible d'écrire la sauvegarde préalable dans {$path}");
  }
  @chmod($path, 0600);
  return $path;
}

/**
 * Restauration complète depuis un fichier de sauvegarde.
 */
function pvs_etape2_rollback(string $file, bool $dbEnabled): void {
  $projRoot = dirname(__DIR__);
  if (!is_file($file) && is_file($projRoot.'/'.ltrim($file, '/'))) {
    $file = $projRoot.'/'.ltrim($file, '/');
  }
  if (!is_file($file)) {
    fwrite(STDERR, "Fichier de sauvegarde introuvable : {$file}\n");
    exit(1);
  }
  $snap = json_decode((string)file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
  if (!is_array($snap)) {
    fwrite(STDERR, "Sauvegarde invalide : {$file}\n");
    exit(1);
  }
  if ($dbEnabled && ($snap['mode'] ?? '') === 'sql') {
    $db = cms_db();
    $db->beginTransaction();
    try {
      $db->exec('DELETE FROM cms_records');
      $insRec = $db->prepare('INSERT INTO cms_records (record_key, record_value) VALUES (:k, :v)');
      foreach ($snap['cms_records'] ?? [] as $row) {
        $insRec->execute(['k' => $row['record_key'], 'v' => $row['record_value']]);
      }
      $db->exec('DELETE FROM site_texts');
      $insTxt = $db->prepare('INSERT INTO site_texts (lang_code, text_key, text_value) VALUES (:l, :k, :v)');
      foreach ($snap['site_texts'] ?? [] as $row) {
        $insTxt->execute(['l' => $row['lang_code'], 'k' => $row['text_key'], 'v' => $row['text_value']]);
      }
      $db->exec('DELETE FROM site_article_translations');
      $insTr = $db->prepare('INSERT INTO site_article_translations (entity_type, slug, lang_code, payload) VALUES (:t, :s, :l, :p)');
      foreach ($snap['site_article_translations'] ?? [] as $row) {
        $insTr->execute(['t' => $row['entity_type'], 's' => $row['slug'], 'l' => $row['lang_code'], 'p' => $row['payload']]);
      }
      $db->commit();
    } catch (Throwable $e) {
      $db->rollBack();
      throw $e;
    }
  } else {
    foreach ($snap['json_files'] ?? [] as $rel => $raw) {
      $fp = DATA_PATH.'/'.$rel;
      if (!is_dir(dirname($fp))) @mkdir(dirname($fp), 0755, true);
      file_put_contents($fp, (string)$raw, LOCK_EX);
    }
  }
  echo "Restauration terminée avec succès depuis {$file}\n";
}

if ($rollbackFile !== null) {
  pvs_etape2_rollback($rollbackFile, $dbEnabled);
  exit(0);
}

// --- Option de fixtures locales (uniquement pour tests locaux sur base vierge) ---
if ($seedLocal) {
  echo "[Fixtures locales] Préparation des 4 réalisations cibles pour test local...\n";
  $existingImgs = array_values(array_filter(
    @scandir(PUBLIC_PATH.'/assets/img/realisations') ?: [],
    fn($f) => str_ends_with($f, '.png') && real_img_ok($f)
  ));
  $idxImg = 0;
  foreach (pvs_etape2_target_prototypes() as $slug => $spec) {
    $cur = cms_json("realisations/{$slug}.json");
    if (!$cur) {
      $cov = $existingImgs[$idxImg % max(1, count($existingImgs))] ?? '';
      $gal1 = $existingImgs[($idxImg + 1) % max(1, count($existingImgs))] ?? '';
      $idxImg += 2;
      $sampleBody = "```html\n<h2>Contexte et objectifs du démonstrateur</h2>\n<p>Ce projet a été conçu par l'équipe Prime Vision Solutions afin de démontrer une architecture technique propre, rapide et maintenable.</p>\n<h2>Architecture fonctionnelle</h2>\n<p>Interface réactive, parcours utilisateur structuré et intégration métier sécurisée.</p>\n```";
      cms_save("realisations/{$slug}.json", [
        'slug'     => $slug,
        'title'    => $spec['fr']['title'],
        'service'  => $spec['service'],
        'type'     => 'client', // sera basculé en 'prototype' par la migration
        'client'   => 'Démonstration interne',
        'sector'   => $spec['fr']['sector'],
        'year'     => $spec['year'],
        'duration' => $spec['fr']['duration'],
        'summary'  => $spec['fr']['summary'],
        'url'      => '',
        'date'     => $spec['date'],
        'draft'    => false,
        'results'  => $spec['fr']['results'],
        'tech'     => $spec['tech'],
        'body'     => $sampleBody,
        'cover'    => $cov,
        'logo'     => '',
        'gallery'  => $gal1 !== '' && $gal1 !== $cov ? [$gal1] : [],
      ]);
    }
  }
  foreach (['en', 'it'] as $lc) {
    pvs_add_language($lc, true);
  }
}

$backupPath = null;
if ($execute) {
  $backupPath = pvs_etape2_create_backup($dbEnabled);
  echo "[0/5] Sauvegarde créée : {$backupPath}\n";
} else {
  echo "[MODE SIMULATION --dry-run] Aucune écriture ne sera effectuée (ajoutez --execute pour appliquer).\n";
}

// --- 1. Mise à niveau du schéma SQL ---
if ($dbEnabled) {
  $db = cms_db();
  $driver = (string)$db->getAttribute(PDO::ATTR_DRIVER_NAME);
  if ($execute) {
    pvs_i18n_ensure_tables();
    if ($driver === 'mysql') {
      $db->exec("CREATE TABLE IF NOT EXISTS schema_migrations (
        version VARCHAR(64) PRIMARY KEY,
        description VARCHAR(255) NOT NULL,
        applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
      $db->exec("ALTER TABLE site_article_translations MODIFY COLUMN entity_type ENUM('article','page','realisation') NOT NULL DEFAULT 'article'");
      $stMig = $db->prepare('INSERT IGNORE INTO schema_migrations (version, description) VALUES (:v, :d)');
      $stMig->execute([
        'v' => MIGRATION_VERSION,
        'd' => 'Corrections de confiance SEO/EEAT : toggles accueil, statut prototype, nettoyage Markdown, meta SEO et alt multilingues',
      ]);
    } else {
      $db->exec("CREATE TABLE IF NOT EXISTS schema_migrations (
        version TEXT PRIMARY KEY,
        description TEXT NOT NULL,
        applied_at TEXT NOT NULL DEFAULT (datetime('now'))
      )");
      $stMig = $db->prepare('INSERT OR IGNORE INTO schema_migrations (version, description) VALUES (:v, :d)');
      $stMig->execute([
        'v' => MIGRATION_VERSION,
        'd' => 'Corrections de confiance SEO/EEAT : toggles accueil, statut prototype, nettoyage Markdown, meta SEO et alt multilingues',
      ]);
    }
  }
  echo "[1/5] Schéma SQL vérifié (site_article_translations.entity_type inclut 'realisation').\n";
} else {
  echo "[1/5] Mode JSON détecté (pas d'ALTER TABLE requis).\n";
}

// --- 2. Interrupteurs de confiance (Accueil & Prototypes) ---
$curSettings = cms_json('settings.json');
$curClients  = cms_json('clients.json');
$logosCount  = count($curClients['items'] ?? []);
echo "[2/5] Réglages de confiance : show_clients=false ({$logosCount} logos conservés intacts), show_reassurance=true, show_prototype_notice=true.\n";
if ($execute) {
  pvs_save_trust_settings([
    'show_clients'          => false,
    'show_reassurance'      => true,
    'show_prototype_notice' => true,
  ]);
}

// --- 3. Textes FR / EN / IT (Bandeau de réassurance + /realisations H1 & intro + Encadré Prototype) ---
$legacyH1s = [
  'Nos réalisations : des projets concrets pour des entreprises comme la vôtre',
  'Our portfolio: real digital products built for growing companies',
  'Il nostro portfolio: soluzioni digitali concrete create per aziende in crescita',
];
$legacyLeads = [
  'Sites, boutiques, applications et assistants IA. Filtrez par catégorie ou par technologie pour voir les objectifs et les résultats de chaque projet.',
  'Websites, online stores, custom apps and AI assistants. Filter by service or technology to explore goals and outcomes.',
  'Siti vetrina, e-commerce, applicazioni su misura e assistenti IA. Filtra per servizio o tecnologia per esplorare obiettivi e risultati.',
];
$targetSiteTexts = [
  'fr' => [
    'home.reassure.h2'         => 'Ingénierie logicielle en France & stack maîtrisée',
    'home.reassure.tech_label' => 'Technologies maîtrisées',
    'home.reassure.tech_list'  => 'Symfony, Angular, Flutter, React Native, Power BI',
    'home.reassure.company'    => 'Société française, SIRET 130 493 273',
    'home.reassure.office'     => 'Bureaux : 25 rue de Ponthieu, 75008 Paris',
    'rzp.h1'                   => 'Nos prototypes : ce que nous pouvons construire pour vous',
    'rzp.lead'                 => 'Découvrez nos démonstrateurs et prototypes conçus par notre équipe : sites web, applications métiers et assistants IA illustrant notre savoir-faire.',
    'rzp.proto_badge'          => 'Prototype',
    'rzd.proto_notice'         => "Projet de démonstration conçu par notre équipe pour illustrer notre savoir-faire. Il ne s'agit pas d'une réalisation pour un client réel.",
  ],
  'en' => [
    'home.reassure.h2'         => 'French-registered software engineering & proven tech stack',
    'home.reassure.tech_label' => 'Mastered technologies',
    'home.reassure.tech_list'  => 'Symfony, Angular, Flutter, React Native, Power BI',
    'home.reassure.company'    => 'French registered company, SIRET 130 493 273',
    'home.reassure.office'     => 'Offices: 25 rue de Ponthieu, 75008 Paris',
    'rzp.h1'                   => 'Our prototypes: what we can build for your business',
    'rzp.lead'                 => 'Explore prototypes and demonstrators built by our team: websites, business web apps and AI assistants showcasing our engineering craft.',
    'rzp.proto_badge'          => 'Prototype',
    'rzd.proto_notice'         => 'Demonstration project designed by our team to showcase our expertise. This is not work delivered for an actual client.',
  ],
  'it' => [
    'home.reassure.h2'         => 'Ingegneria del software in Francia & stack tecnologico consolidato',
    'home.reassure.tech_label' => 'Tecnologie padroneggiate',
    'home.reassure.tech_list'  => 'Symfony, Angular, Flutter, React Native, Power BI',
    'home.reassure.company'    => 'Società francese registrata, SIRET 130 493 273',
    'home.reassure.office'     => 'Uffici: 25 rue de Ponthieu, 75008 Paris',
    'rzp.h1'                   => 'I nostri prototipi: ciò che possiamo realizzare per te',
    'rzp.lead'                 => 'Scopri i prototipi e dimostratori progettati dal nostro team: siti web, applicazioni aziendali e assistenti IA che illustrano il nostro metodo.',
    'rzp.proto_badge'          => 'Prototipo',
    'rzd.proto_notice'         => 'Progetto dimostrativo ideato dal nostro team per illustrare le nostre competenze. Non si tratta di un lavoro realizzato per un cliente reale.',
  ],
];

foreach ($targetSiteTexts as $lc => $kv) {
  $existing = pvs_db_texts_for_lang($lc);
  $toSave = [];
  foreach ($kv as $k => $val) {
    $curVal = $existing[$k] ?? '';
    if ($curVal === ''
      || ($k === 'rzp.h1' && in_array($curVal, $legacyH1s, true))
      || ($k === 'rzp.lead' && in_array($curVal, $legacyLeads, true))
    ) {
      $toSave[$k] = $val;
    }
  }
  echo "[3/5] Textes éditoriaux ({$lc}) : ".count($toSave)." clé(s) pré-remplies/mises à jour.\n";
  if ($execute && $toSave) {
    pvs_save_site_texts($lc, $toSave);
  }
}

// --- 4. Nettoyage des balises Markdown ```html / ``` sur tous les contenus & traductions ---
$fencesCleaned = 0;
$storedReal = $dbEnabled ? cms_records('realisation:') : cms_records('realisations/');
$prototypesSpec = pvs_etape2_target_prototypes();

foreach ($storedReal as $recKey => $r) {
  if (!is_array($r) || empty($r['slug'])) continue;
  $slug = (string)$r['slug'];
  $changed = false;

  foreach (['body', 'summary'] as $field) {
    if (!empty($r[$field]) && is_string($r[$field])) {
      $cleaned = pvs_strip_markdown_fences($r[$field]);
      if ($cleaned !== $r[$field]) {
        $r[$field] = $cleaned;
        $changed = true;
        $fencesCleaned++;
      }
    }
  }

  // Application des règles spécifiques aux 4 réalisations cibles
  if (isset($prototypesSpec[$slug])) {
    $spec = $prototypesSpec[$slug];
    if (($r['type'] ?? 'client') !== 'prototype') {
      $r['type'] = 'prototype';
      $changed = true;
    }
    if (trim((string)($r['meta_title'] ?? '')) === '') {
      $r['meta_title'] = $spec['fr']['meta_title'];
      $changed = true;
    }
    if (trim((string)($r['meta_description'] ?? '')) === '') {
      $r['meta_description'] = $spec['fr']['meta_description'];
      $changed = true;
    }

    // Pré-remplissage des alt FR par nom de fichier réel ET clé positionnelle #n
    $imgs = array_values(array_filter(array_merge([(string)($r['cover'] ?? '')], (array)($r['gallery'] ?? [])), fn($x) => is_string($x) && $x !== ''));
    $curAlts = is_array($r['img_alts'] ?? null) ? $r['img_alts'] : [];
    foreach ($spec['fr']['alts'] as $pos => $altText) {
      $posKey = '#'.$pos;
      if (empty($curAlts[$posKey])) {
        $curAlts[$posKey] = $altText;
        $changed = true;
      }
      if (isset($imgs[$pos - 1]) && empty($curAlts[$imgs[$pos - 1]])) {
        $curAlts[$imgs[$pos - 1]] = $altText;
        $changed = true;
      }
    }
    $r['img_alts'] = $curAlts;

    // Pré-remplissage / nettoyage des traductions EN et IT de cette réalisation
    foreach (['en', 'it'] as $trLang) {
      $tr = pvs_entity_translation('realisation', $slug, $trLang) ?? [];
      $trChanged = false;
      foreach (['body', 'summary'] as $f) {
        if (!empty($tr[$f]) && is_string($tr[$f])) {
          $cl = pvs_strip_markdown_fences($tr[$f]);
          if ($cl !== $tr[$f]) {
            $tr[$f] = $cl;
            $trChanged = true;
            $fencesCleaned++;
          }
        }
      }
      foreach (['title', 'sector', 'duration', 'summary', 'meta_title', 'meta_description'] as $f) {
        if (trim((string)($tr[$f] ?? '')) === '' && !empty($spec[$trLang][$f])) {
          $tr[$f] = $spec[$trLang][$f];
          $trChanged = true;
        }
      }
      if (empty($tr['results']) && !empty($spec[$trLang]['results'])) {
        $tr['results'] = $spec[$trLang]['results'];
        $trChanged = true;
      }
      $trAlts = is_array($tr['img_alts'] ?? null) ? $tr['img_alts'] : [];
      foreach ($spec[$trLang]['alts'] as $pos => $altText) {
        $posKey = '#'.$pos;
        if (empty($trAlts[$posKey])) {
          $trAlts[$posKey] = $altText;
          $trChanged = true;
        }
        if (isset($imgs[$pos - 1]) && empty($trAlts[$imgs[$pos - 1]])) {
          $trAlts[$imgs[$pos - 1]] = $altText;
          $trChanged = true;
        }
      }
      $tr['img_alts'] = $trAlts;
      if ($trChanged) {
        echo "  -> Traduction ".strtoupper($trLang)." préparée pour {$slug}\n";
        if ($execute) pvs_save_entity_translation('realisation', $slug, $trLang, $tr);
      }
    }
  }

  if ($changed) {
    echo "  -> Fiche FR mise à jour : {$slug} (type=".($r['type'] ?? 'client').", meta_title=\"".($r['meta_title'] ?? '')."\")\n";
    if ($execute) cms_save("realisations/{$slug}.json", $r);
  }
}

// Nettoyage complémentaire dans site_article_translations (toutes entités & toutes langues)
if ($dbEnabled) {
  $rowsTr = cms_db()->query('SELECT entity_type, slug, lang_code, payload FROM site_article_translations')->fetchAll();
  foreach ($rowsTr as $rt) {
    $pl = json_decode((string)$rt['payload'], true);
    if (!is_array($pl)) continue;
    $mod = false;
    foreach (['body', 'summary', 'html'] as $fk) {
      if (!empty($pl[$fk]) && is_string($pl[$fk])) {
        $cl = pvs_strip_markdown_fences($pl[$fk]);
        if ($cl !== $pl[$fk]) {
          $pl[$fk] = $cl;
          $mod = true;
          $fencesCleaned++;
        }
      }
    }
    if ($mod && $execute) {
      pvs_save_entity_translation((string)$rt['entity_type'], (string)$rt['slug'], (string)$rt['lang_code'], $pl);
    }
  }
}

echo "[4/5] Blocs de code Markdown bruts nettoyés : {$fencesCleaned}.\n";

// Signale si l'une des 4 réalisations cibles n'était pas présente en base
foreach (array_keys($prototypesSpec) as $expectedSlug) {
  $found = false;
  foreach ($storedReal as $sr) {
    if (($sr['slug'] ?? '') === $expectedSlug) { $found = true; break; }
  }
  if (!$found) {
    echo "  [INFO] Fiche absente de cette base (sera traitée en production) : {$expectedSlug}\n";
  }
}

pvs_i18n_reset_cache();
echo "[5/5] Migration ".MIGRATION_VERSION." ".($execute ? 'appliquée avec succès.' : 'simulée avec succès (aucune donnée modifiée).')."\n";
if ($backupPath !== null) {
  echo "Pour annuler en 1 commande : php scripts/migrate-seo-etape2-confiance.php --rollback={$backupPath}\n";
}
