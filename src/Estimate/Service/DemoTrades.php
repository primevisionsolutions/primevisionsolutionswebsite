<?php

declare(strict_types=1);

namespace App\Estimate\Service;

use App\Content\Contract\ContentReaderInterface;

/**
 * Lit les métiers de la démonstration IA et leur conversation écrite à l'avance.
 */
final class DemoTrades
{
    public const string PAGE = 'demo-ia';

    public const array CODES = ['batiment', 'cabinet', 'boutique', 'entreprises'];

    /** Choix du formulaire quand aucun des métiers montrés ne convient. */
    public const string OTHER = 'autre';

    public function __construct(
        private readonly ContentReaderInterface $content,
    ) {
    }

    /**
     * @return array<string, array{name: string, company: string, initials: string, welcome: string, ending: string, next: string, steps: list<array{field: string, question: string, answers: list<string>}>}>
     */
    public function all(string $locale): array
    {
        $trades = [];
        foreach (self::CODES as $code) {
            $prefix = self::PAGE . '.metier_' . $code . '.';
            $trades[$code] = [
                'name' => $this->content->text($prefix . 'nom', $locale),
                'company' => $this->content->text($prefix . 'entreprise', $locale),
                'initials' => $this->content->text($prefix . 'initiales', $locale),
                'welcome' => $this->content->text($prefix . 'accueil', $locale),
                'ending' => $this->content->text($prefix . 'fin', $locale),
                'next' => $this->content->text($prefix . 'suite', $locale),
                'steps' => $this->readSteps($prefix . 'questions', $locale),
            ];
        }

        return $trades;
    }

    /**
     * @return array<string, string>
     */
    public function formChoices(string $locale): array
    {
        $choices = array_map(static fn (array $trade): string => $trade['name'], $this->all($locale));
        $choices[self::OTHER] = $this->content->text(self::PAGE . '.demande.label_metier_autre', $locale);

        return $choices;
    }

    /**
     * Écarte une question sans texte ou sans nom dans la fiche.
     *
     * @return list<array{field: string, question: string, answers: list<string>}>
     */
    private function readSteps(string $key, string $locale): array
    {
        $steps = [];
        foreach ($this->content->items($key, $locale) as $item) {
            $field = trim((string) ($item['fiche'] ?? ''));
            $question = trim((string) ($item['question'] ?? ''));
            if ($field === '' || $question === '') {
                continue;
            }
            $answers = [];
            foreach (['reponse_1', 'reponse_2', 'reponse_3'] as $answerKey) {
                $answers[] = trim((string) ($item[$answerKey] ?? ''));
            }
            $steps[] = ['field' => $field, 'question' => $question, 'answers' => array_values(array_filter($answers, static fn (string $answer): bool => $answer !== ''))];
        }

        return $steps;
    }
}
