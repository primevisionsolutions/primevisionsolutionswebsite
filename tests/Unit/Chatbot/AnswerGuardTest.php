<?php

declare(strict_types=1);

namespace App\Tests\Unit\Chatbot;

use App\Chatbot\Service\AnswerGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie le rejet des montants inventés, des commissions et des liens externes.
 */
final class AnswerGuardTest extends TestCase
{
    private const string SOURCES = "Essentiel 790\u{00A0}€ HT. Professionnel 1\u{00A0}490\u{00A0}€ HT. Maintenance 49 € par mois.";

    #[DataProvider('answers')]
    public function testAnswers(string $answer, bool $accepted): void
    {
        self::assertSame($accepted, (new AnswerGuard())->accepts($answer, self::SOURCES));
    }

    /** @return iterable<string, array{string, bool}> */
    public static function answers(): iterable
    {
        yield 'prix du catalogue' => ['Un site commence à 790 € HT.', true];
        yield 'autre écriture du même prix' => ['Comptez 1490 euros.', true];
        yield 'sans montant, en 3 à 4 semaines' => ['Comptez 3 à 4 semaines, jusqu’à 6 pages.', true];
        yield 'adresse du site' => ['Écrivez à contact@primevisionsolutions.fr.', true];
        yield 'prix inventé' => ['Un site commence à 500 € HT.', false];
        yield 'prix inventé sans symbole' => ['Un site commence à 1 200 HT.', false];
        yield 'milliers abrégés' => ['Comptez 3 k€.', false];
        yield 'symbole avant' => ['Comptez € 250.', false];
        yield 'commission' => ['Nous prenons une Commission sur les ventes.', false];
        yield 'lien externe' => ['Voyez https://exemple.org pour cela.', false];
        yield 'nom de domaine' => ['Voyez autre-agence.com.', false];
    }

    public function testMarkdownIsRemoved(): void
    {
        self::assertSame('Formule Complète.', (new AnswerGuard())->plain('Formule **Complète**.'));
    }
}
