<?php

declare(strict_types=1);

namespace App\Tests\Functional\Localization;

use App\Core\Console\ConsoleOutput;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Localization\Command\SeedLocalesCommand;
use App\Localization\Controller\Admin\LocaleController;
use App\Localization\Middleware\LocaleMiddleware;
use App\Localization\Repository\LocaleRepository;
use App\Localization\Service\LocaleManager;
use App\Localization\Service\LocaleProvider;
use App\Tests\Functional\AdminFunctionalTestCase;
use RuntimeException;

/**
 * Gère les langues depuis le tableau de bord et choisit celle du visiteur.
 */
final class LocaleJourneyTest extends AdminFunctionalTestCase
{
    /** Code absent des langues livrées avec le site. */
    private const string CODE = 'de';

    protected function setUp(): void
    {
        $this->setUpAdmin();
        $this->db->execute('DELETE FROM locale WHERE code = :c', ['c' => self::CODE]);
    }

    protected function tearDown(): void
    {
        $this->db->execute('DELETE FROM locale WHERE code = :c', ['c' => self::CODE]);
        $this->tearDownAdmin();
    }

    public function testManagementScreens(): void
    {
        $controller = $this->container->get(LocaleController::class);
        $post = fn (array $fields): Request => $this->makeRequest('POST', '/admin/langues', [], $fields);
        $params = ['code' => self::CODE];
        $create = fn (array $fields): int => $controller->create($post($fields))->statusCode();
        $update = fn (array $fields): int => $controller->update($post($fields), $params)->statusCode();

        foreach ([[], ['status' => 'active'], ['status' => 'hidden'], ['q' => 'zzz']] as $query) {
            $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/langues', $query)));
        }
        $this->assertHtmlOk($controller->createForm($this->makeRequest('GET', '/admin/langues/nouveau')));

        self::assertSame(422, $create(['code' => 'zz', 'label' => '', 'position' => 'abc']));
        self::assertSame(422, $create(['code' => self::CODE, 'label' => str_repeat('a', 200)]));
        self::assertSame(422, $create(['code' => 'fr', 'label' => 'Français']));
        self::assertSame(302, $create(['code' => self::CODE, 'label' => 'Deutsch', 'position' => '']));
        $this->assertHtmlOk($controller->edit($this->makeRequest('GET', '/admin/langues/de'), $params));

        self::assertSame(422, $update(['label' => '']));
        self::assertSame(302, $update(['label' => 'Allemand', 'position' => '20', 'is_active' => '1']));
        self::assertSame(302, $update(['label' => 'Allemand', 'position' => '20', 'is_active' => '1']));
        self::assertSame(302, $update(['action' => 'show']));
        self::assertSame(302, $update(['action' => 'hide']));
        self::assertSame(302, $update(['action' => 'show']));
        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/langues')));

        self::assertSame(404, $controller->edit($this->makeRequest('GET', '/admin/langues/xx'), ['code' => 'xx'])->statusCode());
        self::assertSame(404, $controller->update($post([]), ['code' => 'xx'])->statusCode());
        // La langue par défaut ne peut être ni masquée ni retirée des moteurs de recherche.
        self::assertSame(302, $controller->update($post(['action' => 'hide']), ['code' => 'fr'])->statusCode());

        $french = $this->container->get(LocaleRepository::class)->findByCode('fr');
        self::assertNotNull($french);
        $manager = $this->container->get(LocaleManager::class);
        self::assertFalse($manager->update($french, 'Français', false, true, 1)['ok']);
        self::assertFalse($manager->update($french, 'Français', true, false, 1)['ok']);
    }

    public function testVisitorLanguage(): void
    {
        $this->container->get(LocaleRepository::class)->upsert(self::CODE, 'Deutsch', false, true, false, 30);
        $middleware = $this->container->get(LocaleMiddleware::class);
        $next = static fn (Request $request): Response => Response::html((string) $request->attribute('_locale'));
        $visit = fn (array $query, array $cookies = [], string $path = '/tarifs', string $method = 'GET'): Response => $middleware
            ->process(new Request($method, $path, $query, [], $cookies, ['host' => 'localhost'], [], '', '127.0.0.1', false), $next);

        self::assertSame('de', $visit(['lang' => 'DE'])->content());
        self::assertSame('de', $visit([], [LocaleMiddleware::COOKIE_NAME => 'de'])->content());
        self::assertSame('fr', $visit([], [LocaleMiddleware::COOKIE_NAME => 'zz'])->content());
        self::assertSame('fr', $visit(['lang' => ' '])->content());
        self::assertSame('fr', $visit([], [], '/admin/textes')->content());

        // La langue par défaut ne reste pas dans l'adresse.
        $previous = $_SERVER['REQUEST_URI'] ?? null;
        $_SERVER['REQUEST_URI'] = '/tarifs?lang=fr&offre=1';
        try {
            self::assertSame('/tarifs?offre=1', $visit(['lang' => 'fr'])->headers()['Location']);
        } finally {
            if ($previous === null) {
                unset($_SERVER['REQUEST_URI']);
            } else {
                $_SERVER['REQUEST_URI'] = $previous;
            }
        }
    }

    public function testLanguageLists(): void
    {
        $repository = $this->container->get(LocaleRepository::class);
        self::assertSame('fr', $repository->findDefault()?->code);
        $provider = new LocaleProvider($repository);
        self::assertSame('fr', $provider->current());
        self::assertNotEmpty($provider->active());
        self::assertNotEmpty($provider->indexable());
        $provider->setCurrent('fr');
        self::assertSame('fr', $provider->current());
    }

    public function testFrenchRemainsWhenNoLanguageIsRecorded(): void
    {
        try {
            $this->db->transaction(function (): void {
                $this->db->execute('DELETE FROM locale');
                $provider = new LocaleProvider($this->container->get(LocaleRepository::class));
                self::assertSame('fr', $provider->default()->code);
                self::assertCount(1, $provider->all());
                self::assertFalse($provider->exists('de'));
                // La suppression ne doit pas rester.
                throw new RuntimeException('annulation');
            });
        } catch (RuntimeException $exception) {
            self::assertSame('annulation', $exception->getMessage());
        }

        $command = $this->container->get(SeedLocalesCommand::class);
        self::assertNotSame('', $command->description());
        self::assertSame('app:seed:locales', $command->name());
        ob_start();
        self::assertSame(0, $command->run([], new ConsoleOutput()));
        ob_end_clean();
    }
}
