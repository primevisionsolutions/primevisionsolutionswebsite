<?php
// Contrôleur frontal : seul point d'entrée public (hors /admin).
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';

$kernel   = App\Application::kernel(CONFIG_PATH, PAGES_PATH, ['slugs' => $slugs, 'services' => $services, 'tarifs' => $tarifs], PVS_BASE);
$request  = App\Http\Request::fromGlobals();
$outcome  = $kernel->handle($request);

if ($outcome instanceof App\Http\Response) {
  $outcome->send($request->method !== 'HEAD');
  exit;
}

// Page historique pas encore migrée : incluse dans la portée globale (elle lit les variables de bootstrap).
if (empty($_GET) && !empty($_SERVER['QUERY_STRING'])) parse_str((string)$_SERVER['QUERY_STRING'], $_GET);
foreach ($outcome->params as $__k => $__v) $_GET[$__k] = $__v;
if (HttpCache::tryServe($request->method, $outcome->uriPath, $outcome->name)) exit;
HttpCache::reset();
ob_start();
$__file = $outcome->file;
unset($kernel, $outcome, $__k, $__v);
require $__file;
HttpCache::finalize((string)ob_get_clean(), $request->method, rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)) ?: '/', basename($__file, '.php'));
