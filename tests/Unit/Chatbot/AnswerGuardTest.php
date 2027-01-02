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
    private const string SOURCES = "Essentiel 790\u{00A0}€ HT. Professionnel 1\u{00A0}490\u{00A0}€ HT. Chatbot 990\u{00A0}€ HT. Audit 690\u{00A0}€ HT. Maintenance 49 € par mois.";

    #[DataProvider('answers')]
    public function testAnswers(string $answer, bool $accepted): void
    {
        self::assertSame($accepted, (new AnswerGuard())->accepts($answer, self::SOURCES, self::SOURCES));
    }

    /** @return iterable<string, array{string, bool}> */
    public static function answers(): iterable
    {
        yield 'prix du catalogue' => ['Un site commence à 790 € HT.', true];
        yield 'autre écriture du même prix' => ['Comptez 1490 euros.', true];
        yield 'total de deux prix de la fiche avec détail' => ['Comptez 790 € HT pour un site Essentiel et 990 € HT pour un chatbot, soit 1 780 € HT.', true];
        yield 'total de trois prix de la fiche avec détail' => ['Comptez 790 € HT, 990 € HT et 690 € HT, soit 2 470 € HT.', true];
        yield 'total sans détail des prix' => ['Un site vitrine coûte 1 780 € HT.', false];
        yield 'sans montant, en 3 à 4 semaines' => ['Comptez 3 à 4 semaines, jusqu’à 6 pages.', true];
        yield 'adresse du site' => ['Écrivez à contact@primevisionsolutions.fr.', true];
        yield 'prix inventé' => ['Un site commence à 500 € HT.', false];
        yield 'addition mensuel et prix unique' => ['Comptez 839 € HT au total.', false];
        yield 'addition mensuel et prix unique même avec détail' => ['Comptez 790 € HT et 49 € par mois, soit 839 € HT.', false];
        yield 'prix inventé sans symbole' => ['Un site commence à 1 200 HT.', false];
        yield 'milliers abrégés' => ['Comptez 3 k€.', false];
        yield 'symbole avant' => ['Comptez € 250.', false];
        yield 'commission' => ['Nous prenons une Commission sur les ventes.', false];
        yield 'lien externe' => ['Voyez https://exemple.org pour cela.', false];
        yield 'nom de domaine' => ['Voyez autre-agence.com.', false];
    }

    public function testRejectionReportsReasonAndRefusedAmounts(): void
    {
        $guard = new AnswerGuard();

        self::assertNull($guard->rejection('Comptez 790 € HT et 990 € HT, soit 1 780 € HT.', self::SOURCES, self::SOURCES));
        self::assertSame(
            ['reason' => 'unverified_amounts', 'amounts' => ['1780']],
            $guard->rejection('Un site vitrine coûte 1 780 € HT.', self::SOURCES, self::SOURCES),
        );
        self::assertSame(
            ['reason' => 'unverified_amounts', 'amounts' => ['500']],
            $guard->rejection('Comptez 500 € HT.', self::SOURCES, self::SOURCES),
        );
        self::assertSame(
            ['reason' => 'unverified_amounts', 'amounts' => ['839']],
            $guard->rejection('Comptez 790 € HT et 49 € par mois, soit 839 € HT.', self::SOURCES, self::SOURCES),
        );
        self::assertSame(
            ['reason' => 'commission', 'amounts' => []],
            $guard->rejection('Nous prenons une commission.', self::SOURCES, self::SOURCES),
        );
        self::assertSame(
            ['reason' => 'external_link', 'amounts' => []],
            $guard->rejection('Voyez https://exemple.org.', self::SOURCES, self::SOURCES),
        );
        self::assertTrue($guard->hasTotal('790 € HT et 990 € HT, soit 1 780 € HT.', self::SOURCES));
        self::assertFalse($guard->hasTotal('Un site coûte 790 € HT.', self::SOURCES));
    }

    public function testMarkdownIsRemoved(): void
    {
        self::assertSame('Formule Complète.', (new AnswerGuard())->plain('Formule **Complète**.'));
    }
}
