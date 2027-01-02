<?php

declare(strict_types=1);

namespace App\Dashboard\Service;

use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Dashboard\Contract\MenuEntry;

/**
 * Construit les trois groupes de navigation du dashboard filtrés par rôle et par routes enregistrées.
 */
final class AdminMenu
{
    public function __construct(
        private readonly RouteCollector $routeCollector,
    ) {
    }

    /**
     * @param array<string, int> $badges
     * @return list<array{labelKey: string, entries: list<MenuEntry>}>
     */
    public function groupsFor(AccountRole $role, string $activeRoute = '', array $badges = []): array
    {
        $registered = $this->registeredRouteNames();
        $result = [];

        foreach ($this->definitions() as $group) {
            $entries = [];
            foreach ($group['entries'] as $entry) {
                if (!isset($registered[$entry->routeName])) {
                    continue;
                }
                if (!$role->includes($entry->role)) {
                    continue;
                }
                $badgeCount = $entry->badgeKey !== null ? max(0, (int) ($badges[$entry->badgeKey] ?? 0)) : 0;
                $entries[] = new MenuEntry(
                    labelKey: $entry->labelKey,
                    routeName: $entry->routeName,
                    role: $entry->role,
                    icon: $entry->icon,
                    badgeKey: $entry->badgeKey,
                    badgeCount: $badgeCount,
                    isActive: $this->isEntryActive($entry->routeName, $activeRoute),
                );
            }

            if ($entries !== []) {
                $result[] = [
                    'labelKey' => $group['labelKey'],
                    'entries' => $entries,
                ];
            }
        }

        return $result;
    }

    /**
     * @return array<string, true>
     */
    private function registeredRouteNames(): array
    {
        $names = [];
        foreach ($this->routeCollector->all() as $route) {
            $names[$route->name] = true;
        }

        return $names;
    }

    private function isEntryActive(string $routeName, string $activeRoute): bool
    {
        if ($activeRoute === '') {
            return false;
        }
        if ($routeName === $activeRoute) {
            return true;
        }
        $prefix = preg_replace('/_index$/', '_', $routeName);
        if (is_string($prefix) && $prefix !== $routeName && str_starts_with($activeRoute, $prefix)) {
            return true;
        }

        return false;
    }

    /**
     * @return list<array{labelKey: string, entries: list<MenuEntry>}>
     */
    private function definitions(): array
    {
        return [
            [
                'labelKey' => 'admin.nav.group.follow',
                'entries' => [
                    new MenuEntry('admin.nav.home', 'admin_home', AccountRole::Editor, 'home'),
                    new MenuEntry('admin.nav.leads', 'admin_leads_index', AccountRole::Editor, 'inbox', 'leads'),
                    new MenuEntry('admin.nav.applications', 'admin_applications_index', AccountRole::Editor, 'briefcase', 'applications'),
                    new MenuEntry('admin.nav.newsletter', 'admin_newsletter_index', AccountRole::Editor, 'mail'),
                ],
            ],
            [
                'labelKey' => 'admin.nav.group.publish',
                'entries' => [
                    new MenuEntry('admin.nav.articles', 'admin_articles_index', AccountRole::Editor, 'file-text'),
                    new MenuEntry('admin.nav.projects', 'admin_projects_index', AccountRole::Editor, 'image'),
                    new MenuEntry('admin.nav.pages', 'admin_pages_index', AccountRole::Editor, 'layers'),
                    new MenuEntry('admin.nav.jobs', 'admin_jobs_index', AccountRole::Editor, 'plus'),
                    new MenuEntry('admin.nav.content', 'admin_content_index', AccountRole::Editor, 'edit'),
                    new MenuEntry('admin.nav.team', 'admin_team_index', AccountRole::Editor, 'users'),
                    new MenuEntry('admin.nav.client_logos', 'admin_client_logos_index', AccountRole::Editor, 'check-circle'),
                    new MenuEntry('admin.nav.internal_links', 'admin_internal_links_index', AccountRole::Editor, 'link'),
                ],
            ],
            [
                'labelKey' => 'admin.nav.group.settings',
                'entries' => [
                    new MenuEntry('admin.nav.catalog', 'admin_catalog_index', AccountRole::Admin, 'tag'),
                    new MenuEntry('admin.nav.locales', 'admin_locales_index', AccountRole::Admin, 'globe'),
                    new MenuEntry('admin.nav.accounts', 'admin_accounts_index', AccountRole::Admin, 'user'),
                    new MenuEntry('admin.nav.contact', 'admin_settings_contact', AccountRole::Admin, 'map-pin'),
                    new MenuEntry('admin.nav.chatbot', 'admin_chatbot_index', AccountRole::Admin, 'chat'),
                    new MenuEntry('admin.nav.security', 'admin_security', AccountRole::Editor, 'shield'),
                ],
            ],
        ];
    }
}
