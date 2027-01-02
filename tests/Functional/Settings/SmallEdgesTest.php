<?php

declare(strict_types=1);

namespace App\Tests\Functional\Settings;

use App\Activity\Repository\ActivityLogRepository;
use App\Career\Service\JobOfferViewFactory;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Controller\Admin\LinksController;
use App\Settings\Enum\SettingKey;
use App\Settings\Form\ContactDetailsForm;
use App\Tests\Functional\AdminFunctionalTestCase;
use InvalidArgumentException;
use ReflectionMethod;

/**
 * Vérifie le journal d'activité et les saisies refusées des réglages.
 */
final class SmallEdgesTest extends AdminFunctionalTestCase
{
    protected function setUp(): void
    {
        $this->setUpAdmin();
    }

    protected function tearDown(): void
    {
        $this->db->execute("DELETE FROM activity_log WHERE action = 'essai.journal'");
        $this->tearDownAdmin();
    }

    public function testRecentActivityIsReadBack(): void
    {
        $repository = $this->container->get(ActivityLogRepository::class);
        $repository->insert(null, 'essai.journal', 'cible', ['a' => 1]);
        $recent = $repository->findRecent(5);

        self::assertSame('essai.journal', $recent[0]->action);
        self::assertSame(['a' => 1], $recent[0]->context);
    }

    public function testSettingsRefuseWrongValues(): void
    {
        $settings = $this->container->get(SettingsInterface::class);
        foreach ([
            [SettingKey::SeoLocalAddress, 'oui'],
            [SettingKey::ContactStreet, true],
            [SettingKey::SocialFacebook, 'http://example.com'],
        ] as [$key, $value]) {
            try {
                $settings->set($key, $value);
                self::fail('Une valeur refusée a été enregistrée.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString($key->value, $exception->getMessage());
            }
        }

        $form = $this->container->get(ContactDetailsForm::class);
        $result = $form->parseAndValidate($this->makeRequest('POST', '/admin/coordonnees', [], [
            'phone' => 'abc',
            'email' => 'pas-une-adresse',
            'street' => str_repeat('a', 200),
        ]));
        self::assertCount(3, $result['errors']);

        $links = $this->container->get(LinksController::class);
        // Les interrupteurs sont renvoyés tels quels pour ne rien changer à la base.
        $post = ['focus_switch' => 'chatbot'];
        foreach (SettingKey::cases() as $key) {
            if ($settings->get($key) === true) {
                $post[str_replace('.', '_', $key->value)] = '1';
            }
        }
        self::assertSame(302, $links->save($this->makeRequest('POST', '/admin/liens', [], $post))->statusCode());
    }

    public function testDamagedListsOfAnOfferAreIgnored(): void
    {
        $decode = new ReflectionMethod(JobOfferViewFactory::class, 'decodeList');
        $factory = $this->container->get(JobOfferViewFactory::class);

        self::assertSame([], $decode->invoke($factory, ''));
        self::assertSame([], $decode->invoke($factory, '{pas du json'));
    }
}
