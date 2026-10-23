<?php
// Copier ce fichier en app.php et renseigner les informations fournies par IONOS.
return [
  'db' => [
    'host' => 'DB_HOST_FOURNI_PAR_IONOS',
    'port' => 3306,
    'name' => 'NOM_DE_LA_BASE',
    'user' => 'UTILISATEUR_MYSQL',
    'password' => 'MOT_DE_PASSE_MYSQL',
  ],
  'install_key' => 'REMPLACER_PAR_UNE_CLE_ALEATOIRE_LONGUE',
  'turnstile' => [
    'site_key' => '', // clé publique Cloudflare
    'secret_key' => '', // clé secrète Cloudflare, privée
  ],
];
