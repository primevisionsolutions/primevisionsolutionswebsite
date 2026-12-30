<?php

declare(strict_types=1);

namespace App\Shared\Text;

/**
 * Charge une seule fois les libellés français du tableau de bord depuis translations/admin.fr.php.
 */
final class AdminTranslations
{
    /** @var array<string, string> */
    private readonly array $messages;

    public function __construct(string $translationsPath)
    {
        /** @var array<string, string> $loaded */
        $loaded = is_file($translationsPath) ? (array) require $translationsPath : [];
        $this->messages = $loaded;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->messages);
    }

    /**
     * @param array<string, scalar> $params
     */
    public function get(string $key, array $params = [], ?string $fallback = null): string
    {
        $text = $this->messages[$key] ?? ($fallback ?? $key);
        foreach ($params as $name => $value) {
            $text = str_replace('{' . $name . '}', (string) $value, $text);
        }

        return $text;
    }

    /**
     * @param array<string, scalar> $params
     */
    public function escaped(string $key, array $params = []): string
    {
        return htmlspecialchars($this->get($key, $params), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Retourne les codes de services dont le libellé français contient le terme recherché.
     *
     * @return list<string>
     */
    public function matchServiceCodes(string $search): array
    {
        if ($search === '') {
            return [];
        }

        $needle = mb_strtolower($search, 'UTF-8');
        $matched = [];
        foreach ($this->messages as $key => $label) {
            if (str_starts_with($key, 'admin.leads.service.') && str_contains(mb_strtolower($label, 'UTF-8'), $needle)) {
                $matched[] = substr($key, strlen('admin.leads.service.'));
            }
        }

        return $matched;
    }
}
