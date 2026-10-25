<?php
declare(strict_types=1);

/**
 * Moteur du Simulateur interactif de budget en temps réel — Prime Vision Solutions.
 * Synchronisé dynamiquement avec le catalogue actif ($services, $tarifs, $slugs) :
 * si les prix de départ évoluent dans config/catalog.php ou /admin/catalog.php,
 * les paliers et forfaits du simulateur s'ajustent automatiquement.
 */

function pvs_sim_round10(float $n): int {
  return (int)(round($n / 10) * 10);
}

function pvs_sim_offer_price(array $tarifs, string $code, int $idx, int $fallback): int {
  $val = $tarifs[$code][1][$idx][1] ?? null;
  return (is_numeric($val) && (int)$val > 0) ? (int)$val : $fallback;
}

/**
 * Retourne la configuration complète du simulateur (services, paliers, options, cadences, maintenance)
 * prête à être utilisée côté serveur (calcul sécurisé + PDF) et côté client (JSON temps réel).
 *
 * @return array<string, mixed>
 */
function pvs_sim_schema(array $services, array $tarifs, array $slugs): array {
  $web0  = pvs_sim_offer_price($tarifs, 'web', 0, 790);
  $web1  = pvs_sim_offer_price($tarifs, 'web', 1, 1490);
  $web2  = pvs_sim_offer_price($tarifs, 'web', 2, 2900);

  $shop0 = pvs_sim_offer_price($tarifs, 'shop', 0, 1900);
  $shop1 = pvs_sim_offer_price($tarifs, 'shop', 1, 3900);
  $shop2 = pvs_sim_offer_price($tarifs, 'shop', 2, 6900);

  $app0  = pvs_sim_offer_price($tarifs, 'app', 0, 2900);
  $app1  = pvs_sim_offer_price($tarifs, 'app', 1, 7900);
  $app2  = pvs_sim_offer_price($tarifs, 'app', 2, 14900);

  $mob0  = pvs_sim_offer_price($tarifs, 'mobile', 0, 3900);
  $mob1  = pvs_sim_offer_price($tarifs, 'mobile', 1, 7900);
  $mob2  = pvs_sim_offer_price($tarifs, 'mobile', 2, 14900);

  $ai0   = pvs_sim_offer_price($tarifs, 'ai', 0, 990);
  $ai1   = pvs_sim_offer_price($tarifs, 'ai', 1, 2490);
  $ai2   = pvs_sim_offer_price($tarifs, 'ai', 2, 1500);
  // Dans catalog.php, ai[1] = Assistant connecté (2490) et ai[2] = Automatisation (1500)
  $aiMid  = min($ai1, $ai2);
  $aiHigh = max($ai1, $ai2);

  $data0 = pvs_sim_offer_price($tarifs, 'data', 0, 1900);
  $data1 = pvs_sim_offer_price($tarifs, 'data', 1, 4500);
  $data2 = pvs_sim_offer_price($tarifs, 'data', 2, 8900);

  $ux0   = pvs_sim_offer_price($tarifs, 'ux', 0, 690);
  $ux1   = pvs_sim_offer_price($tarifs, 'ux', 1, 1900);
  $ux2   = pvs_sim_offer_price($tarifs, 'ux', 2, 3900);

  $svcMap = [
    'web' => [
      'code'        => 'web',
      'icon'        => 'globe',
      'label'       => $services['web'][0] ?? 'Sites web',
      'short_label' => 'Site vitrine',
      'tagline'     => 'Présenter votre activité, rassurer et générer des demandes de devis.',
      'slug'        => '/'.($slugs['web'] ?? 'creation-site-web'),
      'has_pages'   => true,
      'pages_label' => 'Nombre de pages sur mesure estimé',
      'pages_min'   => 1,
      'pages_max'   => 20,
      'pages_def'   => 5,
      'pages_inc'   => [1, 6, 10, 15],
      'page_unit'   => 140,
      'default_tier'=> 1,
      'included'    => ['Design responsive mobile & ordinateur', 'Formulaire de contact sécurisé & anti-spam', 'Mise en ligne HTTPS & configuration domaine', 'Remise intégrale du code et des accès'],
      'tiers'       => [
        ['id' => 't0', 'name' => $tarifs['web'][1][0][0] ?? 'Essentiel',     'sub' => 'Landing page 1 page percutante',      'min' => $web0,                                'max' => pvs_sim_round10($web0 * 1.22), 'w_min' => 1, 'w_max' => 2],
        ['id' => 't1', 'name' => $tarifs['web'][1][1][0] ?? 'Professionnel', 'sub' => 'Site vitrine complet (jusqu’à 6 p.)', 'min' => $web1,                                'max' => pvs_sim_round10($web1 * 1.24), 'w_min' => 3, 'w_max' => 4],
        ['id' => 't2', 'name' => 'Croissance',                               'sub' => 'Site enrichi (7 à 10 p. + blog)',     'min' => pvs_sim_round10(($web1 + $web2) / 2), 'max' => pvs_sim_round10(($web1 + $web2) / 2 * 1.22), 'w_min' => 4, 'w_max' => 6],
        ['id' => 't3', 'name' => $tarifs['web'][1][2][0] ?? 'Sur mesure',    'sub' => 'Architecture avancée & sur-mesure',   'min' => $web2,                                'max' => pvs_sim_round10($web2 * 1.28), 'w_min' => 5, 'w_max' => 8],
      ],
    ],
    'shop' => [
      'code'        => 'shop',
      'icon'        => 'cart',
      'label'       => $services['shop'][0] ?? 'Boutiques en ligne',
      'short_label' => 'E-commerce',
      'tagline'     => 'Vendre en ligne 24h/24 avec catalogue, panier et paiement sécurisé.',
      'slug'        => '/'.($slugs['shop'] ?? 'creation-boutique-en-ligne'),
      'has_pages'   => true,
      'pages_label' => 'Pages éditoriales & gabarits hors fiches produits',
      'pages_min'   => 3,
      'pages_max'   => 20,
      'pages_def'   => 6,
      'pages_inc'   => [4, 7, 10, 14],
      'page_unit'   => 160,
      'default_tier'=> 0,
      'included'    => ['Catalogue produits & fiches optimisées', 'Paiement en ligne sécurisé (CB, Stripe…)', 'Gestion des commandes, stocks & livraisons', 'E-mails transactionnels automatiques'],
      'tiers'       => [
        ['id' => 't0', 'name' => $tarifs['shop'][1][0][0] ?? 'Démarrage', 'sub' => 'Jusqu’à 50 produits',                 'min' => $shop0,                                 'max' => pvs_sim_round10($shop0 * 1.22), 'w_min' => 3, 'w_max' => 4],
        ['id' => 't1', 'name' => $tarifs['shop'][1][1][0] ?? 'Complète',  'sub' => 'Catalogue illimité, promos & envois', 'min' => $shop1,                                 'max' => pvs_sim_round10($shop1 * 1.22), 'w_min' => 5, 'w_max' => 7],
        ['id' => 't2', 'name' => 'Multi-gammes',                          'sub' => 'Variantes avancées, filtres & B2B',   'min' => pvs_sim_round10(($shop1 + $shop2) / 2), 'max' => pvs_sim_round10(($shop1 + $shop2) / 2 * 1.2), 'w_min' => 6, 'w_max' => 9],
        ['id' => 't3', 'name' => $tarifs['shop'][1][2][0] ?? 'Avancée',   'sub' => 'Parcours sur mesure & flux gestion',  'min' => $shop2,                                 'max' => pvs_sim_round10($shop2 * 1.25), 'w_min' => 8, 'w_max' => 12],
      ],
    ],
    'app' => [
      'code'        => 'app',
      'icon'        => 'bolt',
      'label'       => $services['app'][0] ?? 'Applications sur mesure',
      'short_label' => 'Application métier',
      'tagline'     => 'Remplacer vos tableurs par un outil métier fluide, sécurisé et connecté.',
      'slug'        => '/'.($slugs['app'] ?? 'application-sur-mesure'),
      'has_pages'   => true,
      'pages_label' => 'Nombre d’écrans / vues métiers principaux',
      'pages_min'   => 3,
      'pages_max'   => 30,
      'pages_def'   => 8,
      'pages_inc'   => [5, 10, 16, 24],
      'page_unit'   => 260,
      'default_tier'=> 0,
      'included'    => ['Cadrage fonctionnel & maquettes validées', 'Authentification sécurisée & rôles d’accès', 'Base de données structurée & sauvegardée', 'Code source documenté 100 % à vous'],
      'tiers'       => [
        ['id' => 't0', 'name' => $tarifs['app'][1][0][0] ?? 'Prototype',   'sub' => 'Maquettes + 1er module opérationnel', 'min' => $app0,                                'max' => pvs_sim_round10($app0 * 1.24), 'w_min' => 3,  'w_max' => 5],
        ['id' => 't1', 'name' => $tarifs['app'][1][1][0] ?? 'Application', 'sub' => 'Outil complet, comptes & dashboard',  'min' => $app1,                                'max' => pvs_sim_round10($app1 * 1.22), 'w_min' => 8,  'w_max' => 14],
        ['id' => 't2', 'name' => 'Portail avancé',                         'sub' => 'Multi-profils, exports & workflows',  'min' => pvs_sim_round10(($app1 + $app2) / 2), 'max' => pvs_sim_round10(($app1 + $app2) / 2 * 1.2), 'w_min' => 12, 'w_max' => 18],
        ['id' => 't3', 'name' => $tarifs['app'][1][2][0] ?? 'Plateforme',  'sub' => 'Architecture évolutive & API',        'min' => $app2,                                'max' => pvs_sim_round10($app2 * 1.25), 'w_min' => 16, 'w_max' => 24],
      ],
    ],
    'mobile' => [
      'code'        => 'mobile',
      'icon'        => 'smartphone',
      'label'       => $services['mobile'][0] ?? 'Applications mobiles iOS & Android',
      'short_label' => 'App mobile iOS/Android',
      'tagline'     => 'Concevoir et publier votre application mobile sur App Store et Google Play.',
      'slug'        => '/'.($slugs['mobile'] ?? 'developpement-application-mobile-ios-android'),
      'has_pages'   => true,
      'pages_label' => 'Nombre d’écrans mobiles clés',
      'pages_min'   => 4,
      'pages_max'   => 30,
      'pages_def'   => 10,
      'pages_inc'   => [8, 14, 20, 26],
      'page_unit'   => 210,
      'default_tier'=> 1,
      'included'    => ['Socle cross-plateforme iOS & Android (Flutter / React Native)', 'Prototype mobile cliquable validé avant code', 'API serveur sécurisée & comptes utilisateurs', 'Code source complet & accompagnement stores'],
      'tiers'       => [
        ['id' => 't0', 'name' => $tarifs['mobile'][1][0][0] ?? 'MVP Cross-plateforme',      'sub' => 'Lancement rapide iOS & Android (≤ 8 écrans)', 'min' => $mob0,                                'max' => pvs_sim_round10($mob0 * 1.22), 'w_min' => 4,  'w_max' => 6],
        ['id' => 't1', 'name' => $tarifs['mobile'][1][1][0] ?? 'Application Complète',      'sub' => 'Push, API métier, back-office & capteurs',    'min' => $mob1,                                'max' => pvs_sim_round10($mob1 * 1.22), 'w_min' => 8,  'w_max' => 12],
        ['id' => 't2', 'name' => 'App Métier / SaaS Mobile',                                'sub' => 'Multi-rôles, synchro avancée & analytics',    'min' => pvs_sim_round10(($mob1 + $mob2) / 2), 'max' => pvs_sim_round10(($mob1 + $mob2) / 2 * 1.2), 'w_min' => 11, 'w_max' => 16],
        ['id' => 't3', 'name' => $tarifs['mobile'][1][2][0] ?? 'Écosystème Natif / Avancé', 'sub' => 'Haute performance, temps réel, ERP/IoT',      'min' => $mob2,                                'max' => pvs_sim_round10($mob2 * 1.24), 'w_min' => 14, 'w_max' => 20],
      ],
    ],
    'data' => [
      'code'        => 'data',
      'icon'        => 'database',
      'label'       => $services['data'][0] ?? 'Data Science & Ingénierie des données',
      'short_label' => 'Data Science & BI',
      'tagline'     => 'Unifier vos flux (ETL), piloter vos KPIs en direct et prédire votre activité.',
      'slug'        => '/'.($slugs['data'] ?? 'analyse-ingenierie-donnees-data-science'),
      'has_pages'   => true,
      'pages_label' => 'Sources de données & flux métiers à connecter',
      'pages_min'   => 1,
      'pages_max'   => 15,
      'pages_def'   => 4,
      'pages_inc'   => [3, 6, 9, 12],
      'page_unit'   => 340,
      'default_tier'=> 1,
      'included'    => ['Audit qualité, nettoyage et normalisation des flux', 'Architecture conforme RGPD & accès sécurisés', 'Documentation technique et métier livrée', 'Propriété intégrale des scripts, bases et modèles'],
      'tiers'       => [
        ['id' => 't0', 'name' => $tarifs['data'][1][0][0] ?? 'Audit Data & BI',   'sub' => '1–3 sources + dashboard KPIs interactif',     'min' => $data0,                                 'max' => pvs_sim_round10($data0 * 1.24), 'w_min' => 2, 'w_max' => 3],
        ['id' => 't1', 'name' => $tarifs['data'][1][1][0] ?? 'Ingénierie & ETL',  'sub' => 'Pipelines automatisés & Data Warehouse',      'min' => $data1,                                 'max' => pvs_sim_round10($data1 * 1.22), 'w_min' => 4, 'w_max' => 6],
        ['id' => 't2', 'name' => 'Plateforme BI & Gouvernance',                   'sub' => 'Multi-entités, alertes & reporting automatisé','min' => pvs_sim_round10(($data1 + $data2) / 2), 'max' => pvs_sim_round10(($data1 + $data2) / 2 * 1.2), 'w_min' => 5, 'w_max' => 8],
        ['id' => 't3', 'name' => $tarifs['data'][1][2][0] ?? 'Data Science & IA', 'sub' => 'Modèles prédictifs ML & API en production',   'min' => $data2,                                 'max' => pvs_sim_round10($data2 * 1.24), 'w_min' => 6, 'w_max' => 10],
      ],
    ],
    'ai' => [
      'code'        => 'ai',
      'icon'        => 'spark',
      'label'       => $services['ai'][0] ?? 'Assistants IA et automatisation',
      'short_label' => 'Chatbot IA & Auto',
      'tagline'     => 'Répondre à vos prospects 24h/24 et automatiser vos tâches répétitives.',
      'slug'        => '/'.($slugs['ai'] ?? 'chatbot-ia-et-automatisation'),
      'has_pages'   => false,
      'pages_label' => '',
      'pages_min'   => 1,
      'pages_max'   => 1,
      'pages_def'   => 1,
      'pages_inc'   => [1, 1, 1, 1],
      'page_unit'   => 0,
      'default_tier'=> 0,
      'included'    => ['Intégration soignée à votre charte graphique', 'Garde-fous métier & réponses maîtrisées', 'Capture de prospects / prise de rendez-vous', 'Transmission fluide vers votre équipe humaine'],
      'tiers'       => [
        ['id' => 't0', 'name' => $tarifs['ai'][1][0][0] ?? 'Chatbot',            'sub' => 'Questions fréquentes & capture leads', 'min' => $ai0,                         'max' => pvs_sim_round10($ai0 * 1.24),    'w_min' => 1, 'w_max' => 2],
        ['id' => 't1', 'name' => $tarifs['ai'][1][2][0] ?? 'Automatisation',     'sub' => 'Flux automatisés entre vos outils',    'min' => $aiMid,                       'max' => pvs_sim_round10($aiMid * 1.25),  'w_min' => 2, 'w_max' => 4],
        ['id' => 't2', 'name' => $tarifs['ai'][1][1][0] ?? 'Assistant connecté', 'sub' => 'Connecté à vos documents (RAG) & RDV', 'min' => $aiHigh,                      'max' => pvs_sim_round10($aiHigh * 1.24), 'w_min' => 3, 'w_max' => 5],
        ['id' => 't3', 'name' => 'Écosystème IA sur mesure',                     'sub' => 'Assistant RAG + automatisations CRM',  'min' => pvs_sim_round10($aiHigh * 1.55), 'max' => pvs_sim_round10($aiHigh * 1.9), 'w_min' => 5, 'w_max' => 8],
      ],
    ],
    'ux' => [
      'code'        => 'ux',
      'icon'        => 'user',
      'label'       => $services['ux'][0] ?? 'Design d’interface',
      'short_label' => 'Design UI/UX',
      'tagline'     => 'Concevoir et valider vos écrans sur prototype avant le développement.',
      'slug'        => '/'.($slugs['ux'] ?? 'design-ui-ux'),
      'has_pages'   => true,
      'pages_label' => 'Nombre d’écrans clés à maquetter',
      'pages_min'   => 3,
      'pages_max'   => 25,
      'pages_def'   => 8,
      'pages_inc'   => [4, 10, 18, 25],
      'page_unit'   => 130,
      'default_tier'=> 1,
      'included'    => ['Parcours orientés clarté et conversion', 'Maquettes responsive mobile & desktop', 'Prototype interactif cliquable', 'Fichiers sources et composants organisés'],
      'tiers'       => [
        ['id' => 't0', 'name' => $tarifs['ux'][1][0][0] ?? 'Audit UX/UI',   'sub' => 'Analyse complète & plan d’action',      'min' => $ux0, 'max' => pvs_sim_round10($ux0 * 1.22), 'w_min' => 1, 'w_max' => 1],
        ['id' => 't1', 'name' => $tarifs['ux'][1][1][0] ?? 'Maquettes',     'sub' => 'Parcours complets & prototype Figma',   'min' => $ux1, 'max' => pvs_sim_round10($ux1 * 1.24), 'w_min' => 2, 'w_max' => 4],
        ['id' => 't2', 'name' => $tarifs['ux'][1][2][0] ?? 'Design system', 'sub' => 'Bibliothèque complète & documentation', 'min' => $ux2, 'max' => pvs_sim_round10($ux2 * 1.24), 'w_min' => 4, 'w_max' => 6],
      ],
    ],
  ];

  $options = [
    'payment' => [
      'id'            => 'payment',
      'label'         => 'Paiement en ligne & mobile (CB / Stripe / Apple & Google Pay)',
      'desc'          => 'Encaissement sécurisé sur site ou in-app, acomptes, abonnements ou facturation.',
      'min'           => 550,
      'max'           => 750,
      'w_add'         => 1,
      'included_for'  => ['shop'],
      'only_for'      => ['web', 'shop', 'app', 'mobile', 'ai'],
    ],
    'multilang' => [
      'id'            => 'multilang',
      'label'         => 'Site ou application multilingue',
      'desc'          => 'Sélecteur de langues (FR / EN…), fichiers de traduction et balises SEO hreflang.',
      'min'           => 390,
      'max'           => 550,
      'w_add'         => 1,
      'included_for'  => [],
      'only_for'      => ['web', 'shop', 'app', 'mobile', 'ai', 'ux'],
    ],
    'seo' => [
      'id'            => 'seo',
      'label'         => 'SEO avancé & visibilité Google',
      'desc'          => 'Étude de mots-clés métiers, données structurées Schema.org, maillage et Core Web Vitals.',
      'min'           => 450,
      'max'           => 650,
      'w_add'         => 1,
      'included_for'  => [],
      'only_for'      => ['web', 'shop'],
    ],
    'content' => [
      'id'            => 'content',
      'label'         => 'Rédaction & préparation des contenus',
      'desc'          => 'Rédaction persuasive de vos pages avec vous, hiérarchie éditoriale et iconographie.',
      'min'           => 350,
      'max'           => 520,
      'w_add'         => 1,
      'included_for'  => [],
      'only_for'      => ['web', 'shop', 'ux'],
    ],
    'ai_module' => [
      'id'            => 'ai_module',
      'label'         => 'Assistant / Chatbot IA intégré',
      'desc'          => 'Réponses instantanées 24h/24 sur vos offres/données et qualification de prospects.',
      'min'           => 790,
      'max'           => 990,
      'w_add'         => 1,
      'included_for'  => ['ai'],
      'only_for'      => ['web', 'shop', 'app', 'mobile', 'data', 'ai'],
    ],
    'api_crm' => [
      'id'            => 'api_crm',
      'label'         => 'Connexion CRM / ERP / API métiers',
      'desc'          => 'Synchronisation automatique avec votre CRM, agenda, outil de gestion ou ERP.',
      'min'           => 590,
      'max'           => 890,
      'w_add'         => 1,
      'included_for'  => [],
      'only_for'      => ['web', 'shop', 'app', 'mobile', 'data', 'ai'],
    ],
    'native_dual' => [
      'id'            => 'native_dual',
      'label'         => 'Double natif pur (Swift iOS + Kotlin Android)',
      'desc'          => 'Deux bases natives distinctes au lieu du socle cross-plateforme inclus (usages 3D/BLE intensifs).',
      'min'           => 2600,
      'max'           => 3400,
      'w_add'         => 3,
      'included_for'  => [],
      'only_for'      => ['mobile'],
    ],
    'offline_sync' => [
      'id'            => 'offline_sync',
      'label'         => 'Mode hors-ligne chiffré & synchronisation terrain',
      'desc'          => 'Base locale SQLite chiffrée pour interventions sans réseau et synchro différée.',
      'min'           => 790,
      'max'           => 1090,
      'w_add'         => 1,
      'included_for'  => [],
      'only_for'      => ['mobile'],
    ],
    'push_stores' => [
      'id'            => 'push_stores',
      'label'         => 'Notifications push segmentées & ASO Stores complet',
      'desc'          => 'Scénarios push iOS/Android + visuels de présentation App Store & Google Play.',
      'min'           => 590,
      'max'           => 850,
      'w_add'         => 1,
      'included_for'  => [],
      'only_for'      => ['mobile'],
    ],
    'data_warehouse' => [
      'id'            => 'data_warehouse',
      'label'         => 'Data Warehouse Cloud souverain & historisation',
      'desc'          => 'Entrepôt analytique SQL/Cloud haute performance hébergé en UE avec sauvegardes.',
      'min'           => 1190,
      'max'           => 1590,
      'w_add'         => 2,
      'included_for'  => [],
      'only_for'      => ['data'],
    ],
    'ml_predictive' => [
      'id'            => 'ml_predictive',
      'label'         => 'Modèle prédictif Machine Learning sur mesure',
      'desc'          => 'Prévision des ventes/stocks, détection de churn ou scoring prospect exposé par API.',
      'min'           => 1590,
      'max'           => 2190,
      'w_add'         => 2,
      'included_for'  => [],
      'only_for'      => ['data'],
    ],
    'data_alerts' => [
      'id'            => 'data_alerts',
      'label'         => 'Alertes d’anomalies temps réel & gouvernance RGPD',
      'desc'          => 'Notifications automatiques (e-mail, Slack, Teams), anonymisation et dictionnaire de données.',
      'min'           => 650,
      'max'           => 920,
      'w_add'         => 1,
      'included_for'  => [],
      'only_for'      => ['data'],
    ],
  ];

  // Forfaits de maintenance mensuels directement extraits de $tarifs['maint']
  $maintPlans = [
    [
      'id'    => 'none',
      'name'  => 'Sans forfait (autonomie)',
      'price' => 0,
      'desc'  => 'Vous gérez votre outil librement après livraison (aucun abonnement obligatoire).',
    ],
  ];
  foreach (($tarifs['maint'][1] ?? []) as $mi => $mo) {
    if (!isset($mo[0], $mo[1])) continue;
    $maintPlans[] = [
      'id'       => 'm'.$mi,
      'name'     => (string)$mo[0],
      'price'    => (int)$mo[1],
      'featured' => !empty($mo[4]),
      'desc'     => implode(' · ', array_map('strval', $mo[3] ?? [])),
    ];
  }

  $urgencies = [
    'standard' => ['id' => 'standard', 'label' => 'Calendrier standard',    'sub' => 'Rythme optimal, sans surcoût',              'mult' => 1.0,  'time_mult' => 1.0],
    'fast'     => ['id' => 'fast',     'label' => 'Prioritaire / Accéléré', 'sub' => 'Créneau dédié rapide (+15 % sur le projet)', 'mult' => 1.15, 'time_mult' => 0.75],
  ];

  return [
    'services'    => $svcMap,
    'options'     => $options,
    'maintenance' => $maintPlans,
    'urgencies'   => $urgencies,
    'vat_rate'    => 0.20,
  ];
}

