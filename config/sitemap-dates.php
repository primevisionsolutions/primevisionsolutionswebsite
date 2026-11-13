<?php
/**
 * Dates éditoriales connues de dernière modification réelle des pages statiques (YYYY-MM-DD).
 * Note : sur IONOS, le déploiement SFTP (lftp mirror) réinitialise le filemtime() de tous les
 * fichiers PHP à la date du déploiement. On n'émet donc <lastmod> sur une page statique que
 * lorsqu'une date éditoriale réelle est connue ici ou issue d'une entité dynamique en base,
 * conformément aux recommandations Google Search Central (jamais date('Y-m-d') par défaut).
 */
return [
  '/'             => '2026-11-13',
  '/realisations' => '2026-11-13',
];
