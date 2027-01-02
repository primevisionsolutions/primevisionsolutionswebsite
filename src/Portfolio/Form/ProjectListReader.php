<?php

declare(strict_types=1);

namespace App\Portfolio\Form;

use App\Core\Http\Request;

/**
 * Lit les listes répétées, galerie, identifiants liés et mots-clés depuis le POST d'une réalisation.
 */
final class ProjectListReader
{
    /**
     * @return list<string>
     */
    public function readStringList(Request $request, string $key): array
    {
        $raw = $request->post($key, []);
        if (!is_array($raw)) {
            return [];
        }
        $items = [];
        foreach ($raw as $value) {
            if (!is_string($value)) {
                continue;
            }
            $trimmed = trim($value);
            if ($trimmed !== '') {
                $items[] = $trimmed;
            }
        }

        return $items;
    }

    /**
     * @return list<array{title: string, text: string}>
     */
    public function readSolutionList(Request $request): array
    {
        $titles = $request->post('solution_titles', []);
        $texts = $request->post('solution_texts', []);
        if (!is_array($titles) || !is_array($texts)) {
            return [];
        }
        $count = max(count($titles), count($texts));
        $items = [];
        for ($i = 0; $i < $count; $i++) {
            $title = is_string($titles[$i] ?? null) ? trim($titles[$i]) : '';
            $text = is_string($texts[$i] ?? null) ? trim($texts[$i]) : '';
            if ($title !== '' || $text !== '') {
                $items[] = ['title' => $title, 'text' => $text];
            }
        }

        return $items;
    }

    /**
     * @return list<string>
     */
    public function readCommaList(string $raw): array
    {
        $items = [];
        foreach (explode(',', $raw) as $part) {
            $trimmed = trim($part);
            if ($trimmed !== '') {
                $items[] = $trimmed;
            }
        }

        return array_values(array_unique($items));
    }

    /**
     * @return list<int>
     */
    public function readIds(Request $request, string $key, ?int $selfId = null, ?int $limit = 3): array
    {
        $raw = $request->post($key, []);
        if (!is_array($raw)) {
            return [];
        }
        $ids = [];
        foreach ($raw as $value) {
            if ((is_int($value) || (is_string($value) && ctype_digit($value))) && (int) $value > 0) {
                $id = (int) $value;
                if ($selfId === null || $id !== $selfId) {
                    $ids[] = $id;
                }
            }
        }
        $unique = array_values(array_unique($ids));

        return $limit !== null ? array_slice($unique, 0, $limit) : $unique;
    }

    /**
     * @return array<int, string>
     */
    public function readGalleryAlts(Request $request): array
    {
        $raw = $request->post('gallery_alts', []);
        if (!is_array($raw)) {
            return [];
        }
        $alts = [];
        foreach ($raw as $key => $value) {
            $keyStr = (string) $key;
            if (!ctype_digit($keyStr) || (int) $keyStr <= 0 || !is_string($value)) {
                continue;
            }
            $alts[(int) $keyStr] = trim($value);
        }

        return $alts;
    }
}
