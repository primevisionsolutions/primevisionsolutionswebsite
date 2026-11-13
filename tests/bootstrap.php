<?php

declare(strict_types=1);

// Amorçage des tests unitaires : uniquement l'autoloader (aucune base de données ni superglobale requise).
require dirname(__DIR__).'/vendor/autoload.php';

if (!defined('PVS_BASE')) {
    define('PVS_BASE', '');
}
