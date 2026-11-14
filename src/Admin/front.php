<?php
// Point d'entrée unique de l'administration. Chaque fichier public/admin/<écran>.php se contente de nommer
// l'écran ($pvsAdminScreen) puis d'inclure ce fichier, qui exécute le contrôleur App\Admin\Screen\<Écran>Screen
// (traitement) et sa vue resources/views/admin/<écran>.php (affichage).
require_once dirname(__DIR__).'/bootstrap.php';

$pvsAdminController = (new App\Admin\AdminScreens())->controller((string)($pvsAdminScreen ?? ''));
if ($pvsAdminController === null) {
  http_response_code(404);
  header('Cache-Control: no-store');
  exit;
}
require_once __DIR__.'/lib.php'; // session d'administration, en-têtes de sécurité, gabarit (head(), foot()…)

$pvsAdminSite = [
  'services' => $services, 'slugs' => $slugs, 'tarifs' => $tarifs, 'projects' => $projects, 'faq' => $faq,
  'siteDefaults' => $siteDefaults, 'siteCfg' => $siteCfg, 'social' => $social, 'pvsLang' => $pvsLang, 'appPrivate' => $appPrivate,
];
$pvsAdminRequest = App\Http\Request::fromGlobals();
(new $pvsAdminController(new App\View\ViewRenderer(VIEWS_PATH, $pvsAdminSite), $pvsAdminSite, PVS_BASE))
  ->handle($pvsAdminRequest)
  ->send($pvsAdminRequest->method !== 'HEAD');
