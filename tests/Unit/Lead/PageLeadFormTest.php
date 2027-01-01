<?php

declare(strict_types=1);

namespace App\Tests\Unit\Lead;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Lead\Contract\LeadInput;
use App\Lead\Contract\LeadSource;
use App\Lead\Form\PageLeadForm;
use App\Localization\Contract\LocaleProviderInterface;
use App\Localization\Entity\Locale;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie la validation des entrées valides et invalides de PageLeadForm.
 */
final class PageLeadFormTest extends TestCase
{
    public function testRejectsInvalidInputs(): void
    {
        $form = $this->createForm();
        $request = new Request('POST', '/contact', [], [
            'nom' => '',
            'email' => 'non-valide',
            'projet' => 'court',
            'service' => 'inconnu',
        ]);

        $result = $form->handle($request);
        self::assertFalse($result->isValid());
        $errors = $result->errors();
        self::assertArrayHasKey('nom', $errors);
        self::assertArrayHasKey('email', $errors);
        self::assertArrayHasKey('projet', $errors);
        self::assertArrayHasKey('consent', $errors);
    }

    public function testRejectsTooLongProject(): void
    {
        $form = $this->createForm();
        $request = new Request('POST', '/contact', [], [
            'nom' => 'Alice',
            'email' => 'alice@example.com',
            'projet' => str_repeat('x', 3001),
            'consent' => '1',
        ]);

        $result = $form->handle($request);
        self::assertFalse($result->isValid());
        self::assertArrayHasKey('projet', $result->errors());
    }

    public function testAcceptsValidInputAndNormalizesUnknownService(): void
    {
        $form = $this->createForm();
        $request = new Request('POST', '/contact', [], [
            'nom' => "Alice\r\nDupont",
            'email' => 'alice@example.com',
            'projet' => 'Besoin d’un site vitrine rapide et clair.',
            'service' => 'service_inconnu',
            'consent' => '1',
        ]);

        $result = $form->handle($request);
        self::assertTrue($result->isValid());
        $data = $result->data();
        self::assertInstanceOf(LeadInput::class, $data);
        self::assertSame(LeadSource::Page, $data->source);
        self::assertSame('Alice Dupont', $data->name);
        self::assertNull($data->serviceCode);
        self::assertSame('fr', $data->locale);
    }

    private function createForm(): PageLeadForm
    {
        $content = new class () implements ContentReaderInterface {
            public function text(string $key, ?string $locale = null): string
            {
                return $key;
            }

            public function html(string $key, ?string $locale = null): string
            {
                return '';
            }

            public function items(string $key, ?string $locale = null): array
            {
                return [];
            }

            public function flag(string $key): bool
            {
                return false;
            }

            public function section(string $page, string $section, ?string $locale = null): array
            {
                return [];
            }
        };

        $locales = new class () implements LocaleProviderInterface {
            private Locale $fr;

            public function __construct()
            {
                $this->fr = new Locale(1, 'fr', 'Français', true, true, true, 1, '2026-01-01 00:00:00', '2026-01-01 00:00:00');
            }

            public function all(): array
            {
                return [$this->fr];
            }

            public function active(): array
            {
                return [$this->fr];
            }

            public function indexable(): array
            {
                return [$this->fr];
            }

            public function default(): Locale
            {
                return $this->fr;
            }

            public function current(): string
            {
                return 'fr';
            }

            public function exists(string $code): bool
            {
                return $code === 'fr';
            }
        };

        return new PageLeadForm($content, $locales);
    }
}
