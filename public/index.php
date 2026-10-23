<?php
// Contrôleur frontal : seul point d'entrée public (hors /admin).
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';

$__method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($__method, ['GET', 'HEAD', 'POST'], true)) { http_response_code(405); header('Allow: GET, HEAD, POST'); exit; }

$__route = Router::resolve($_SERVER['REQUEST_URI'] ?? '/', require CONFIG_PATH.'/routes.php', $slugs);
if (isset($__route['redirect'])) {
  $__qs = (string)($_SERVER['QUERY_STRING'] ?? '');
  header('Location: '.PVS_BASE.$__route['redirect'].($__qs !== '' ? '?'.$__qs : ''), true, 301);
  exit;
}
foreach ($__route['get'] as $__k => $__v) $_GET[$__k] = $__v;
$__file = PAGES_PATH.'/'.$__route['page'].'.php'; // le nom vient uniquement de la table de routage
unset($__method, $__route, $__qs, $__k, $__v);
require $__file;
