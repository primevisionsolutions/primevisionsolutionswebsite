<?php
// Écran d'administration « index » : son code est dans resources/admin/index.php, hors de la racine web.
$pvsAdminScreen = 'index';
require dirname(__DIR__, 2).'/src/Admin/front.php';