function pvs_sim_format_delay(int $wMin, int $wMax): string {
  $wMin = max(1, $wMin);
  $wMax = max($wMin, $wMax);
  if ($wMin >= 9) {
    $mMin = max(2, (int)floor($wMin / 4));
    $mMax = max($mMin + 1, (int)ceil($wMax / 4));
    return $mMin.' à '.$mMax.' mois';
  }
  if ($wMin === $wMax) {
    return $wMin === 1 ? '1 semaine environ' : $wMin.' semaines environ';
  }
  return $wMin.' à '.$wMax.' semaines';
}

/**
 * Calcule de manière déterministe la fourchette HT/TTC, le délai, le détail ligne par ligne
 * et la formule recommandée à partir des choix du visiteur.
 *
 * @param array<string, mixed> $input
 * @return array<string, mixed>
 */
function pvs_sim_compute(array $input, array $services, array $tarifs, array $slugs): array {
  $schema = pvs_sim_schema($services, $tarifs, $slugs);

  $svcCode = (string)($input['service'] ?? 'web');
  if (!isset($schema['services'][$svcCode])) $svcCode = 'web';
  $svc = $schema['services'][$svcCode];

  $tiers = $svc['tiers'];
  $tierIdx = isset($input['tier']) && is_numeric($input['tier']) ? (int)$input['tier'] : (int)$svc['default_tier'];
  $tierIdx = max(0, min(count($tiers) - 1, $tierIdx));
  $tier = $tiers[$tierIdx];

  $lines = [];
  $minHT = (int)$tier['min'];
  $maxHT = (int)$tier['max'];
  $wMin  = (int)$tier['w_min'];
  $wMax  = (int)$tier['w_max'];

  $lines[] = [
    'title' => $svc['label'].' — Palier '.trim((string)$tier['name']),
    'sub'   => (string)$tier['sub'],
    'delay' => pvs_sim_format_delay($wMin, $wMax),
    'min'   => $minHT,
    'max'   => $maxHT,
    'kind'  => 'base',
  ];

  // Ajustement selon le curseur de pages / écrans au-delà du quota inclus dans le palier
  $pagesCount = (int)$svc['pages_def'];
  if (!empty($svc['has_pages'])) {
    $rawPages = isset($input['pages']) && is_numeric($input['pages']) ? (int)$input['pages'] : (int)$svc['pages_def'];
    $pagesCount = max((int)$svc['pages_min'], min((int)$svc['pages_max'], $rawPages));
    $incPages = (int)($svc['pages_inc'][$tierIdx] ?? $svc['pages_def']);
    if ($pagesCount > $incPages) {
      $extraPages = $pagesCount - $incPages;
      $unit = (int)$svc['page_unit'];
      $pMin = $extraPages * $unit;
      $pMax = pvs_sim_round10($pMin * 1.25);
      $pWeeks = $extraPages >= 6 ? 2 : ($extraPages >= 3 ? 1 : 0);
      $minHT += $pMin;
      $maxHT += $pMax;
      $wMin  += ($extraPages >= 6 ? 1 : 0);
      $wMax  += $pWeeks;
      $unitLbl = $svcCode === 'data'
        ? 'source'.($extraPages > 1 ? 's' : '').' de données supplémentaire'.($extraPages > 1 ? 's' : '')
        : ($svcCode === 'mobile' || $svcCode === 'app' || $svcCode === 'ux'
          ? 'écran'.($extraPages > 1 ? 's' : '').' supplémentaire'.($extraPages > 1 ? 's' : '')
          : 'page'.($extraPages > 1 ? 's' : '').' supplémentaire'.($extraPages > 1 ? 's' : ''));
      $lines[] = [
        'title' => '+ '.$extraPages.' '.$unitLbl,
        'sub'   => 'Volume total sélectionné : '.$pagesCount.' ('.$incPages.' inclus dans ce palier)',
        'delay' => $pWeeks > 0 ? '+'.$pWeeks.' sem.' : 'Inclus',
        'min'   => $pMin,
        'max'   => $pMax,
        'kind'  => 'pages',
      ];
    }
  }

  // Options cochées
  $rawOpts = is_array($input['options'] ?? null) ? $input['options'] : [];
  $selectedOpts = [];
  $optWeeksTotal = 0;
  foreach ($rawOpts as $optKey) {
    $optKey = (string)$optKey;
    if (!isset($schema['options'][$optKey]) || isset($selectedOpts[$optKey])) continue;
    $opt = $schema['options'][$optKey];
    if (!empty($opt['only_for']) && is_array($opt['only_for']) && !in_array($svcCode, $opt['only_for'], true)) continue;
    $selectedOpts[$optKey] = true;

    if (in_array($svcCode, $opt['included_for'], true)) {
      $lines[] = [
        'title' => $opt['label'],
        'sub'   => 'Déjà inclus nativement dans votre formule '.$svc['short_label'],
        'delay' => 'Inclus',
        'min'   => 0,
        'max'   => 0,
        'kind'  => 'included',
      ];
      continue;
    }

    $minHT += (int)$opt['min'];
    $maxHT += (int)$opt['max'];
    $optWeeksTotal += (int)$opt['w_add'];
    $lines[] = [
      'title' => $opt['label'],
      'sub'   => $opt['desc'],
      'delay' => '+'.(int)$opt['w_add'].' sem.',
      'min'   => (int)$opt['min'],
      'max'   => (int)$opt['max'],
      'kind'  => 'option',
    ];
  }

  if ($optWeeksTotal > 0) {
    $wMin += (int)floor($optWeeksTotal * 0.5);
    $wMax += $optWeeksTotal;
  }

  // Cadence / urgence
  $urgKey = (string)($input['urgency'] ?? 'standard');
  if (!isset($schema['urgencies'][$urgKey])) $urgKey = 'standard';
  $urg = $schema['urgencies'][$urgKey];
  if ($urg['mult'] > 1.0) {
    $uMin = (int)round($minHT * ($urg['mult'] - 1.0) / 10) * 10;
    $uMax = (int)round($maxHT * ($urg['mult'] - 1.0) / 10) * 10;
    $minHT += $uMin;
    $maxHT += $uMax;
    $wMin = max(1, (int)floor($wMin * $urg['time_mult']));
    $wMax = max($wMin, (int)ceil($wMax * $urg['time_mult']));
    $lines[] = [
      'title' => 'Cadence prioritaire (mobilisation accélérée)',
      'sub'   => 'Organisation dédiée pour raccourcir le planning de livraison',
      'delay' => 'Accéléré',
      'min'   => $uMin,
      'max'   => $uMax,
      'kind'  => 'urgency',
    ];
  }

  // Arrondi propre à la dizaine d'euros
  $minHT = (int)(round($minHT / 10) * 10);
  $maxHT = max($minHT + 150, (int)(round($maxHT / 10) * 10));

  $vatRate = (float)$schema['vat_rate'];
  $minTTC  = (int)round($minHT * (1 + $vatRate));
  $maxTTC  = (int)round($maxHT * (1 + $vatRate));

  // Forfait de maintenance mensuel (facturé à part du coût projet)
  $maintId = (string)($input['maintenance'] ?? 'none');
  $maintPlan = $schema['maintenance'][0];
  foreach ($schema['maintenance'] as $mp) {
    if ($mp['id'] === $maintId) { $maintPlan = $mp; break; }
  }

  // Correspondance avec le code budget de pages/contact.php
  $contactBudget = $minHT <= 1500 ? 's' : ($minHT <= 4000 ? 'm' : ($minHT <= 10000 ? 'l' : 'xl'));
  $contactDelai  = $urgKey === 'fast' ? 'asap' : ($wMax <= 8 ? 'court' : 'long');

  return [
    'service_code'      => $svcCode,
    'service_label'     => (string)$svc['label'],
    'service_short'     => (string)$svc['short_label'],
    'service_slug'      => (string)$svc['slug'],
    'tier_index'        => $tierIdx,
    'tier_name'         => trim((string)$tier['name']),
    'tier_sub'          => (string)$tier['sub'],
    'has_pages'         => !empty($svc['has_pages']),
    'pages_count'       => $pagesCount,
    'selected_options'  => array_keys($selectedOpts),
    'urgency_key'       => $urgKey,
    'urgency_label'     => (string)$urg['label'],
    'min_ht'            => $minHT,
    'max_ht'            => $maxHT,
    'min_ttc'           => $minTTC,
    'max_ttc'           => $maxTTC,
    'vat_min'           => $minTTC - $minHT,
    'vat_max'           => $maxTTC - $maxHT,
    'weeks_min'         => $wMin,
    'weeks_max'         => $wMax,
    'delay_label'       => pvs_sim_format_delay($wMin, $wMax),
    'maintenance'       => $maintPlan,
    'included_pillars'  => $svc['included'],
    'lines'             => $lines,
    'contact_budget'    => $contactBudget,
    'contact_delai'     => $contactDelai,
  ];
}

