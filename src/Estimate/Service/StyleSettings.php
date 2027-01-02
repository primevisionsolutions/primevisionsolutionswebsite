<?php

declare(strict_types=1);

namespace App\Estimate\Service;

use App\Content\Contract\ContentReaderInterface;
use App\Estimate\Dto\StyleChoice;

/**
 * Listes fermées et textes du configurateur de style. Les codes servent aussi d'attributs dans style-preview.css.
 */
final class StyleSettings
{
    public const string PAGE = 'configurateur';

    /** @var array<string, string> Activité => couleur proposée tant que le visiteur n'en a pas choisi. */
    public const array ACTIVITIES = ['conseil' => 'bleu-roi', 'artisan' => 'terre-cuite', 'boutique' => 'sauge', 'sante' => 'ocean'];

    /** @var list<string> */
    public const array MOODS = ['clair', 'nuit', 'papier', 'degrade'];

    /** @var list<string> */
    public const array COLORS = ['bleu-roi', 'emeraude', 'indigo', 'terre-cuite', 'cuivre', 'sauge', 'bordeaux', 'ocean'];

    /** @var list<string> */
    public const array CHARACTERS = ['moderne', 'elegant', 'precis', 'doux'];

    /** @var list<string> */
    public const array LAYOUTS = ['texte-photo', 'grande-image', 'magazine'];

    /** @var list<string> */
    public const array CONTENTS = ['chiffres', 'galerie', 'avis', 'rendez-vous', 'tarifs', 'questions', 'assistant', 'langues'];

    /** @var array<string, string> Type de projet => service de l'agence. */
    public const array PROJECT_TYPES = ['vitrine' => 'web', 'boutique' => 'shop', 'refonte' => 'web', 'application' => 'app'];

    /** @var list<array{mood: string, color: string, character: string, layout: string, contents: list<string>}> Styles de « Choisissez pour moi ». */
    public const array PRESETS = [
        ['mood' => 'nuit', 'color' => 'ocean', 'character' => 'precis', 'layout' => 'magazine', 'contents' => ['chiffres', 'galerie', 'avis', 'assistant']],
        ['mood' => 'papier', 'color' => 'terre-cuite', 'character' => 'elegant', 'layout' => 'magazine', 'contents' => ['galerie', 'avis', 'questions']],
        ['mood' => 'clair', 'color' => 'sauge', 'character' => 'doux', 'layout' => 'texte-photo', 'contents' => ['galerie', 'avis', 'rendez-vous']],
        ['mood' => 'degrade', 'color' => 'indigo', 'character' => 'moderne', 'layout' => 'grande-image', 'contents' => ['chiffres', 'avis', 'rendez-vous', 'assistant']],
        ['mood' => 'papier', 'color' => 'bordeaux', 'character' => 'elegant', 'layout' => 'texte-photo', 'contents' => ['galerie', 'avis', 'tarifs', 'questions']],
        ['mood' => 'nuit', 'color' => 'cuivre', 'character' => 'elegant', 'layout' => 'magazine', 'contents' => ['galerie', 'avis', 'tarifs']],
        ['mood' => 'clair', 'color' => 'emeraude', 'character' => 'moderne', 'layout' => 'grande-image', 'contents' => ['chiffres', 'galerie', 'rendez-vous', 'tarifs', 'questions']],
        ['mood' => 'degrade', 'color' => 'bleu-roi', 'character' => 'doux', 'layout' => 'magazine', 'contents' => ['chiffres', 'rendez-vous', 'langues']],
    ];

    public const int BRAND_NAME_MAX = 24;

    public function __construct(private readonly ContentReaderInterface $content)
    {
    }

    /** @return array<string, array<string, string>> Textes de chaque activité d'exemple. */
    public function activities(string $locale): array
    {
        $activities = [];
        foreach (array_keys(self::ACTIVITIES) as $code) {
            $fields = $this->content->section(self::PAGE, 'activite_' . $code, $locale);
            $activities[$code] = array_map(strval(...), array_filter($fields, is_scalar(...)));
        }

        return $activities;
    }

    /** @return array<string, array{name: string, detail: string}> */
    public function moods(string $locale): array
    {
        return $this->describe('ambiances', self::MOODS, $locale);
    }

    /** @return array<string, array{name: string, detail: string}> */
    public function colors(string $locale): array
    {
        return $this->describe('couleurs', self::COLORS, $locale);
    }

    /** @return array<string, array{name: string, detail: string}> */
    public function characters(string $locale): array
    {
        return $this->describe('caracteres', self::CHARACTERS, $locale);
    }

    /** @return array<string, array{name: string, detail: string}> */
    public function layouts(string $locale): array
    {
        return $this->describe('mises_en_page', self::LAYOUTS, $locale);
    }

    /** @return array<string, array{name: string, detail: string}> */
    public function contents(string $locale): array
    {
        return $this->describe('contenus', self::CONTENTS, $locale);
    }

    /** @return array<string, array{name: string, detail: string}> */
    public function projectTypes(string $locale): array
    {
        return $this->describe('types_projet', array_keys(self::PROJECT_TYPES), $locale);
    }

    public static function defaultChoice(): StyleChoice
    {
        $activity = array_key_first(self::ACTIVITIES);

        return new StyleChoice($activity, self::MOODS[0], self::ACTIVITIES[$activity], self::CHARACTERS[0], self::LAYOUTS[0]);
    }

    /**
     * @param list<string> $codes
     * @return array<string, array{name: string, detail: string}>
     */
    private function describe(string $section, array $codes, string $locale): array
    {
        $fields = $this->content->section(self::PAGE, $section, $locale);
        $rows = [];
        foreach ($codes as $code) {
            $key = str_replace('-', '_', $code);
            $rows[$code] = ['name' => (string) ($fields[$key . '_nom'] ?? ''), 'detail' => (string) ($fields[$key . '_detail'] ?? '')];
        }

        return $rows;
    }
}
