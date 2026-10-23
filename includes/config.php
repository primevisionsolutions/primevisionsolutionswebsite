<?php
require_once __DIR__.'/base.php';
// Configuration du site : textes, services, tarifs et FAQ.
const SITE = 'Prime Vision Solutions';
require_once __DIR__.'/cms.php';
$siteCfg = cms_json('settings.json'); // coordonnées modifiables depuis /admin (data/settings.json) ; valeurs ci-dessous = valeurs par défaut
define('MAIL', $siteCfg['email'] ?? 'contact@primevisionsolutions.fr');
define('PHONE', $siteCfg['phone'] ?? '');

// Anti-spam du formulaire de contact : Cloudflare Turnstile (gratuit, sans puzzle à résoudre).
// Créez un widget sur https://dash.cloudflare.com/ (menu Turnstile), puis collez les deux clés ici.
// Tant que ces clés sont vides, le formulaire utilise une petite question de calcul hébergée sur le site.
// Les clés Turnstile sont maintenant lues depuis config/app.php, jamais depuis le code public.
$appPrivate = require __DIR__.'/../config/app.php';
define('TURNSTILE_SITE', (string)($appPrivate['turnstile']['site_key'] ?? ''));
define('TURNSTILE_SECRET', (string)($appPrivate['turnstile']['secret_key'] ?? '')); 



// Adresse du siège (reprise des mentions légales). À confirmer, comme indiqué sur cette page.
define('ADDR_STREET', $siteCfg['street'] ?? '25 rue de Ponthieu');
define('ADDR_CITY', $siteCfg['city'] ?? '75008 Paris, France');

// Données structurées : mettre true UNIQUEMENT quand l'adresse ci-dessus est confirmée (siège réel et vérifiable).
// Elle est alors ajoutée au balisage schema.org (type ProfessionalService + PostalAddress).
define('SCHEMA_WITH_ADDRESS', !empty($siteCfg['schema_address']));

// Réseaux sociaux : REMPLACEZ par les URL réelles de vos pages.
// Une valeur vide masque l'icône correspondante.
$social = [
 'facebook'  => ['Facebook',  $siteCfg['facebook'] ?? 'https://www.facebook.com/primevisionsolutions.fr'],
 'instagram' => ['Instagram', $siteCfg['instagram'] ?? 'https://www.instagram.com/prime_vision_solutions'],
 'linkedin'  => ['LinkedIn',  $siteCfg['linkedin'] ?? 'https://www.linkedin.com/company/prime-vision-solutions-france'],
];

$services = [
 'web'   => ['Sites web', 'Un site qui présente votre activité et déclenche des demandes de contact.', ['Design sur mesure, pensé pour le mobile', 'Textes rédigés avec vous', 'Référencement de base (SEO)', 'Formulaire de contact et statistiques']],
 'app'   => ['Applications sur mesure', 'Un outil à votre image pour remplacer tableurs et tâches manuelles.', ['Applications métiers et espaces clients', 'Tableaux de bord', 'Comptes et droits d’accès', 'Connexion à vos outils existants']],
 'shop'  => ['Boutiques en ligne', 'Un parcours d’achat simple, du catalogue au paiement.', ['Catalogue et fiches produits', 'Paiement en ligne sécurisé', 'Livraisons et codes promo', 'Gestion des commandes']],
 'ai'    => ['Assistants IA et automatisation', 'Des assistants qui répondent à vos clients et des tâches qui se font toutes seules.', ['Chatbot pour votre site', 'Assistant connecté à vos documents', 'Automatisation de tâches répétitives', 'Transmission à un humain si besoin']],
 'ux'    => ['Design d’interface', 'Des écrans clairs, validés sur maquette avant d’écrire une ligne de code.', ['Audit de votre existant', 'Maquettes et prototypes cliquables', 'Charte graphique digitale', 'Bibliothèque de composants']],
 'maint' => ['Maintenance et évolution', 'Un suivi régulier pour garder vos outils rapides, sûrs et à jour.', ['Mises à jour et sécurité', 'Sauvegardes', 'Surveillance de disponibilité', 'Modifications et évolutions']],
];

// URL des pages de service (doivent correspondre aux règles de .htaccess et à sitemap.xml)
$slugs = ['web'=>'creation-site-web','shop'=>'creation-boutique-en-ligne','app'=>'application-sur-mesure','ai'=>'chatbot-ia-et-automatisation','ux'=>'design-ui-ux','maint'=>'maintenance-site-web'];

