<?php
declare(strict_types=1);

// Moteur hybride Guidé + RAG local (100 % gratuit, auto-hébergé en PHP, 0 facturation ni clé API externe).
// Indexe en temps réel les données du site : catalogue & tarifs, FAQ, articles de blog, réalisations,
// pages éditoriales et informations officielles Prime Vision Solutions.

function pvs_rag_norm(string $s): string {
  $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
  $s = mb_strtolower($s, 'UTF-8');
  $s = strtr($s, [
    'à'=>'a','â'=>'a','ä'=>'a','á'=>'a',
    'é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
    'î'=>'i','ï'=>'i','í'=>'i',
    'ô'=>'o','ö'=>'o','ó'=>'o',
    'ù'=>'u','û'=>'u','ü'=>'u','ú'=>'u',
    'ç'=>'c','œ'=>'oe','æ'=>'ae',
    '’'=>' ','\''=>' ','-'=>' ','/'=>' ',
  ]);
  $s = (string)preg_replace('/[^a-z0-9€]+/u', ' ', $s);
  return trim((string)preg_replace('/\s+/', ' ', $s));
}

function pvs_rag_stem(string $w): string {
  $len = strlen($w);
  if ($len <= 3) return $w;
  foreach (['issements','issement','isations','isation','ements','ement','ations','ation','ateurs','ateur','trices','trice','ences','ence','iques','ique','euses','euse','ables','able','aires','aire'] as $suf) {
    $sl = strlen($suf);
    if ($len > $sl + 2 && str_ends_with($w, $suf)) return substr($w, 0, -$sl);
  }
  if ($len > 4 && str_ends_with($w, 'aux')) return substr($w, 0, -3).'al';
  if ($len > 4 && (str_ends_with($w, 'er') || str_ends_with($w, 'ir') || str_ends_with($w, 'es'))) return substr($w, 0, -2);
  if ($len > 3 && (str_ends_with($w, 's') || str_ends_with($w, 'x') || str_ends_with($w, 'e'))) return substr($w, 0, -1);
  return $w;
}

/** @return list<string> */
function pvs_rag_tokens(string $text): array {
  static $stop = [
    'le'=>1,'la'=>1,'les'=>1,'un'=>1,'une'=>1,'des'=>1,'du'=>1,'de'=>1,'au'=>1,'aux'=>1,'ce'=>1,'cet'=>1,'cette'=>1,'ces'=>1,
    'mon'=>1,'ton'=>1,'son'=>1,'ma'=>1,'ta'=>1,'sa'=>1,'mes'=>1,'tes'=>1,'ses'=>1,'notre'=>1,'votre'=>1,'nos'=>1,'vos'=>1,'leur'=>1,'leurs'=>1,
    'je'=>1,'tu'=>1,'il'=>1,'elle'=>1,'on'=>1,'nous'=>1,'vous'=>1,'ils'=>1,'elles'=>1,'moi'=>1,'toi'=>1,'soi'=>1,'qui'=>1,'que'=>1,'quoi'=>1,
    'dont'=>1,'ou'=>1,'et'=>1,'mais'=>1,'donc'=>1,'or'=>1,'ni'=>1,'car'=>1,'dans'=>1,'sur'=>1,'sous'=>1,'avec'=>1,'sans'=>1,'pour'=>1,'par'=>1,
    'en'=>1,'vers'=>1,'chez'=>1,'entre'=>1,'est'=>1,'sont'=>1,'etre'=>1,'avoir'=>1,'ai'=>1,'as'=>1,'avez'=>1,'ont'=>1,'fait'=>1,'faire'=>1,
    'peut'=>1,'peux'=>1,'pouvez'=>1,'voudrais'=>1,'veux'=>1,'voulez'=>1,'aimerais'=>1,'souhaite'=>1,'souhaitez'=>1,'bonjour'=>1,'salut'=>1,
    'bonsoir'=>1,'svp'=>1,'stp'=>1,'merci'=>1,'plus'=>1,'tres'=>1,'tout'=>1,'tous'=>1,'toute'=>1,'toutes'=>1,'comme'=>1,'aussi'=>1,'bien'=>1,
    'comment'=>1,'quel'=>1,'quelle'=>1,'quels'=>1,'quelles'=>1,'estce'=>1,'il'=>1,'ya'=>1,'ca'=>1,'cela'=>1,'cest'=>1,
  ];
  static $typoDict = [
    'tarif','prix','devis','delai','site','vitrine','boutique','ecommerce','application','logiciel','mobile','android','iphone','donnees','data',
    'chatbot','automatisation','design','maquette','maintenance','securite','referencement','contact','projet','realisation',
  ];
  $norm = pvs_rag_norm($text);
  if ($norm === '') return [];
  $raw = explode(' ', $norm);
  $out = [];
  foreach ($raw as $w) {
    if ($w === '' || isset($stop[$w]) || (strlen($w) < 2 && $w !== '€')) continue;
    // Correction souple des fautes de frappe courantes sur les mots-clés métiers
    if (strlen($w) >= 5 && !ctype_digit($w)) {
      foreach ($typoDict as $cand) {
        if (abs(strlen($w) - strlen($cand)) <= 2 && levenshtein($w, $cand) === 1) { $w = $cand; break; }
      }
    }
    $out[] = pvs_rag_stem($w);
  }
  // Expansion sémantique métier (synonymes français -> concepts communs)
  $joined = ' '.$norm.' ';
  $syn = [
    'tarif'      => ['prix','cout','coute','combien','budget','factur','forfait','cher','euro','€','offre','formule'],
    'delai'      => ['temps','duree','semaine','mois','rapid','urgent','livraison','quand','planning'],
    'boutiqu'    => ['ecommerce','e commerce','marchand','vendre','vente','panier','catalogue','stripe','paiement','shop','produit'],
    'site'       => ['vitrine','internet','web','landing','page','wordpress','refonte'],
    'applic'     => ['appli','logiciel','saas','metier','outil','crm','erp','portail','intranet','tableur','excel','dashboard'],
    'mobil'      => ['ios','iphone','ipad','android','flutter','react native','cross plateforme','app store','google play','play store','smartphone'],
    'data'       => ['donnees','data science','ingenierie','etl','pipeline','warehouse','entrepot','bi','power bi','analytique','predictif','machine learning','kpi'],
    'chatbot'    => ['ia','intelligence artificielle','assistant','bot','agent','automatis','rag','gpt'],
    'design'     => ['ux','ui','maquette','figma','prototype','ergonom','charte','interface'],
    'maintenanc' => ['securit','sauvegard','mise a jour','support','bug','panne','evolu','mensuel','devops','heberg'],
    'referenc'   => ['seo','google','visibilite','trafic','mots cles'],
    'propriet'   => ['code source','appartient','acces','liberte','otage','engagement'],
  ];
  foreach ($syn as $canonical => $triggers) {
    foreach ($triggers as $tr) {
      if (str_contains($joined, ' '.$tr) || str_contains($norm, $tr)) {
        $out[] = $canonical;
        break;
      }
    }
  }
  return array_values(array_unique($out));
}

