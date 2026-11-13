<?php
// Contrôleur frontal : seul point d'entrée public (hors /admin).
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';

$__method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($__method, ['GET', 'HEAD', 'POST'], true)) { http_response_code(405); header('Allow: GET, HEAD, POST'); exit; }
if (empty($_GET) && !empty($_SERVER['QUERY_STRING'])) parse_str((string)$_SERVER['QUERY_STRING'], $_GET);

$__uriPath = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)) ?: '/';
$__route = Router::resolve($_SERVER['REQUEST_URI'] ?? '/', require CONFIG_PATH.'/routes.php', $slugs);
if (isset($__route['redirect'])) {
  $__qs = (string)($_SERVER['QUERY_STRING'] ?? '');
  header('Location: '.PVS_BASE.$__route['redirect'].($__qs !== '' ? '?'.$__qs : ''), true, 301);
  exit;
}
foreach ($__route['get'] as $__k => $__v) $_GET[$__k] = $__v;
$__routePage = (string)$__route['page'];
if (HttpCache::tryServe($__method, $__uriPath, $__routePage)) {
  exit;
}
$__file = PAGES_PATH.'/'.$__routePage.'.php'; // le nom vient uniquement de la table de routage
HttpCache::reset();
ob_start();
unset($__route, $__qs, $__k, $__v);
require $__file;
$__body = (string)ob_get_clean();
HttpCache::finalize($__body, $__method, $__uriPath, $__routePage);
