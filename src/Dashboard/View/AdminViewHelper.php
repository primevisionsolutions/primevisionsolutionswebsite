<?php

declare(strict_types=1);

namespace App\Dashboard\View;

use App\Account\Contract\CurrentAccountInterface;
use App\Career\Contract\ApplicationStatsInterface;
use App\Core\Routing\RouteCollector;
use App\Core\View\ViewHelperInterface;
use App\Dashboard\Service\AdminMenu;
use App\Lead\Contract\LeadStatsInterface;
use App\Shared\Text\AdminTranslations;
use App\Shared\Text\ParisDate;
use Closure;

/**
 * Expose les fonctions de vue du tableau de bord sans exécuter de requête SQL à sa construction.
 */
final class AdminViewHelper implements ViewHelperInterface
{
    public function __construct(
        private readonly AdminMenu $adminMenu,
        private readonly CurrentAccountInterface $currentAccount,
        private readonly LeadStatsInterface $leadStats,
        private readonly ApplicationStatsInterface $applicationStats,
        private readonly RouteCollector $routeCollector,
        private readonly AdminTranslations $translations,
        private readonly ParisDate $parisDate,
    ) {
    }

    /**
     * @return array<string, Closure>
     */
    public function functions(): array
    {
        return [
            't' => fn (string $key, array $params = []): string => $this->translations->escaped($key, $params),
            't_has' => fn (string $key): bool => $this->translations->has($key),
            'nl2br' => static fn (string $text): string => nl2br(htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false),
            'admin_menu' => fn (string $activeRoute = '', array $badges = []): array => $this->buildMenu($activeRoute, $badges),
            'admin_account' => fn (): ?object => $this->currentAccount->account(),
            'admin_route_exists' => fn (string $name): bool => $this->routeExists($name),
            'admin_date' => fn (?string $utcDate): string => htmlspecialchars(
                $this->parisDate->toNumeric($utcDate, $this->translations->get('admin.accounts.today'), $this->translations->get('admin.accounts.never_logged')),
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8',
            ),
            'admin_date_short' => fn (?string $utcDate): string => htmlspecialchars(
                $this->parisDate->toShort($utcDate, $this->translations->get('admin.accounts.today'), $this->translations->get('admin.date.yesterday')),
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8',
            ),
            'admin_date_long' => fn (?string $utcDate): string => htmlspecialchars(
                $this->parisDate->toLong($utcDate),
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8',
            ),
        ];
    }

    /**
     * @param array<string, int> $badges
     * @return list<array{labelKey: string, entries: list<\App\Dashboard\Contract\MenuEntry>}>
     */
    private function buildMenu(string $activeRoute, array $badges): array
    {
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
}
