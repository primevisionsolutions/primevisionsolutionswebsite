<?php
declare(strict_types=1);

/**
 * Façade de compatibilité de la version 1 : la logique de routage vit désormais dans App\Http\Router.
 *
 * @deprecated Utiliser App\Http\Router (injecté par le conteneur).
 */
final class Router
{
    /** @return array{page?:string,get?:array<string,string>,redirect?:string} */
    public static function resolve(string $uri, array $routes, array $slugs): array
    {
        $match = (new App\Http\Router($routes, $slugs, PVS_BASE))->match($uri);
        return $match->isRedirect()
            ? ['redirect' => (string)$match->redirect]
            : ['page' => $match->page, 'get' => $match->params];
    }
}
