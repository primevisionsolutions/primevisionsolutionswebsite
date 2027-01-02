<?php

declare(strict_types=1);

namespace App\Blog;

use App\Blog\Command\ImportArticlesCommand;
use App\Blog\Command\SeedArticlesCommand;
use App\Blog\Contract\ArticleChoiceProviderInterface;
use App\Blog\Contract\ArticleStatsInterface;
use App\Blog\Contract\PublishedArticleReaderInterface;
use App\Blog\Contract\PublishedArticleUrlCheckerInterface;
use App\Blog\Controller\Admin\ArticleController as AdminArticleController;
use App\Blog\Controller\Site\ArticleController;
use App\Blog\Controller\Site\ArticleListController;
use App\Blog\Repository\ArticleChoiceRepository;
use App\Blog\Repository\ArticleStatsRepository;
use App\Blog\Repository\PublishedArticleReaderRepository;
use App\Blog\Service\ArticleKnowledgeSource;
use App\Blog\Service\BlogSitemapProvider;
use App\Blog\Service\PublishedArticleUrlChecker;
use App\Chatbot\Contract\KnowledgeSourceInterface;
use App\Core\Console\CommandInterface;
use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Seo\Contract\SitemapProviderInterface;

/**
 * Enregistre la gestion des articles, la page publique du blog et sa commande de peuplement.
 */
final class BlogModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->tag(KnowledgeSourceInterface::class, ArticleKnowledgeSource::class);
        $container->bind(ArticleStatsInterface::class, ArticleStatsRepository::class);
        $container->bind(ArticleChoiceProviderInterface::class, ArticleChoiceRepository::class);
        $container->bind(PublishedArticleReaderInterface::class, PublishedArticleReaderRepository::class);
        $container->bind(PublishedArticleUrlCheckerInterface::class, PublishedArticleUrlChecker::class);
        $container->tag(CommandInterface::class, SeedArticlesCommand::class);
        $container->tag(CommandInterface::class, ImportArticlesCommand::class);
        $container->tag(SitemapProviderInterface::class, BlogSitemapProvider::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('site_blog_index', ['GET', 'HEAD'], '/blog', [ArticleListController::class, 'index']);
        $routes->add('site_blog_show', ['GET', 'HEAD'], '/blog/{slug}', [ArticleController::class, 'show']);
        $routes->add('admin_articles_index', ['GET'], '/admin/articles', [AdminArticleController::class, 'index'], AccountRole::Editor);
        $routes->add('admin_articles_new', ['GET'], '/admin/articles/nouveau', [AdminArticleController::class, 'createForm'], AccountRole::Editor);
        $routes->add('admin_articles_create', ['POST'], '/admin/articles/nouveau', [AdminArticleController::class, 'store'], AccountRole::Editor);
        $routes->add('admin_articles_edit', ['GET'], '/admin/articles/{id:\d+}', [AdminArticleController::class, 'editForm'], AccountRole::Editor);
        $routes->add('admin_articles_update', ['POST'], '/admin/articles/{id:\d+}', [AdminArticleController::class, 'update'], AccountRole::Editor);
    }
}
