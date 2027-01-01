<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Catalog\Controller\Admin\CatalogController;
use App\Catalog\Entity\ServicePlan;
use App\Catalog\Repository\ServiceRepository;
use App\Core\Security\AccountRole;
use App\Tests\Functional\AdminFunctionalTestCase;

/**
 * Vérifie le dashboard des services et formules (affichage, validation, mise à jour en base, droits et CSRF).
 */
final class AdminCatalogTest extends AdminFunctionalTestCase
{
    private ?int $originalPrice = null;

    private ?int $planId = null;

    protected function setUp(): void
    {
        $this->setUpAdmin();
    }

    protected function tearDown(): void
    {
        if ($this->planId !== null && $this->originalPrice !== null) {
            $this->db->execute('UPDATE service_plan SET price = :p WHERE id = :id', [
                'p' => $this->originalPrice,
                'id' => $this->planId,
            ]);
        }
        $this->planId = null;
        $this->tearDownAdmin();
    }

    public function testCatalogEditValidationUpdateAndProtections(): void
    {
        $this->assertUnauthenticatedRedirects('GET', '/admin/services');
        $this->assertUnauthenticatedRedirects('POST', '/admin/services/web');
        $this->assertCsrfRejected('/admin/services/web', ['locale' => 'fr']);
        $this->assertRouteRole('admin_catalog_index', AccountRole::Admin);
        $this->assertRouteRole('admin_catalog_edit', AccountRole::Admin);
        $this->assertRouteRole('admin_catalog_update', AccountRole::Admin);

        $controller = $this->container->get(CatalogController::class);
        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/services')));
        $this->assertHtmlOk($controller->edit($this->makeRequest('GET', '/admin/services/web'), ['code' => 'web']));
        self::assertSame(404, $controller->edit($this->makeRequest('GET', '/admin/services/inconnu'), ['code' => 'inconnu'])->statusCode());

        $repo = $this->container->get(ServiceRepository::class);
        $service = $repo->findByCode('web');
        self::assertNotNull($service);
        $plans = $repo->findPlansByServiceId($service->id);
        self::assertNotEmpty($plans);

        $first = $plans[0];
        $this->planId = $first->id;
        $this->originalPrice = $first->price;

        $invalidPost = ['locale' => 'fr', 'plans' => $this->buildPlansPayload($repo, $plans, [$first->code => '-10'])];
        self::assertSame(422, $controller->update($this->makeRequest('POST', '/admin/services/web', [], $invalidPost), ['code' => 'web'])->statusCode());

        $newPrice = $first->price + 100;
        $validPost = ['locale' => 'fr', 'plans' => $this->buildPlansPayload($repo, $plans, [$first->code => (string) $newPrice])];
        $updated = $controller->update($this->makeRequest('POST', '/admin/services/web', [], $validPost), ['code' => 'web']);
        self::assertSame(302, $updated->statusCode());

        $row = $this->db->fetchOne('SELECT price FROM service_plan WHERE id = :id', ['id' => $first->id]);
        self::assertSame($newPrice, (int) ($row['price'] ?? 0));
    }

    /**
     * @param list<ServicePlan> $plans
     * @param array<string, string> $priceOverrides
     * @return array<string, array<string, string>>
     */
    private function buildPlansPayload(ServiceRepository $repo, array $plans, array $priceOverrides): array
    {
        $payload = [];
        foreach ($plans as $plan) {
            $tr = $repo->findPlanTranslation($plan->id, 'fr');
            $payload[$plan->code] = [
                'name' => $tr !== null ? $tr->name : $plan->code,
                'tagline' => $tr !== null ? $tr->tagline : '',
                'delay' => $tr !== null ? $tr->delay : '',
                'features' => $tr !== null ? implode("\n", $tr->features) : '',
                'price' => $priceOverrides[$plan->code] ?? (string) $plan->price,
                'is_highlighted' => $plan->isHighlighted ? '1' : '0',
            ];
        }

        return $payload;
    }
}