/**
 * Construit un récapitulatif texte clair pour contact_requests et les e-mails de notification.
 */
function pvs_sim_text_summary(array $calc, string $ref, string $note = ''): string {
  $fmt = static fn(int $n): string => number_format($n, 0, ',', ' ').' €';
  $out = [];
  $out[] = 'Référence estimation : '.$ref;
  $out[] = 'Besoin principal : '.$calc['service_label'].' (Palier '.$calc['tier_name'].')';
  if (!empty($calc['has_pages'])) {
    $out[] = 'Volume estimé : '.$calc['pages_count'].' pages / écrans';
  }
  $out[] = 'Fourchette budgétaire estimée : '.$fmt($calc['min_ht']).' à '.$fmt($calc['max_ht']).' HT ('.$fmt($calc['min_ttc']).' à '.$fmt($calc['max_ttc']).' TTC)';
  $out[] = 'Délai prévisionnel : '.$calc['delay_label'].' ('.$calc['urgency_label'].')';
  $mp = $calc['maintenance'];
  $out[] = 'Maintenance mensuelle : '.($mp['price'] > 0 ? 'Forfait '.$mp['name'].' ('.$fmt((int)$mp['price']).' HT/mois)' : 'Sans forfait mensuel (autonomie)');
  $out[] = '';
  $out[] = 'Détail des postes sélectionnés :';
  foreach ($calc['lines'] as $l) {
    $priceTxt = ($l['min'] === 0 && $l['max'] === 0)
      ? 'Inclus'
      : ($l['min'] === $l['max'] ? $fmt($l['min']).' HT' : $fmt($l['min']).' – '.$fmt($l['max']).' HT');
    $out[] = '• '.$l['title'].' : '.$priceTxt.' ('.$l['delay'].')';
  }
  if ($note !== '') {
    $out[] = '';
    $out[] = 'Précisions du visiteur :';
    $out[] = $note;
  }
  return implode("\n", $out);
}
