<?php
// Déclaration des services de l'application (injection de dépendances).
// $ctx contient les données préparées par src/bootstrap.php (catalogue localisé, chemins…).

use App\Container\Container;
use App\Http\Router;

return static function (Container $c, array $ctx): void {
  $c->set(Router::class, static fn(): Router => new Router(
    require CONFIG_PATH.'/routes.php',
    $ctx['slugs'],
    PVS_BASE,
  ));
};
