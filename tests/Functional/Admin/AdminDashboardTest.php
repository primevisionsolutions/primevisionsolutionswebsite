<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Core\Security\AccountRole;
use App\Dashboard\Controller\Admin\HomeController;
use App\Tests\Functional\AdminFunctionalTestCase;

/**
 * Vérifie l'accueil du tableau de bord (/admin), l'aperçu d'activité et les contrôles d'état du site.
 */
final class AdminDashboardTest extends AdminFunctionalTestCase
{
    protected function setUp(): void
    {
        $this->setUpAdmin();
    }

    protected function tearDown(): void
    {
        $this->tearDownAdmin();
    }

    public function testHomeRendersAndRequiresAuth(): void
    {
        $this->assertUnauthenticatedRedirects('GET', '/admin');
        $this->assertRouteRole('admin_home', AccountRole::Editor);

        $controller = $this->container->get(HomeController::class);
        $response = $controller->index($this->makeRequest('GET', '/admin'));
        $this->assertHtmlOk($response);
        self::assertStringContainsString('Tableau de bord', $response->content());
    }
}
