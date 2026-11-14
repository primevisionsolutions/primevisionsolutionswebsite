<?php
// Point d'entrée unique de l'administration. Chaque fichier public/admin/<écran>.php se contente de nommer
// l'écran ($pvsAdminScreen) puis d'inclure ce fichier ; le code des écrans est dans resources/admin/.
// L'écran est exécuté dans la portée globale : les scripts d'administration utilisent les variables
// préparées par src/bootstrap.php ($services, $social…).
require_once dirname(__DIR__).'/bootstrap.php';

$pvsAdminScript = (new App\Admin\AdminScreens(ROOT_PATH.'/resources/admin'))->path((string)($pvsAdminScreen ?? ''));
if ($pvsAdminScript === null) {
  http_response_code(404);
  header('Cache-Control: no-store');
  exit;
}
unset($pvsAdminScreen);
require $pvsAdminScript;