// TARIFS INDICATIFS EN € HT : À VALIDER ET ADAPTER AVANT LA MISE EN LIGNE.
// Chaque offre : [nom, prix de départ, délai indicatif, [points], mise en avant (1)]
$tarifs = [
 'web'   => ['', [['Essentiel', 790, '1 à 2 semaines', ['Site d’une page, adapté au mobile', 'Formulaire de contact', 'Mise en ligne et nom de domaine']],
                  ['Professionnel', 1490, '3 à 4 semaines', ['Jusqu’à 6 pages sur mesure', 'Rédaction accompagnée et SEO de base', 'Statistiques de visites'], 1],
                  ['Sur mesure', 2900, '5 à 8 semaines', ['Fonctionnalités spécifiques', 'Blog ou espace client', 'Optimisation avancée des performances']]]],
 'app'   => ['', [['Prototype', 2900, '3 à 5 semaines', ['Cadrage et maquettes cliquables', 'Premier module fonctionnel', 'Code source livré']],
                  ['Application', 7900, '2 à 4 mois', ['Application complète', 'Comptes et droits utilisateurs', 'Tableau de bord'], 1],
                  ['Plateforme', 14900, '4 à 6 mois', ['Architecture évolutive', 'Intégrations avec vos outils', 'Formation de vos équipes']]]],
 'shop'  => ['', [['Démarrage', 1900, '3 à 4 semaines', ['Jusqu’à 50 produits', 'Paiement en ligne sécurisé', 'Gestion des commandes']],
                  ['Complète', 3900, '5 à 7 semaines', ['Catalogue illimité', 'Livraisons et codes promo', 'E-mails de commande'], 1],
                  ['Avancée', 6900, '8 à 12 semaines', ['Connexion à votre logiciel de gestion', 'Parcours de commande sur mesure', 'Suivi des performances']]]],
 'ai'    => ['', [['Chatbot', 990, '1 à 2 semaines', ['Réponses à vos questions fréquentes', 'Intégré à votre site', 'Historique des conversations']],
                  ['Assistant connecté', 2490, '3 à 5 semaines', ['Connecté à vos documents et outils', 'Prise de rendez-vous et demandes de devis', 'Passage de relais à un humain'], 1],
                  ['Automatisation', 1500, '2 à 6 semaines', ['Tâches répétitives automatisées', 'Connexion entre vos logiciels', 'Suivi et alertes']]]],
 'ux'    => ['', [['Audit', 690, '1 semaine', ['Analyse de votre site ou application', 'Liste d’améliorations classées', 'Restitution commentée']],
                  ['Maquettes', 1900, '2 à 4 semaines', ['Parcours et maquettes mobile et ordinateur', 'Prototype cliquable', 'Charte graphique de base'], 1],
                  ['Design system', 3900, '4 à 6 semaines', ['Bibliothèque de composants', 'Documentation pour les développeurs', 'Accompagnement à l’intégration']]]],
 'maint' => ['/mois', [['Essentiel', 49, '', ['Mises à jour de sécurité', 'Sauvegardes', 'Surveillance de disponibilité']],
                  ['Équilibre', 99, '', ['Tout l’offre Essentiel', '2 h de modifications par mois', 'Rapport mensuel'], 1],
                  ['Premium', 199, '', ['Tout l’offre Équilibre', '5 h de modifications par mois', 'Intervention prioritaire']]]],
];

// Réalisations : ajoutez vos vrais projets, la section s’affiche dès qu’il y en a un.
// ['titre'=>'Site de X', 'secteur'=>'Restauration', 'resultat'=>'Résultat concret…']
$projects = [];

// FAQ : DÉLAIS ET ENGAGEMENTS À VALIDER PAR VOS SOINS avant mise en ligne.
$faq = [
 ['Les tarifs affichés sont-ils définitifs ?', 'Ce sont des prix de départ, hors taxes. Après un premier échange, vous recevez un devis écrit au prix exact, sans engagement.'],
 ['Combien de temps prend un projet ?', 'Chaque offre indique un délai indicatif. Le planning précis est confirmé dans le devis.'],
 ['Qui est propriétaire du site et du code ?', 'Vous. Le code, les contenus et les accès vous sont remis à la livraison.'],
 ['Que se passe-t-il après la mise en ligne ?', 'Vous pouvez gérer vous-même, ou nous confier la maintenance avec un forfait mensuel.'],
 ['Pouvez-vous reprendre un site existant ?', 'Oui. Nous commençons par un audit pour décider s’il vaut mieux l’améliorer ou le refaire.'],
];