function pvs_rag_detect_service(string $norm, ?string $fallback = null): ?string {
  $scores = ['web'=>0, 'shop'=>0, 'app'=>0, 'mobile'=>0, 'ai'=>0, 'data'=>0, 'ux'=>0, 'maint'=>0];
  $map = [
    'mobile'=> ['application mobile'=>6,'appli mobile'=>6,'app mobile'=>6,'ios'=>5,'iphone'=>5,'android'=>5,'flutter'=>5,'react native'=>5,'cross plateforme'=>5,'app store'=>5,'google play'=>5,'play store'=>5,'mobile'=>3,'smartphone'=>3],
    'data'  => ['data science'=>6,'ingenierie des donnees'=>6,'integration de donnees'=>6,'analyse de donnees'=>6,'etl'=>5,'pipeline'=>5,'data warehouse'=>5,'entrepot de donnees'=>5,'business intelligence'=>5,'power bi'=>5,'machine learning'=>5,'predictif'=>4,'donnees'=>4,'data'=>4,'kpi'=>3],
    'shop'  => ['boutique'=>4,'ecommerce'=>5,'e commerce'=>5,'vendre en ligne'=>5,'catalogue'=>3,'panier'=>4,'paiement en ligne'=>4,'marchand'=>4,'shop'=>3,'produit'=>2],
    'ai'    => ['chatbot'=>5,'intelligence artificielle'=>5,'ia'=>4,'assistant'=>4,'automatisation'=>5,'automatiser'=>5,'agent'=>3,'rag'=>4],
    'app'   => ['application'=>4,'appli'=>3,'logiciel'=>5,'sur mesure'=>2,'metier'=>3,'saas'=>4,'portail'=>4,'espace client'=>3,'tableur'=>4,'excel'=>4,'tableau de bord'=>3,'crm'=>3],
    'ux'    => ['ux'=>5,'ui'=>5,'maquette'=>5,'prototype'=>4,'figma'=>4,'design system'=>5,'audit ergonomique'=>5,'ergonomie'=>4,'design'=>3,'charte'=>3],
    'maint' => ['maintenance'=>5,'sauvegarde'=>4,'securite'=>3,'mise a jour'=>4,'forfait mensuel'=>4,'panne'=>3,'devops'=>4,'disponibilite'=>3],
    'web'   => ['site internet'=>5,'site vitrine'=>5,'site web'=>5,'creation de site'=>5,'refonte'=>3,'seo'=>2,'referencement'=>2,'site'=>2],
  ];
  $padded = ' '.$norm.' ';
  foreach ($map as $svc => $kws) {
    foreach ($kws as $kw => $pts) {
      if (str_contains($padded, ' '.$kw.' ') || str_contains($norm, $kw)) $scores[$svc] += $pts;
    }
  }
  arsort($scores);
  $top = array_key_first($scores);
  if ($top !== null && $scores[$top] >= 2) return $top;
  return ($fallback !== null && isset($scores[$fallback])) ? $fallback : null;
}

