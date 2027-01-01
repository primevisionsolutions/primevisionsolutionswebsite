<?php

declare(strict_types=1);

namespace App\Tests\Unit\Estimate;

use App\Content\Contract\ContentReaderInterface;
use App\Content\Contract\TokenReplacerInterface;
use App\Core\Http\Request;
use App\Estimate\Dto\EstimateLeadInput;
use App\Estimate\Form\EstimateLeadForm;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie la validation et la lecture des choix du simulateur par EstimateLeadForm.
 */
final class EstimateLeadFormTest extends TestCase
{
    public function testRejectsInvalidContactFields(): void
    {
        $form = $this->createForm();
        $request = new Request('POST', '/simulateur-devis', [], [
            'service' => 'web',
            'nom' => '',
            'email' => 'invalide',
            'telephone' => 'abc',
            'note' => str_repeat('a', EstimateLeadForm::NOTE_MAX + 1),
        ]);

        $result = $form->handle($request);
        self::assertFalse($result->isValid());
        $errors = $result->errors();
        self::assertArrayHasKey('nom', $errors);
        self::assertArrayHasKey('email', $errors);
        self::assertArrayHasKey('telephone', $errors);
        self::assertArrayHasKey('note', $errors);
        self::assertArrayHasKey('consentement', $errors);
    }

    public function testRejectsUnknownServiceCode(): void
    {
        $form = $this->createForm();
        $request = new Request('POST', '/simulateur-devis', [], [
            'service' => 'inconnu',
            'nom' => 'Bob',
            'email' => 'bob@example.com',
            'consentement' => '1',
        ]);

        $result = $form->handle($request);
        self::assertFalse($result->isValid());
        self::assertArrayHasKey('service', $result->errors());
        self::assertNull(EstimateLeadForm::readEstimateInput($request));
    }

    public function testAcceptsValidInputAndFiltersUnknownOptions(): void
    {
        $form = $this->createForm();
        $request = new Request('POST', '/simulateur-devis', [], [
            'service' => 'web',
            'palier' => '1',
            'elements' => '5',
            'options' => ['seo', 'option_inconnue', 'seo'],
            'forfait' => 'inexistant',
            'prioritaire' => 'on',
            'affichage' => 'ttc',
            'nom' => 'Bob',
            'email' => 'bob@example.com',
            'telephone' => '+33 6 12 34 56 78',
            'consentement' => '1',
        ]);

        $result = $form->handle($request);
        self::assertTrue($result->isValid());
        $data = $result->data();
        self::assertInstanceOf(EstimateLeadInput::class, $data);
        self::assertSame('web', $data->estimate->service);
        self::assertSame(1, $data->estimate->tier);
        self::assertSame(5, $data->estimate->elements);
        self::assertSame(['seo'], $data->estimate->options);
        self::assertSame('none', $data->estimate->plan);
        self::assertTrue($data->estimate->priority);
        self::assertTrue($data->estimate->ttc);
    }

    private function createForm(): EstimateLeadForm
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

        $tokens = new class () implements TokenReplacerInterface {
            public function replace(string $text): string
            {
                return $text;
            }
        };

        return new EstimateLeadForm($content, $tokens);
    }
}