// En mode MySQL, le catalogue peut être édité dans la base (clé CMS catalog).
// Les valeurs du code restent le fallback jusqu'à import et validation du catalogue.
if (function_exists('cms_json') && function_exists('cms_db_enabled') && cms_db_enabled()) {
  $catalog = cms_json('catalog.json');
  if (isset($catalog['services']) && is_array($catalog['services'])) $services = $catalog['services'];
  if (isset($catalog['slugs']) && is_array($catalog['slugs'])) $slugs = $catalog['slugs'];
  if (isset($catalog['tarifs']) && is_array($catalog['tarifs'])) $tarifs = $catalog['tarifs'];
  if (isset($catalog['projects']) && is_array($catalog['projects'])) $projects = $catalog['projects'];
  if (isset($catalog['faq']) && is_array($catalog['faq'])) $faq = $catalog['faq'];
}

// ---- Aides d'affichage
// Échappement HTML (protégé : ne plante pas si e() existe déjà ailleurs)
if (!function_exists('e')) {
  function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
}
function svg(string $n, string $cls = ''): string {
  $f = __DIR__.'/../assets/img/'.$n.'.svg';
  if (!is_file($f)) return '';
  return preg_replace('/^<svg/', '<svg class="'.$cls.'" aria-hidden="true" focusable="false"', file_get_contents($f), 1);
}
function photo(string $n, string $alt = '', string $cls = ''): string {
  foreach (['jpg','webp','png'] as $e) {
    $p = "/assets/img/photos/$n.$e";
    if (is_file(__DIR__.'/..'.$p)) return '<img class="'.$cls.' photo" src="'.$p.'" alt="'.htmlspecialchars($alt).'" loading="lazy" decoding="async">';
  }
  return '';
}
function vis(string $k, string $cls = ''): string { return photo("svc-$k", '', $cls) ?: svg("svc-$k", $cls); }
function icon(string $n): string {
  $p = ['user'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>','tag'=>'<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>','layers'=>'<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>','shield'=>'<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>','bolt'=>'<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>','message'=>'<path d="M4 5h16v11H9l-5 4z"/>','globe'=>'<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>','cart'=>'<path d="M3 4h3l2 11h10l2-8H7"/><circle cx="10" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/>','spark'=>'<path d="M12 3l2 6 6 2-6 2-2 6-2-6-6-2 6-2z"/>','check'=>'<path d="M5 12l4 4 10-10"/>'];
  return '<svg class="ico-s" viewBox="0 0 24 24" aria-hidden="true" focusable="false">'.($p[$n] ?? '').'</svg>';
}
function social_icon(string $k): string {
  $p = [
   'facebook'  => '<path d="M14 8.5V6.8c0-.8.2-1.3 1.4-1.3H17V2.2C16.7 2.15 15.8 2 14.7 2 12.4 2 10.8 3.4 10.8 6v2.5H8V12h2.8v10H14V12h2.6l.4-3.5z"/>',
   'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="17.2" cy="6.8" r="1.2"/>',
   'linkedin'  => '<path d="M5.2 8.8H2.2V21h3zM3.7 3a1.8 1.8 0 100 3.6A1.8 1.8 0 003.7 3zM21.8 14.1c0-3.3-1.8-5.5-4.7-5.5-1.4 0-2.5.8-3 1.6V8.8h-3V21h3v-6.6c0-1.7.9-2.8 2.3-2.8 1.3 0 2 .9 2 2.8V21h3.4z"/>',
  ];
  return '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true" focusable="false">'.($p[$k] ?? '').'</svg>';
}
function euro(int $n): string { return number_format($n, 0, ',', "\u{202F}").' €'; }

function turnstile_verify(string $token): bool {
  if ($token === '' || strlen($token) > 2048) return false;
  $url  = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
  $data = http_build_query(['secret'=>TURNSTILE_SECRET, 'response'=>$token, 'remoteip'=>$_SERVER['REMOTE_ADDR'] ?? '']);
  $res = false;
  if (function_exists('curl_init')) {
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>$data, CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>5]);
    $res = curl_exec($c); curl_close($c);
  } else {
    $ctx = stream_context_create(['http'=>['method'=>'POST', 'header'=>"Content-Type: application/x-www-form-urlencoded\r\n", 'content'=>$data, 'timeout'=>5]]);
    $res = @file_get_contents($url, false, $ctx);
  }
  $j = is_string($res) ? json_decode($res, true) : null;
  return is_array($j) && !empty($j['success']);
}
