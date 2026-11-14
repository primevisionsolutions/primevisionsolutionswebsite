<?php
// Écran d'administration « users » : son code est dans resources/admin/users.php, hors de la racine web.
$pvsAdminScreen = 'users';
require dirname(__DIR__, 2).'/src/Admin/front.php';
