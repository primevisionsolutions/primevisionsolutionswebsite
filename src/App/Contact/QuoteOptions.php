<?php

declare(strict_types=1);

namespace App\Contact;

use App\Support\Text;
use App\Support\Translator;

/**
 * Questions de qualification du formulaire de devis (type de projet, budget, délai) et leurs libellés.
 * Les réponses sont ajoutées au message : le schéma SQL n'a pas besoin de colonnes supplémentaires.
 */
final class QuoteOptions
{
    /** Réponse retenue quand le visiteur ne choisit rien (ou envoie une valeur inconnue). */
    public const DEFAULTS = ['type' => 'nsp', 'budget' => 'nsp', 'delai' => 'flex'];

    /**
     * @param array<string, string> $types
     * @param array<string, string> $budgets
     * @param array<string, string> $delays
     */
    public function __construct(
        public readonly string $taxSuffix,
        public readonly array $types,
        public readonly array $budgets,
        public readonly array $delays,
    ) {}

    public static function fromTranslator(Translator $t): self
    {
        $ht = $t->get('ct.s1.ht', 'HT');
        $euro = Text::euro(...);

        return new self(
            $ht,
            [
                'new' => $t->get('ct.qt.new'),
                'refonte' => $t->get('ct.qt.refonte'),
                'evol' => $t->get('ct.qt.evol'),
                'nsp' => $t->get('ct.qt.nsp'),
            ],
            [
                's' => $t->get('ct.qb.lt').' '.$euro(1500).' '.$ht,
                'm' => $euro(1500).' '.$t->get('ct.qb.to').' '.$euro(4000).' '.$ht,
                'l' => $euro(4000).' '.$t->get('ct.qb.to').' '.$euro(10000).' '.$ht,
                'xl' => $t->get('ct.qb.gt').' '.$euro(10000).' '.$ht,
                'nsp' => $t->get('ct.qb.nsp'),
            ],
            [
                'asap' => $t->get('ct.qd.asap'),
                'court' => $t->get('ct.qd.court'),
                'long' => $t->get('ct.qd.long'),
                'flex' => $t->get('ct.qd.flex'),
            ],
        );
    }

    /**
     * Choix possibles d'une question : « type », « budget » ou « delai ».
     *
     * @return array<string, string>
     */
    public function choices(string $question): array
    {
        return match ($question) {
            'type' => $this->types,
            'budget' => $this->budgets,
            'delai' => $this->delays,
            default => [],
        };
    }
}
