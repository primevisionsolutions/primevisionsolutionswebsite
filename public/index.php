<?php
// Contrôleur frontal : seul point d'entrée public (hors /admin).
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';

$kernel = App\Application::kernel(CONFIG_PATH, [
  'services' => $services, 'slugs' => $slugs, 'tarifs' => $tarifs, 'projects' => $projects, 'faq' => $faq,
  'siteDefaults' => $siteDefaults, 'siteCfg' => $siteCfg, 'social' => $social,
  'pvsLang' => $pvsLang, 'appPrivate' => $appPrivate,
], PVS_BASE);

$request = App\Http\Request::fromGlobals();
$kernel->handle($request)->send($request->method !== 'HEAD');
