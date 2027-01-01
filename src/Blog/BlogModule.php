<?php

declare(strict_types=1);

namespace App\Blog;

use App\Blog\Contract\ArticleChoiceProviderInterface;
use App\Blog\Contract\ArticleStatsInterface;
use App\Blog\Contract\PublishedArticleReaderInterface;
use App\Blog\Controller\Admin\ArticleController;
use App\Blog\Repository\ArticleChoiceRepository;
use App\Blog\Repository\ArticleStatsRepository;
use App\Blog\Repository\PublishedArticleReaderRepository;
use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;

/**
 * Enregistre la gestion des articles et son compteur d'articles publiés.
 */
final class BlogModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(ArticleStatsInterface::class, ArticleStatsRepository::class);
        $container->bind(ArticleChoiceProviderInterface::class, ArticleChoiceRepository::class);
        $container->bind(PublishedArticleReaderInterface::class, PublishedArticleReaderRepository::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('admin_articles_index', ['GET'], '/admin/articles', [ArticleController::class, 'index'], AccountRole::Editor);
        $routes->add('admin_articles_new', ['GET'], '/admin/articles/nouveau', [ArticleController::class, 'createForm'], AccountRole::Editor);
        $routes->add('admin_articles_create', ['POST'], '/admin/articles/nouveau', [ArticleController::class, 'store'], AccountRole::Editor);
        $routes->add('admin_articles_edit', ['GET'], '/admin/articles/{id:\d+}', [ArticleController::class, 'editForm'], AccountRole::Editor);
        $routes->add('admin_articles_update', ['POST'], '/admin/articles/{id:\d+}', [ArticleController::class, 'update'], AccountRole::Editor);
    }
}
