<?php

declare(strict_types=1);

namespace App\Tests\Functional\Catalog;

use App\Catalog\Command\SeedCatalogCommand;
use App\Catalog\Controller\Admin\CatalogController;
use App\Catalog\Repository\ServiceRepository;
use App\Catalog\Service\CatalogManager;
use App\Catalog\Service\PriceProvider;
use App\Catalog\Service\ServicePages;
use App\Tests\Functional\AdminFunctionalTestCase;
use RuntimeException;

/**
 * Modifie les formules d'un service d'essai, créé puis retiré, pour ne pas toucher aux tarifs du site.
 */
final class CatalogJourneyTest extends AdminFunctionalTestCase
{
    private const string CODE = 'essai';
    private const string EMPTY_CODE = 'essai-vide';

    protected function setUp(): void
    {
        $this->setUpAdmin();
        $this->removeTestServices();
    }

    protected function tearDown(): void
    {
        $this->removeTestServices();
        $this->tearDownAdmin();
    }

    private function removeTestServices(): void
    {
        $plans = 'SELECT p.id FROM service_plan p JOIN service s ON s.id = p.service_id WHERE s.code IN (:a, :b)';
        $codes = ['a' => self::CODE, 'b' => self::EMPTY_CODE];
        foreach ($this->db->fetchAll($plans, $codes) as $plan) {
            $this->db->execute('DELETE FROM service_plan_translation WHERE plan_id = :id', ['id' => $plan['id']]);
            $this->db->execute('DELETE FROM service_plan WHERE id = :id', ['id' => $plan['id']]);
        }
        $this->db->execute('DELETE FROM service WHERE code IN (:a, :b)', $codes);
    }

    public function testEditingPlans(): void
    {
        $repository = $this->container->get(ServiceRepository::class);
        $serviceId = $repository->insertServiceIfMissing(self::CODE, 'essai-page', 99)['id'];
        self::assertFalse($repository->insertServiceIfMissing(self::CODE, 'essai-page', 99)['created']);
        $repository->insertServiceIfMissing(self::EMPTY_CODE, 'essai-vide', 100);
        $planId = $repository->insertPlanIfMissing($serviceId, 'essentiel', 5000, false, false, 1)['id'];
        self::assertFalse($repository->insertPlanIfMissing($serviceId, 'essentiel', 1, false, false, 1)['created']);
        $repository->insertPlanIfMissing($serviceId, 'second', 10, true, false, 2);
        self::assertTrue($repository->insertPlanTranslationIfMissing($planId, 'fr', 'Essentiel', 'a', 'b', ['un']));
        self::assertFalse($repository->insertPlanTranslationIfMissing($planId, 'fr', 'x', 'x', 'x', []));

        $controller = $this->container->get(CatalogController::class);
        $params = ['code' => self::CODE];
        $plan = static fn (array $fields = []): array => $fields + ['name' => 'Nom', 'price' => '100', 'tagline' => '', 'delay' => '', 'features' => ''];
        $update = fn (array $post, array $route = ['code' => self::CODE]): int => $controller
            ->update($this->makeRequest('POST', '/admin/services/essai', [], $post), $route)
            ->statusCode();

        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/services')));
        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/services', ['q' => 'essai-vide'])));
        $this->assertHtmlOk($controller->edit($this->makeRequest('GET', '/admin/services/essai'), $params));
        $this->assertHtmlOk($controller->edit($this->makeRequest('GET', '/admin/services/essai', ['lang' => 'en']), $params));
        self::assertSame(400, $controller->edit($this->makeRequest('GET', '/admin/services/essai', ['lang' => 'zz']), $params)->statusCode());
        self::assertSame(404, $update([], ['code' => 'inconnu']));
        self::assertSame(400, $update(['locale' => 'zz']));

        $long = str_repeat('a', 300);
        self::assertSame(422, $update(['locale' => 'fr', 'plans' => [
            'essentiel' => $plan(['name' => '', 'price' => 'abc', 'highlighted' => '1', 'is_highlighted' => '1', 'features' => str_repeat("a\n", 20)]),
            'second' => $plan(['name' => $long, 'tagline' => $long, 'delay' => $long, 'features' => $long, 'price' => '0', 'highlighted' => '1', 'is_highlighted' => '1']),
        ]]));

        $saved = ['locale' => 'fr', 'plans' => ['essentiel' => $plan(['price' => '6000']), 'second' => $plan()]];
        self::assertSame(302, $update($saved));
        self::assertSame(302, $update($saved));
        self::assertSame(302, $update(['locale' => 'en', 'plans' => ['essentiel' => $plan(['name' => 'Basic']), 'second' => $plan(['name' => ''])]]));

        $pages = $this->container->get(ServicePages::class);
        self::assertSame([], $pages->plansForService('inconnu'));
        self::assertCount(2, $pages->plansForService(self::CODE, 'en'));
        // Sans points forts traduits, ceux du français sont repris.
        $this->db->execute("UPDATE service_plan_translation SET features = '[\"un\"]' WHERE plan_id = :id AND locale = 'fr'", ['id' => $planId]);
        self::assertSame(['un'], $pages->plansForService(self::CODE, 'en')[0]['features']);
        $this->db->execute("UPDATE service_plan_translation SET tagline = '', delay = '', features = '[]' WHERE plan_id = :id", ['id' => $planId]);
        self::assertSame([], $pages->plansForService(self::CODE, 'en')[0]['features']);

        self::assertSame(302, $update(['locale' => 'en', 'plans' => ['essentiel' => $plan(['name' => '']), 'second' => $plan(['name' => ''])]]));
        self::assertNull($repository->findPlanTranslation($planId, 'en'));

        // Un prix au-delà de ce que le simulateur annonce est signalé.
        $warnings = $this->container->get(CatalogManager::class)->simulatorWarnings('web', $repository->findPlansByServiceId($serviceId));
        self::assertNotEmpty($warnings);
    }

    public function testUnknownPriceAndCommand(): void
    {
        self::assertNotSame('', $this->container->get(SeedCatalogCommand::class)->description());
        $this->expectException(RuntimeException::class);
        $this->container->get(PriceProvider::class)->planPrice('inconnu', 'inconnu');
    }
}
