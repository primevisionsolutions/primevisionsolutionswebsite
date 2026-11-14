<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Lecture d'une charge utile envoyée soit en JSON brut, soit par formulaire classique (champ « payload »
 * contenant du JSON, éventuellement accompagné d'un champ « csrf »). Utilisé par les téléchargements de PDF,
 * qui doivent fonctionner aussi sans JavaScript.
 */
final class PayloadReader
{
    /**
     * @return array{0: array<mixed>|null, 1: string} [données décodées, jeton CSRF transmis hors JSON]
     */
    public static function read(Request $request, int $maxBytes, int $depth): array
    {
        $formCsrf = $request->post('csrf');
        $payload = $request->post['payload'] ?? null;
        if (is_string($payload) && strlen($payload) <= $maxBytes) {
            return [self::decode($payload, $depth), $formCsrf];
        }

        $raw = $request->rawBody();
        if ($raw === '' || strlen($raw) > $maxBytes) {
            return [null, $formCsrf];
        }
        $input = self::decode($raw, $depth);
        if ($input === null) {
            parse_str($raw, $form);
            if (is_string($form['payload'] ?? null)) {
                $input = self::decode($form['payload'], $depth);
                if ($formCsrf === '' && is_scalar($form['csrf'] ?? null)) {
                    $formCsrf = (string) $form['csrf'];
                }
            }
        }

        return [$input, $formCsrf];
    }

    /** @return array<mixed>|null */
    private static function decode(string $json, int $depth): ?array
    {
        $data = json_decode($json, true, max(1, $depth));

        return is_array($data) ? $data : null;
    }
}
