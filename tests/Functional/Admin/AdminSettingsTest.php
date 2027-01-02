<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Core\Security\AccountRole;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Controller\Admin\ContactDetailsController;
use App\Settings\Controller\Admin\LinksController;
use App\Settings\Enum\SettingKey;
use App\Tests\Functional\AdminFunctionalTestCase;

/**
 * Vérifie les écrans Coordonnées et Liens entre pages (droits, CSRF, validation, sauvegarde en base).
 */
final class AdminSettingsTest extends AdminFunctionalTestCase
{
    /** @var array<string, string|bool> */
    private array $snapshot = [];

    /** @var list<SettingKey> */
    private const array ALL_KEYS = [
        SettingKey::ContactPhone,
        SettingKey::ContactEmail,
        SettingKey::ContactStreet,
        SettingKey::ContactCity,
        SettingKey::SocialFacebook,
        SettingKey::SocialInstagram,
        SettingKey::SocialLinkedin,
        SettingKey::SeoLocalAddress,
        SettingKey::LinksRelatedArticles,
        SettingKey::LinksRelatedProjects,
        SettingKey::LinksTrustBanner,
        SettingKey::LinksClientLogos,
    ];

    protected function setUp(): void
    {
        $this->setUpAdmin();
        $settings = $this->container->get(SettingsInterface::class);
        foreach (self::ALL_KEYS as $key) {
            $this->snapshot[$key->value] = $settings->get($key);
        }
    }

    protected function tearDown(): void
    {
        $settings = $this->container->get(SettingsInterface::class);
        foreach (self::ALL_KEYS as $key) {
            if (array_key_exists($key->value, $this->snapshot)) {
                $settings->set($key, $this->snapshot[$key->value]);
            }
        }
        $this->tearDownAdmin();
    }

    public function testContactDetailsValidationSaveAndProtections(): void
    {
        $this->assertUnauthenticatedRedirects('GET', '/admin/coordonnees');
        $this->assertUnauthenticatedRedirects('POST', '/admin/coordonnees');
        $this->assertCsrfRejected('/admin/coordonnees', ['phone' => '+33102030405']);
        $this->assertRouteRole('admin_settings_contact', AccountRole::Admin);
        $this->assertRouteRole('admin_settings_contact_save', AccountRole::Admin);

        $controller = $this->container->get(ContactDetailsController::class);
        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/coordonnees')));

        // Entrées invalides -> 422
        $invalid = $controller->save($this->makeRequest('POST', '/admin/coordonnees', [], [
            'phone' => '',
            'email' => 'invalide',
            'facebook' => 'http://pas-https.example',
        ]));
        self::assertSame(422, $invalid->statusCode());

        // Entrées valides -> 302 + vérifiées en base
        $saved = $controller->save($this->makeRequest('POST', '/admin/coordonnees', [], [
            'phone' => '+33 1 23 45 67 89',
            'email' => 'test@primevisionsolutions.fr',
            'street' => '10 rue de Test',
            'city' => '75001 Paris',
            'facebook' => 'https://facebook.com/primevision',
            'instagram' => '',
            'linkedin' => 'https://linkedin.com/company/primevision',
            'seo_local_address' => '1',
        ]));
        self::assertSame(302, $saved->statusCode());

        $settings = $this->container->get(SettingsInterface::class);
        self::assertSame('+33 1 23 45 67 89', $settings->get(SettingKey::ContactPhone));
        self::assertSame('test@primevisionsolutions.fr', $settings->get(SettingKey::ContactEmail));
        self::assertTrue((bool) $settings->get(SettingKey::SeoLocalAddress));
    }

    public function testInternalLinksToggleAndProtections(): void
    {
        $this->assertUnauthenticatedRedirects('GET', '/admin/liens');
        $this->assertUnauthenticatedRedirects('POST', '/admin/liens');
        $this->assertCsrfRejected('/admin/liens', []);
        $this->assertRouteRole('admin_internal_links_index', AccountRole::Editor);
        $this->assertRouteRole('admin_internal_links_save', AccountRole::Editor);

        $controller = $this->container->get(LinksController::class);
        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/liens')));

        $saved = $controller->save($this->makeRequest('POST', '/admin/liens', [], [
            str_replace('.', '_', SettingKey::LinksRelatedArticles->value) => '1',
            str_replace('.', '_', SettingKey::LinksRelatedProjects->value) => '0',
            str_replace('.', '_', SettingKey::LinksTrustBanner->value) => '1',
            str_replace('.', '_', SettingKey::LinksClientLogos->value) => '0',
        ]));
        self::assertSame(302, $saved->statusCode());

        $settings = $this->container->get(SettingsInterface::class);
        self::assertTrue((bool) $settings->get(SettingKey::LinksRelatedArticles));
        self::assertFalse((bool) $settings->get(SettingKey::LinksRelatedProjects));
        self::assertTrue((bool) $settings->get(SettingKey::LinksTrustBanner));
        self::assertFalse((bool) $settings->get(SettingKey::LinksClientLogos));
    }
}
