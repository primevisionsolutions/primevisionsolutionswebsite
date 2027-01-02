<?php

declare(strict_types=1);

namespace App\Tests\Unit\SiteAudit;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\SiteAudit\Dto\AuditLeadInput;
use App\SiteAudit\Form\AuditLeadForm;
use App\SiteAudit\Http\UrlNormalizer;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie la validation des entrées valides et invalides de AuditLeadForm.
 */
final class AuditLeadFormTest extends TestCase
{
    public function testRejectsInvalidInputs(): void
    {
        $form = $this->createForm();
        $request = new Request('POST', '/audit-site', [], [
            'url' => 'javascript:alert(1)',
            'nom' => '',
            'email' => 'invalide',
            'telephone' => 'abc',
            'objectif' => str_repeat('a', AuditLeadForm::PRIORITY_MAX + 1),
        ]);

        $result = $form->handle($request);
        self::assertFalse($result->isValid());
        $errors = $result->errors();
        self::assertArrayHasKey('url', $errors);
        self::assertArrayHasKey('nom', $errors);
        self::assertArrayHasKey('email', $errors);
        self::assertArrayHasKey('telephone', $errors);
        self::assertArrayHasKey('objectif', $errors);
        self::assertArrayHasKey('consentement', $errors);
    }

    public function testRejectsEmptyUrl(): void
    {
        $form = $this->createForm();
        $request = new Request('POST', '/audit-site', [], [
            'url' => '',
            'nom' => 'Claire',
            'email' => 'claire@example.com',
            'consentement' => '1',
        ]);

        $result = $form->handle($request);
        self::assertFalse($result->isValid());
        self::assertArrayHasKey('url', $result->errors());
    }

    public function testAcceptsValidInput(): void
    {
        $form = $this->createForm();
        $request = new Request('POST', '/audit-site', [], [
            'url' => 'https://example.com',
            'nom' => 'Claire',
            'email' => 'claire@example.com',
            'telephone' => '+33 1 23 45 67 89',
            'objectif' => 'Améliorer la vitesse mobile.',
            'consentement' => '1',
            'report_json' => '{}',
            'report_signature' => 'sig123',
        ]);

        $result = $form->handle($request);
        self::assertTrue($result->isValid());
        $data = $result->data();
        self::assertInstanceOf(AuditLeadInput::class, $data);
        self::assertSame('https://example.com', $data->url);
        self::assertSame('Claire', $data->name);
        self::assertSame('sig123', $data->reportSignature);
    }

    private function createForm(): AuditLeadForm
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

        return new AuditLeadForm($content, new UrlNormalizer());
    }
}
