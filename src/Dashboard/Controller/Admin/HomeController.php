<?php

declare(strict_types=1);

namespace App\Dashboard\Controller\Admin;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View\ViewFactory;

/**
 * Affiche la page d'accueil du tableau de bord (/admin).
 */
final class HomeController
{
    public function __construct(
        private readonly ViewFactory $views,
    ) {
    }

    public function index(Request $request): Response
    {
        $html = $this->views->create($request)->render('admin/home', [
            'activeRoute' => 'admin_home',
        ]);

        return Response::html($html);
    }
}
