<?php

declare(strict_types=1);

namespace App\Team;

use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Team\Contract\TeamMemberProviderInterface;
use App\Team\Controller\Admin\TeamMemberController;
use App\Team\Repository\TeamMemberRepository;

/**
 * Enregistre la gestion des membres de l'équipe et leur mise à disposition pour les articles.
 */
final class TeamModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(TeamMemberProviderInterface::class, TeamMemberRepository::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('admin_team_index', ['GET'], '/admin/equipe', [TeamMemberController::class, 'index'], AccountRole::Editor);
        $routes->add('admin_team_new', ['GET'], '/admin/equipe/nouveau', [TeamMemberController::class, 'createForm'], AccountRole::Editor);
        $routes->add('admin_team_create', ['POST'], '/admin/equipe/nouveau', [TeamMemberController::class, 'store'], AccountRole::Editor);
        $routes->add('admin_team_edit', ['GET'], '/admin/equipe/{id:\d+}', [TeamMemberController::class, 'editForm'], AccountRole::Editor);
        $routes->add('admin_team_update', ['POST'], '/admin/equipe/{id:\d+}', [TeamMemberController::class, 'update'], AccountRole::Editor);
    }
}
