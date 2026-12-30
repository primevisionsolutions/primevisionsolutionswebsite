<?php

declare(strict_types=1);

namespace App\Dashboard\View;

use App\Account\Contract\CurrentAccountInterface;
use App\Career\Contract\ApplicationStatsInterface;
use App\Core\Routing\RouteCollector;
use App\Core\View\ViewHelperInterface;
use App\Dashboard\Service\AdminMenu;
use App\Lead\Contract\LeadStatsInterface;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Expose les fonctions de vue du tableau de bord sans exécuter de requête SQL à sa construction.
 */
final class AdminViewHelper implements ViewHelperInterface
{
    /** @var array<int, string> */
    private const array MONTHS_SHORT = [1 => 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

    /** @var array<int, string> */
    private const array MONTHS_LONG = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    /** @var array<int, string> */
    private const array WEEKDAYS = [1 => 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];

    /** @var array<string, string> */
    private readonly array $messages;

    public function __construct(
        private readonly AdminMenu $adminMenu,
        private readonly CurrentAccountInterface $currentAccount,
        private readonly LeadStatsInterface $leadStats,
        private readonly ApplicationStatsInterface $applicationStats,
        private readonly RouteCollector $routeCollector,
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
            'nl2br' => static fn (string $text): string => nl2br(htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false),
            'admin_menu' => function (string $activeRoute = '', array $badges = []): array {
                $account = $this->currentAccount->account();
                if ($account === null) {
                    return [];
                }
                if ($badges === []) {
                    $badges = [
                        'leads' => $this->leadStats->countNew(),
                        'applications' => $this->applicationStats->countNew(),
                    ];
                }

                return $this->adminMenu->groupsFor($account->role, $activeRoute, $badges);
            },
            'admin_account' => fn (): ?object => $this->currentAccount->account(),
            'admin_route_exists' => fn (string $name): bool => $this->routeExists($name),
            'admin_date' => fn (?string $utcDate): string => $this->formatDateNumeric($utcDate),
            'admin_date_short' => fn (?string $utcDate): string => $this->formatDateShort($utcDate),
            'admin_date_long' => fn (?string $utcDate): string => $this->formatDateLong($utcDate),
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

    private function routeExists(string $name): bool
    {
        foreach ($this->routeCollector->all() as $route) {
            if ($route->name === $name) {
                return true;
            }
        }

        return false;
    }

    private function formatDateNumeric(?string $utcDate): string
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

    private function formatDateShort(?string $utcDate): string
    {
        if ($utcDate === null || trim($utcDate) === '') {
            return '';
        }

        try {
            $paris = new DateTimeZone('Europe/Paris');
            $date = (new DateTimeImmutable($utcDate, new DateTimeZone('UTC')))->setTimezone($paris);
            $today = new DateTimeImmutable('now', $paris);
            if ($date->format('Y-m-d') === $today->format('Y-m-d')) {
                return $this->translate('admin.accounts.today', []);
            }
            if ($date->format('Y-m-d') === $today->modify('-1 day')->format('Y-m-d')) {
                return $this->translate('admin.date.yesterday', []);
            }
            $label = (int) $date->format('j') . ' ' . self::MONTHS_SHORT[(int) $date->format('n')];
            if ($date->format('Y') !== $today->format('Y')) {
                $label .= ' ' . $date->format('Y');
            }

            return htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        } catch (Throwable) {
            return htmlspecialchars($utcDate, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
    }

    private function formatDateLong(?string $utcDate): string
    {
        if ($utcDate === null || trim($utcDate) === '') {
            return '';
        }

        try {
            $paris = new DateTimeZone('Europe/Paris');
            $date = (new DateTimeImmutable($utcDate, new DateTimeZone('UTC')))->setTimezone($paris);
            $today = new DateTimeImmutable('now', $paris);
            $label = self::WEEKDAYS[(int) $date->format('N')]
                . ' ' . (int) $date->format('j')
                . ' ' . self::MONTHS_LONG[(int) $date->format('n')];
            if ($date->format('Y') !== $today->format('Y')) {
                $label .= ' ' . $date->format('Y');
            }
            $label .= ' à ' . $date->format('H') . ' h ' . $date->format('i');

            return htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        } catch (Throwable) {
            return htmlspecialchars($utcDate, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
    }
}
