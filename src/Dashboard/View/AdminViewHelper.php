<?php

declare(strict_types=1);

namespace App\Dashboard\View;

use App\Account\Contract\CurrentAccountInterface;
use App\Core\View\ViewHelperInterface;
use App\Dashboard\Service\AdminMenu;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Expose les fonctions de vue du tableau de bord (traductions, menu, compte courant et dates Paris).
 */
final class AdminViewHelper implements ViewHelperInterface
{
    /** @var array<string, string> */
    private readonly array $messages;

    public function __construct(
        private readonly AdminMenu $adminMenu,
        private readonly CurrentAccountInterface $currentAccount,
        string $translationsPath,
    ) {
        /** @var array<string, string> $loaded */
        $loaded = is_file($translationsPath) ? (array) require $translationsPath : [];
        $this->messages = $loaded;
    }

    /**
     * @return array<string, Closure>
     */
    public function functions(): array
    {
        return [
            't' => fn (string $key, array $params = []): string => $this->translate($key, $params),
            'admin_menu' => function (string $activeRoute = '', array $badges = []): array {
                $account = $this->currentAccount->account();
                if ($account === null) {
                    return [];
                }

                return $this->adminMenu->groupsFor($account->role, $activeRoute, $badges);
            },
            'admin_account' => fn (): ?object => $this->currentAccount->account(),
            'admin_date' => fn (?string $utcDate): string => $this->formatDate($utcDate),
        ];
    }

    /**
     * @param array<string, scalar> $params
     */
    private function translate(string $key, array $params): string
    {
        $text = $this->messages[$key] ?? $key;
        foreach ($params as $name => $value) {
            $text = str_replace('{' . $name . '}', (string) $value, $text);
        }

        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Convertit une date UTC stockée en base vers Europe/Paris sans afficher l'heure.
     */
    private function formatDate(?string $utcDate): string
    {
        if ($utcDate === null || trim($utcDate) === '') {
            return $this->translate('admin.accounts.never_logged', []);
        }

        try {
            $paris = new DateTimeZone('Europe/Paris');
            $date = (new DateTimeImmutable($utcDate, new DateTimeZone('UTC')))->setTimezone($paris);
            $today = new DateTimeImmutable('now', $paris);
            if ($date->format('Y-m-d') === $today->format('Y-m-d')) {
                return $this->translate('admin.accounts.today', []);
            }

            return htmlspecialchars($date->format('d/m/Y'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        } catch (Throwable) {
            return htmlspecialchars($utcDate, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
    }
}
