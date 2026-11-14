<?php
// Écran d'administration « setup » : son code est dans resources/admin/setup.php, hors de la racine web.
$pvsAdminScreen = 'setup';
require dirname(__DIR__, 2).'/src/Admin/front.php';
