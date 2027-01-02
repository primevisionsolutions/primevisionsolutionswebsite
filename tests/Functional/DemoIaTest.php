<?php

declare(strict_types=1);

namespace App\Tests\Functional;

/**
 * Vérifie le rendu serveur de /demo-ia (4 métiers, bouton Recommencer, données JSON) et la sûreté de demo-chat.js.
 */
final class DemoIaTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        $this->bootKernel();
    }

    public function testDemoIaRendersFourTradesRestartAndUsesNoInnerHtml(): void
    {
        $res = $this->get('/demo-ia');
        self::assertSame(200, $res->statusCode());
        $html = $res->content();

        $buttons = preg_match_all('/data-demo-trade="[^"]+"/', $html, $matches);
        self::assertSame(4, $buttons, 'La démonstration IA doit proposer exactement 4 métiers.');
        self::assertStringContainsString('data-demo-restart', $html, 'Le bouton Recommencer doit être présent.');

        self::assertSame(1, preg_match('/data-demo-trades="([^"]+)"/', $html, $tradesMatch));
        $decoded = json_decode(html_entity_decode($tradesMatch[1], ENT_QUOTES, 'UTF-8'), true);
        self::assertIsArray($decoded);
        self::assertCount(4, $decoded, 'Le JSON data-demo-trades doit décrire 4 métiers.');

        $jsPath = dirname(__DIR__, 2) . '/public/assets/js/modules/demo-chat.js';
        self::assertFileExists($jsPath);
        $js = (string) file_get_contents($jsPath);
        self::assertStringNotContainsString('innerHTML', $js);
        self::assertStringNotContainsString('fetch(', $js);
        self::assertStringNotContainsString('XMLHttpRequest', $js);
    }
}