/** @return array<int, array<string, mixed>> */
function pvs_rag_corpus(array $services, array $slugs, array $tarifs, array $faq): array {
  $docs = [];
  $fmtPrice = static fn(int $n): string => number_format($n, 0, ',', ' ').' € HT';

  // 1. Vue d'ensemble des 6 services et tarifs de départ
  $overviewLines = [];
  foreach ($services as $code => $s) {
    $firstOffer = $tarifs[$code][1][0] ?? null;
    $suf = (string)($tarifs[$code][0] ?? '');
    $priceTxt = $firstOffer ? 'à partir de '.$fmtPrice((int)$firstOffer[1]).$suf : 'sur devis';
    $overviewLines[] = '• **'.$s[0].'** ('.$priceTxt.') : '.$s[1];
  }
  $svcCount = count($services);
  $docs[] = [
    'id'      => 'overview:services',
    'type'    => 'catalogue',
    'source'  => 'Catalogue & Tarifs',
    'service' => null,
    'title'   => 'Nos '.$svcCount.' domaines d’expertise et tarifs de départ',
    'url'     => '/services',
    'url_lbl' => 'Explorer tous nos services',
    'keywords'=> 'services offres prestations catalogue que faites vous tarifs prix agence prime vision solutions mobile data science ios android',
    'text'    => "Prime Vision Solutions accompagne les TPE et PME sur {$svcCount} expertises complémentaires :\n".implode("\n", $overviewLines)."\nChaque projet débute par un cadrage gratuit et un devis écrit détaillé sans engagement.",
  ];

  $docs[] = [
    'id'      => 'tool:simulateur',
    'type'    => 'catalogue',
    'source'  => 'Simulateur de budget',
    'service' => null,
    'title'   => 'Simulateur interactif de budget & export devis PDF',
    'url'     => '/simulateur',
    'url_lbl' => 'Ouvrir le simulateur de budget',
    'keywords'=> 'simulateur simulation estimer estimation calculer calculateur devis pdf telecharger en ligne temps reel',
    'text'    => "Vous pouvez estimer votre projet en direct sur notre **Simulateur interactif de budget** (`/simulateur`) :\n• Choisissez votre besoin (site vitrine, e-commerce, application mobile iOS/Android, application métier, Data Science & BI, chatbot IA) et vos options.\n• Obtenez immédiatement votre **fourchette budgétaire HT/TTC** et votre **délai estimatif**.\n• **Téléchargez votre devis estimatif en PDF** ou transmettez-le en un clic à notre équipe.",
  ];

  $docs[] = [
    'id'      => 'tool:simulateur-mobile',
    'type'    => 'catalogue',
    'source'  => 'Simulateur App Mobile',
    'service' => 'mobile',
    'title'   => 'Simulateur visuel d’application mobile iOS, Android & Cross-plateforme',
    'url'     => '/simulateur-mobile',
    'url_lbl' => 'Ouvrir le simulateur d’app mobile',
    'keywords'=> 'simulateur mobile configurateur application ios iphone android flutter react native apercu ecran store budget',
    'text'    => "Testez notre **Simulateur visuel d’application mobile** (`/simulateur-mobile`) :\n• Choisissez la cible (iOS + Android cross-plateforme Flutter/React Native, iOS seul, Android seul ou double natif Swift/Kotlin).\n• Activez vos écrans et modules (notifications push, mode hors-ligne, caméra/QR, GPS, paiement Apple/Google Pay, API & back-office, publication stores).\n• Visualisez l’aperçu en direct sur smartphone et obtenez instantanément le budget HT marché et le planning de livraison.",
  ];

  // 2. Fiches détaillées par service + grilles tarifaires + délais
  foreach ($services as $code => $s) {
    $url = '/'.($slugs[$code] ?? 'services');
    $suf = (string)($tarifs[$code][0] ?? '');
    $offers = $tarifs[$code][1] ?? [];
    $offerBullets = [];
    $cards = [];
    foreach ($offers as $of) {
      if (!isset($of[0], $of[1])) continue;
      $oName = (string)$of[0];
      $oPrice = $fmtPrice((int)$of[1]).$suf;
      $oDelay = trim((string)($of[2] ?? ''));
      $oFeats = implode(', ', array_map('strval', $of[3] ?? []));
      $offerBullets[] = '• **'.$oName.'** — dès **'.$oPrice.'**'.($oDelay !== '' ? ' (*'.$oDelay.'*)' : '').' : '.$oFeats;
      $cards[] = [
        'title' => $oName.' · '.$oPrice,
        'meta'  => ($oDelay !== '' ? 'Délai : '.$oDelay.' · ' : '').$oFeats,
        'url'   => '/tarifs#'.$code,
      ];
    }
    $feats = implode(' · ', array_map('strval', $s[2] ?? []));
    $docs[] = [
      'id'      => 'service:'.$code,
      'type'    => 'service',
      'source'  => 'Service & Tarifs',
      'service' => $code,
      'title'   => (string)$s[0],
      'url'     => $url,
      'url_lbl' => 'Voir la page '.$s[0],
      'cards'   => $cards,
      'keywords'=> $s[0].' '.$s[1].' '.$feats.' tarif prix cout delai offre devis '.$code,
      'text'    => '**'.$s[0].'** — '.$s[1]."\nCe que cela inclut : ".$feats.".\n\n**Nos formules indicatives :**\n".implode("\n", $offerBullets)."\nLes tarifs sont affichés hors taxes ; un devis écrit précis vous est remis avant tout démarrage.",
    ];
  }

  // 3. Questions fréquentes (FAQ officielle du catalogue)
  foreach ($faq as $idx => $qa) {
    if (!isset($qa[0], $qa[1])) continue;
    $docs[] = [
      'id'      => 'faq:'.$idx,
      'type'    => 'faq',
      'source'  => 'FAQ officielle',
      'service' => null,
      'title'   => (string)$qa[0],
      'url'     => '/tarifs',
      'url_lbl' => 'Consulter les tarifs & FAQ',
      'keywords'=> $qa[0].' '.$qa[1],
      'text'    => '**'.$qa[0]."**\n".$qa[1],
    ];
  }

  // 4. Méthode de travail, propriété du code, localisation et engagements
  $docs[] = [
    'id'      => 'agency:method',
    'type'    => 'agency',
    'source'  => 'Méthode Prime Vision',
    'service' => null,
    'title'   => 'Comment se déroule un projet avec Prime Vision Solutions ?',
    'url'     => '/about',
    'url_lbl' => 'Découvrir notre méthode',
    'keywords'=> 'methode etapes comment travaillez vous deroulement accompagnement interlocuteur validation paris',
    'text'    => "Chaque projet avance en **5 étapes validées avec un interlocuteur unique** :\n• **1. Écoute & cadrage** de vos objectifs métiers et rédaction d’un devis clair sans engagement.\n• **2. Conception UX/UI** sur maquettes cliquables avant d’écrire une ligne de code.\n• **3. Développement** par paliers avec démonstrations régulières.\n• **4. Tests, sécurité & SEO** (mobile, rapidité Core Web Vitals, accessibilité).\n• **5. Mise en ligne & remise intégrale** du code source, des contenus et de tous vos accès.",
  ];

  $contactParts = ['E-mail : **'.MAIL.'**'];
  if (PHONE !== '') $contactParts[] = 'Téléphone : **'.PHONE.'**';
  $contactParts[] = 'Adresse : **'.ADDR_STREET.', '.ADDR_CITY.'**';
  $docs[] = [
    'id'      => 'agency:contact',
    'type'    => 'contact',
    'source'  => 'Coordonnées',
    'service' => null,
    'title'   => 'Contacter Prime Vision Solutions',
    'url'     => '/contact',
    'url_lbl' => 'Ouvrir le formulaire de devis',
    'keywords'=> 'contact joindre email mail telephone adresse paris siege horaires parler humain expert rdv rendez vous',
    'text'    => "Vous pouvez nous joindre directement ou demander un rappel depuis cet assistant :\n• ".implode("\n• ", $contactParts)."\nNotre équipe répond rapidement avec une première analyse gratuite de votre besoin.",
  ];

  $docs[] = [
    'id'      => 'tool:audit',
    'type'    => 'tool',
    'source'  => 'Audit Gratuit',
    'service' => 'web',
    'title'   => 'Outil d’Audit Gratuit Instantané de Site Web (Score /100 & PDF)',
    'url'     => '/audit-gratuit',
    'url_lbl' => 'Lancer mon audit gratuit',
    'keywords'=> 'audit gratuit analyser mon site diagnostic seo vitesse performance securite https rgpd score rapport pdf refonte tester site',
    'text'    => "Testez gratuitement votre site actuel sur notre **Outil d’Audit Instantané (`/audit-gratuit`)** :\n• **Score sur 100 en direct** sur 5 piliers : Performance & TTFB, SEO Google, Sécurité HTTPS/RGPD, Mobile & Accessibilité, Conversion & IA.\n• **Aperçu Google & LinkedIn** + détection technologique.\n• **Rapport PDF exécutif offert** aux couleurs de Prime Vision Solutions.",
  ];

  $docs[] = [
    'id'      => 'tool:demo-ia',
    'type'    => 'tool',
    'source'  => 'Démo Chatbot Métier',
    'service' => 'ai',
    'title'   => 'Bac à sable Démo Chatbot IA Métier par secteur (/demo-ia)',
    'url'     => '/demo-ia',
    'url_lbl' => 'Tester les 4 chatbots métiers',
    'keywords'=> 'demo chatbot ia tester assistant exemple btp artisan renovation architecte avocat conseil ecommerce boutique immobilier b2b qualification',
    'text'    => "Essayez en direct nos **4 assistants IA métiers sur `/demo-ia`** :\n• **Artisan / Rénovation BTP** (qualification chantier, surface & code postal).\n• **Cabinet d’architecte / Conseil / Avocat** (pré-qualification & prise de RDV).\n• **Boutique E-commerce** (suivi de colis 24h/24 & conseil produit).\n• **Immobilier / Services B2B** (qualification d’équipe & routage commercial).",
  ];

  $docs[] = [
    'id'      => 'tool:style-config',
    'type'    => 'tool',
    'source'  => 'Configurateur de Style',
    'service' => 'ux',
    'title'   => 'Configurateur visuel de style pour votre futur site (/configurateur-style)',
    'url'     => '/configurateur-style',
    'url_lbl' => 'Composer le style de mon site',
    'keywords'=> 'configurateur style design maquette couleurs palette typographie ambiance minimaliste corporate tech artisanal apercu futur site',
    'text'    => "Composez gratuitement l’identité visuelle de votre futur site sur **`/configurateur-style`** :\n• Testez 4 ambiances (*Minimaliste*, *Corporate*, *Tech*, *Artisanal*), 6 palettes de couleurs et 4 typographies.\n• Visualisez la **maquette miniature changer en temps réel** (ordinateur & mobile) à votre nom et joignez ce style à votre devis.",
  ];

  // 5. Articles de blog découpés par sections H2 pour un vrai RAG granulaire
  if (function_exists('blog_articles')) {
    foreach (blog_articles() as $slug => $art) {
      $html = function_exists('blog_html') ? blog_html($art, $tarifs, $slugs) : (string)($art['body'] ?? '');
      $artTitle = (string)($art['h1'] ?? $art['title'] ?? $slug);
      $artDesc  = (string)($art['desc'] ?? '');
      $artSvc   = isset($art['service']) && isset($services[$art['service']]) ? (string)$art['service'] : null;
      $artKws   = implode(' ', (array)($art['keywords'] ?? []));

      // Résumé principal de l'article
      $leadMatch = [];
      $leadText = $artDesc;
      if (preg_match('~<p[^>]*>(.*?)</p>~is', $html, $leadMatch)) {
        $pClean = trim((string)preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($leadMatch[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if (mb_strlen($pClean) > 40) $leadText = $pClean;
      }
      $docs[] = [
        'id'      => 'blog:'.$slug,
        'type'    => 'blog',
        'source'  => 'Guide du blog',
        'service' => $artSvc,
        'title'   => $artTitle,
        'url'     => '/blog/'.$slug,
        'url_lbl' => 'Lire l’article complet',
        'keywords'=> $artTitle.' '.$artDesc.' '.$artKws,
        'text'    => '**'.$artTitle."**\n".mb_strimwidth($leadText, 0, 380, '…'),
      ];

      // Découpage H2
      $parts = preg_split('~<h2[^>]*>(.*?)</h2>~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
      if (is_array($parts) && count($parts) >= 3) {
        for ($i = 1, $n = count($parts); $i + 1 < $n; $i += 2) {
          $h2 = trim(html_entity_decode(strip_tags($parts[$i]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
          $secRaw = trim((string)preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($parts[$i + 1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
          if ($h2 === '' || mb_strlen($secRaw) < 45) continue;
          $snippet = mb_strimwidth($secRaw, 0, 360, '…');
          $docs[] = [
            'id'      => 'blogsec:'.$slug.':'.$i,
            'type'    => 'blog',
            'source'  => 'Guide · '.($art['cat'] ?? 'Blog'),
            'service' => $artSvc,
            'title'   => $h2,
            'url'     => '/blog/'.$slug,
            'url_lbl' => 'Lire dans notre guide : '.mb_strimwidth($artTitle, 0, 44, '…'),
            'keywords'=> $h2.' '.$artKws,
            'text'    => '**'.$h2."**\n".$snippet,
          ];
        }
      }
    }
  }

  // 6. Réalisations / Portfolio public
  if (function_exists('real_public')) {
    $reals = real_public();
    if ($reals) {
      $rLines = [];
      foreach (array_slice($reals, 0, 5) as $r) {
        $svcName = $services[$r['service']][0] ?? 'Projet';
        $rLines[] = '• **'.$r['title'].'** (*'.$svcName.($r['sector'] ? ' · '.$r['sector'] : '').'*) : '.mb_strimwidth((string)$r['summary'], 0, 120, '…');
      }
      $docs[] = [
        'id'      => 'portfolio:all',
        'type'    => 'portfolio',
        'source'  => 'Portfolio Réalisations',
        'service' => null,
        'title'   => 'Exemples de projets réalisés',
        'url'     => '/realisations',
        'url_lbl' => 'Voir toutes nos réalisations',
        'keywords'=> 'realisations portfolio exemples projets references clients cas concrets',
        'text'    => "Voici quelques-unes de nos réalisations récentes :\n".implode("\n", $rLines),
      ];
    }
  }

  return $docs;
}

/**
 * Répond à une question libre en combinant détection d'intention, mémoire de contexte et score BM25 sur le corpus du site.
 * @return array{ok:bool,answer:string,sources:list<string>,cards:list<array<string,string>>,suggestions:list<array{label:string,action:string,value?:string}>,detected_service:?string}
 */
function pvs_rag_answer(string $question, ?string $contextService, array $services, array $slugs, array $tarifs, array $faq): array {
  $norm = pvs_rag_norm($question);
  $fmtPrice = static fn(int $n): string => number_format($n, 0, ',', ' ').' € HT';

  // 1. Salutations / remerciements / demande directe de rendez-vous
  if ($norm === '' || preg_match('/^(bonjour|salut|bonsoir|hello|hey|coucou|yo)(\s+.*)?$/u', $norm) && str_word_count($norm) <= 3) {
    return [
      'ok' => true,
      'answer' => "Bonjour ! Ravi d’échanger avec vous. Vous pouvez **cliquer sur un sujet** ci-dessous ou **poser directement votre question** (tarifs, délais, boutique en ligne, application métier, chatbot IA…).",
      'sources' => [],
      'cards' => [],
      'detected_service' => $contextService,
      'suggestions' => [
        ['label' => 'Quels sont vos tarifs ?', 'action' => 'ask', 'value' => 'Quels sont vos tarifs ?'],
        ['label' => 'Créer un site internet', 'action' => 'service', 'value' => 'web'],
        ['label' => 'Chatbot IA & Automatisation', 'action' => 'service', 'value' => 'ai'],
        ['label' => 'Parler à un expert', 'action' => 'lead'],
      ],
    ];
  }

  if (preg_match('/\b(merci|super|parfait|top|genial|nickel|au revoir|bonne journee)\b/u', $norm) && str_word_count($norm) <= 5) {
    return [
      'ok' => true,
      'answer' => "Avec grand plaisir ! Si vous souhaitez obtenir un **chiffrage précis** ou échanger 15 minutes sur votre projet, notre équipe est à votre écoute.",
      'sources' => [],
      'cards' => [],
      'detected_service' => $contextService,
      'suggestions' => [
        ['label' => 'Demander un rappel gratuit', 'action' => 'lead'],
        ['label' => 'Explorer tous les services', 'action' => 'reset'],
      ],
    ];
  }

  if (preg_match('/\b(rendez vous|rdv|rappeler|rappel|appeler|parler a un expert|parler a quelqu|devis gratuit|etre recontacte)\b/u', $norm)) {
    $svc = pvs_rag_detect_service($norm, $contextService);
    $svcLabel = ($svc && isset($services[$svc])) ? ' pour votre projet **'.$services[$svc][0].'**' : '';
    return [
      'ok' => true,
      'answer' => "Bien sûr ! Vous pouvez laisser vos coordonnées directement ici".$svcLabel." : un interlocuteur dédié de Prime Vision Solutions vous recontactera rapidement (ou écrivez-nous à **".MAIL."**).",
      'sources' => ['Contact direct'],
      'cards' => [],
      'detected_service' => $svc ?? $contextService ?? 'autre',
      'open_lead' => true,
      'suggestions' => [
        ['label' => 'Remplir mes coordonnées', 'action' => 'lead'],
        ['label' => 'Voir la page Contact', 'action' => 'link', 'value' => '/contact'],
      ],
    ];
  }

  // 2. Détection d'un budget chiffré (ex. : "j'ai 2000€ de budget", "budget 1500 euros")
  $detectedSvc = pvs_rag_detect_service($norm, $contextService);
  if (preg_match('/(?<!\d)(\d[\d\s\x{00A0}\x{202F}]{0,6}\d)\s*(?:€|euros?\b|eur\b|ht\b)/u', mb_strtolower($question, 'UTF-8'), $bm)) {
    $budget = (int)preg_replace('/\D+/', '', $bm[1]);
    if ($budget >= 30 && $budget <= 200000) {
      $matches = [];
      $pool = ($detectedSvc && isset($tarifs[$detectedSvc])) ? [$detectedSvc => $tarifs[$detectedSvc]] : $tarifs;
      foreach ($pool as $code => $tData) {
        $suf = (string)($tData[0] ?? '');
        if ($suf === '/mois' && $budget > 500) continue;
        foreach (($tData[1] ?? []) as $of) {
          if (!isset($of[0], $of[1])) continue;
          $p = (int)$of[1];
          if ($p <= (int)round($budget * 1.18)) {
            $matches[] = [
              'code' => $code,
              'svc'  => (string)($services[$code][0] ?? $code),
              'name' => (string)$of[0],
              'price'=> $p,
              'suf'  => $suf,
              'delay'=> (string)($of[2] ?? ''),
              'feats'=> implode(', ', array_slice(array_map('strval', $of[3] ?? []), 0, 2)),
            ];
          }
        }
      }
      if ($matches) {
        usort($matches, fn($a, $b) => $b['price'] <=> $a['price']);
        $topMatches = array_slice($matches, 0, 3);
        $lines = [];
        $cards = [];
        foreach ($topMatches as $m) {
          $pStr = $fmtPrice($m['price']).$m['suf'];
          $lines[] = '• **'.$m['svc'].' — Offre '.$m['name'].'** (dès **'.$pStr.'**'.($m['delay'] ? ', *'.$m['delay'].'*' : '').') : '.$m['feats'];
          $cards[] = ['title' => $m['svc'].' · '.$m['name'].' ('.$pStr.')', 'meta' => $m['feats'], 'url' => '/tarifs#'.$m['code']];
        }
        $bestCode = $topMatches[0]['code'];
        return [
          'ok' => true,
          'answer' => 'Avec un budget autour de **'.$fmtPrice($budget)."**, voici les formules Prime Vision Solutions les plus adaptées :\n".implode("\n", $lines)."\nSouhaitez-vous qu’on ajuste le périmètre ensemble lors d’un court échange ?",
          'sources' => ['Grille tarifaire officielle'],
          'cards' => $cards,
          'detected_service' => $bestCode,
          'suggestions' => [
            ['label' => 'Demander un devis précis', 'action' => 'lead'],
            ['label' => 'Voir tous les tarifs', 'action' => 'link', 'value' => '/tarifs'],
          ],
        ];
      }
    }
  }

  // 3. Recherche hybride BM25 + pondération d'intention sur tout le corpus du site
  $qTokens = pvs_rag_tokens($question);
  $corpus  = pvs_rag_corpus($services, $slugs, $tarifs, $faq);

  $N = count($corpus);
  $df = [];
  $docTokens = [];
  $totalLen = 0;

  foreach ($corpus as $idx => $doc) {
    $titleToks = pvs_rag_tokens($doc['title']);
    $kwToks    = pvs_rag_tokens((string)($doc['keywords'] ?? ''));
    $bodyToks  = pvs_rag_tokens($doc['text']);
    // Surpondération du titre (×3) et des mots-clés (×2)
    $allToks = array_merge($titleToks, $titleToks, $titleToks, $kwToks, $kwToks, $bodyToks);
    $docTokens[$idx] = array_count_values($allToks);
    $docLen = max(1, count($allToks));
    $corpus[$idx]['_len'] = $docLen;
    $totalLen += $docLen;
    foreach (array_keys($docTokens[$idx]) as $tk) {
      $df[$tk] = ($df[$tk] ?? 0) + 1;
    }
  }
  $avgLen = max(1.0, $totalLen / max(1, $N));

  $wantsPrice = (bool)preg_match('/\b(tarif|prix|cout|coute|combien|budget|forfait|euro|cher|formule|offre)\b/u', $norm) || in_array('tarif', $qTokens, true);
  $wantsDelay = (bool)preg_match('/\b(delai|temps|duree|semaine|mois|livraison|combien de temps|quand)\b/u', $norm) || in_array('delai', $qTokens, true);

  $scored = [];
  foreach ($corpus as $idx => $doc) {
    $tfMap = $docTokens[$idx];
    $score = 0.0;
    foreach ($qTokens as $qt) {
      $tf = $tfMap[$qt] ?? 0;
      if ($tf === 0) continue;
      $nDf = $df[$qt] ?? 0;
      $idf = log(1.0 + ($N - $nDf + 0.5) / ($nDf + 0.5));
      $k1 = 1.5; $b = 0.75;
      $denom = $tf + $k1 * (1.0 - $b + $b * ($doc['_len'] / $avgLen));
      $score += $idf * (($tf * ($k1 + 1.0)) / $denom);
    }

    // Bonus contextuel & intentionnel : priorité aux tarifs/délais officiels du catalogue en direct
    if ($detectedSvc !== null && $doc['service'] === $detectedSvc) {
      $score += ($doc['type'] === 'service') ? 5.5 : 1.6;
    } elseif ($detectedSvc === null && ($wantsPrice || $wantsDelay) && $doc['id'] === 'overview:services') {
      $score += 6.0;
    }
    if (($wantsPrice || $wantsDelay) && $doc['type'] === 'service' && $detectedSvc === $doc['service']) {
      $score += 7.5;
    }
    if ($doc['type'] === 'faq' && $score > 1.2) {
      $score += 1.4;
    }

    if ($score > 0.35) {
      $scored[] = ['score' => $score, 'doc' => $doc];
    }
  }

  usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);

  // Fallback intelligent si la question est hors périmètre ou très vague
  if (!$scored || $scored[0]['score'] < 1.1) {
    $activeSvc = $detectedSvc ?? $contextService;
    if ($activeSvc && isset($services[$activeSvc]) && ($wantsPrice || $wantsDelay)) {
      foreach ($corpus as $d) {
        if ($d['id'] === 'service:'.$activeSvc) { $scored = [['score' => 5.0, 'doc' => $d]]; break; }
      }
    }
  }

  if (!$scored || $scored[0]['score'] < 1.1) {
    return [
      'ok' => true,
      'answer' => "C’est une question spécifique à votre contexte ! Chez **Prime Vision Solutions**, nous concevons des **sites internet**, **boutiques e-commerce**, **applications sur mesure**, **chatbots IA** et assurons la **maintenance**.\n\nDécrivez-moi votre besoin en quelques mots (ou demandez à être rappelé) pour que nous vous apportions une réponse sur mesure.",
      'sources' => [],
      'cards' => [
        ['title' => 'Voir nos 6 services', 'meta' => 'Sites web, E-commerce, Apps métiers, IA, Design UX/UI, Maintenance', 'url' => '/services'],
        ['title' => 'Consulter la grille des tarifs', 'meta' => 'Prix de départ affichés clairement en € HT', 'url' => '/tarifs'],
      ],
      'detected_service' => $detectedSvc ?? $contextService ?? 'autre',
      'suggestions' => [
        ['label' => 'Quels sont vos tarifs ?', 'action' => 'ask', 'value' => 'Quels sont vos tarifs ?'],
        ['label' => 'Comment travaillez-vous ?', 'action' => 'ask', 'value' => 'Comment se déroule un projet ?'],
        ['label' => 'Être rappelé par un expert', 'action' => 'lead'],
      ],
    ];
  }

  $primary = $scored[0]['doc'];
  $finalSvc = $primary['service'] ?? $detectedSvc ?? $contextService;
  $answer = (string)$primary['text'];
  $sources = [(string)$primary['source']];
  $cards = is_array($primary['cards'] ?? null) ? array_slice($primary['cards'], 0, 3) : [];

  // Enrichissement croisé : si un guide de blog ou une FAQ complète utilement la réponse principale
  if (isset($scored[1]) && $scored[1]['score'] >= $scored[0]['score'] * 0.68 && $scored[1]['doc']['id'] !== $primary['id']) {
    $sec = $scored[1]['doc'];
    if ($sec['type'] === 'faq' && $primary['type'] !== 'faq') {
      $answer .= "\n\n💡 ".$sec['text'];
      $sources[] = (string)$sec['source'];
    } elseif ($sec['type'] === 'blog' && count($cards) < 3) {
      $cards[] = [
        'title' => (string)$sec['title'],
        'meta'  => 'Guide complet sur notre blog',
        'url'   => (string)$sec['url'],
      ];
      $sources[] = (string)$sec['source'];
    }
  }

  if (empty($cards) && !empty($primary['url'])) {
    $cards[] = [
      'title' => (string)($primary['url_lbl'] ?? $primary['title']),
      'meta'  => 'Consulter la page dédiée sur le site',
      'url'   => (string)$primary['url'],
    ];
  }

  // Suggestions dynamiques contextuelles
  $suggestions = [
    ['label' => 'Demander un rendez-vous', 'action' => 'lead'],
  ];
  if ($finalSvc && isset($services[$finalSvc])) {
    if (!$wantsPrice) {
      $suggestions[] = ['label' => 'Tarifs '.$services[$finalSvc][0], 'action' => 'ask', 'value' => 'Quel est le tarif pour '.$services[$finalSvc][0].' ?'];
    }
    if (!$wantsDelay) {
      $suggestions[] = ['label' => 'Quels sont les délais ?', 'action' => 'ask', 'value' => 'Combien de temps prend un projet '.$services[$finalSvc][0].' ?'];
    }
  } else {
    $suggestions[] = ['label' => 'Qui est propriétaire du code ?', 'action' => 'ask', 'value' => 'Qui est propriétaire du site et du code ?'];
  }
  $suggestions[] = ['label' => 'Voir tous les services', 'action' => 'reset'];

  return [
    'ok' => true,
    'answer' => $answer,
    'sources' => array_values(array_unique($sources)),
    'cards' => $cards,
    'detected_service' => $finalSvc,
    'suggestions' => array_slice($suggestions, 0, 4),
  ];
}
