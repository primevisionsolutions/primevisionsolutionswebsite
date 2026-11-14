<?php

declare(strict_types=1);

// Constantes définies par src/bootstrap.php à l'exécution, déclarées ici (avec leur type) pour l'analyse statique.
$constants = [
    'PVS_BASE' => '', 'ROOT_PATH' => '', 'SRC_PATH' => '', 'CONFIG_PATH' => '', 'PUBLIC_PATH' => '', 'VIEWS_PATH' => '',
    'PAGES_PATH' => '', 'TEMPLATES_PATH' => '', 'CONTENT_PATH' => '', 'STORAGE_PATH' => '', 'DATA_DIR' => '', 'ROOT' => '',
    'SITE' => '', 'MAIL' => '', 'PHONE' => '', 'ADDR_STREET' => '', 'ADDR_CITY' => '', 'SCHEMA_WITH_ADDRESS' => false,
    'LEGAL_FORM' => '', 'LEGAL_CAPITAL' => '', 'LEGAL_RCS' => '', 'LEGAL_PUBLISHER' => '',
    'TURNSTILE_SITE' => '', 'TURNSTILE_SECRET' => '', 'PVS_LANG_COOKIE' => 'pv_lang',
];
foreach ($constants as $name => $value) {
    if (!defined($name)) {
        define($name, $value);
    }
}
