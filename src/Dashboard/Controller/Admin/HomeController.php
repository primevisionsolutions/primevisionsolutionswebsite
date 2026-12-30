<?php

declare(strict_types=1);

namespace App\Dashboard\Controller\Admin;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View\ViewFactory;
use App\Dashboard\Service\ActivityOverview;
use App\Dashboard\Service\SiteHealth;

/**
 * Affiche la page d'accueil du tableau de bord (/admin) avec activité et état du site.
 */
final class HomeController
{
    public function __construct(
        private readonly ActivityOverview $activityOverview,
        private readonly SiteHealth $siteHealth,
        private readonly ViewFactory $views,
    ) {
    }

    public function index(Request $request): Response
    {
        $html = $this->views->create($request)->render('admin/home', [
            'activeRoute' => 'admin_home',
            'overview' => $this->activityOverview->snapshot(),
            'healthChecks' => $this->siteHealth->checks(),
        ]);

        return Response::html($html);
    }
}
