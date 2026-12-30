<?php

declare(strict_types=1);

namespace App\Account\Middleware;

use App\Account\Security\CurrentAccount;
use App\Core\Http\HttpException;
use App\Core\Http\MiddlewareInterface;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\AccountRole;
use Closure;

/**
 * Contrôle la session active et le rôle exigé par la route d'administration avant le contrôleur.
 */
final class AccessMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly CurrentAccount $currentAccount,
    ) {
    }

    public function process(Request $request, Closure $next): Response
    {
        $requiredRole = $request->attribute('_route_role');
        if (!$requiredRole instanceof AccountRole) {
            return $next($request);
        }

        $account = $this->currentAccount->account();
        if ($account === null) {
            return new RedirectResponse('/admin/connexion');
        }

        if (!$account->role->includes($requiredRole)) {
            throw new HttpException(403, 'Accès refusé.');
        }

        return $next($request);
    }
}
