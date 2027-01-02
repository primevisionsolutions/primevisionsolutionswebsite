<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Content\Service\ContentWriter;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;

/**
 * Vérifie que la fenêtre du chatbot n'apparaît que lorsqu'il est activé, avec des textes modifiables.
 */
final class ChatbotWindowTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        $this->bootKernel();
    }

    protected function tearDown(): void
    {
        $this->enable(false);
        $this->container->get(ContentWriter::class)->resetField('chatbot.fenetre.bonjour', 'fr');
    }

    public function testNothingAppearsWhileTheChatbotIsDisabled(): void
    {
        $this->enable(false);
        $home = $this->get('/')->content();

        self::assertStringNotContainsString('pvbot', $home);
        self::assertStringNotContainsString('chatbot.css', $home);
        self::assertStringNotContainsString('id="assistant"', $this->get('/confidentialite')->content());
    }

    public function testWindowAndPrivacyParagraphAppearWhenEnabled(): void
    {
        $this->enable(true);
        $home = $this->get('/')->content();
        $privacy = $this->get('/confidentialite')->content();

        self::assertStringContainsString('data-module="chatbot"', $home);
        self::assertStringContainsString('chatbot.css', $home);
        self::assertStringContainsString('Combien coûte un site', $home);
        self::assertStringContainsString('name="_token"', $home);
        self::assertStringContainsString('Réponses générées par une IA', $home);
        self::assertStringContainsString('id="assistant"', $privacy);
        self::assertStringContainsString('90 jours après le dernier message', $privacy);
    }

    public function testWindowTextsComeFromTheDashboard(): void
    {
        $this->enable(true);
        $this->container->get(ContentWriter::class)->saveSection('chatbot', 'fenetre', 'fr', ['bonjour' => 'Salut PVTEST']);

        self::assertStringContainsString('Salut PVTEST', $this->get('/')->content());
    }

    private function enable(bool $enabled): void
    {
        $this->container->get(SettingsInterface::class)->set(SettingKey::ChatbotEnabled, $enabled);
    }
}
