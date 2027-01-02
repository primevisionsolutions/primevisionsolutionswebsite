<?php

declare(strict_types=1);

namespace App\Tests\Functional\Dashboard;

use App\Account\Contract\CurrentAccountInterface;
use App\Account\Entity\Account;
use App\Core\Security\AccountRole;
use App\Blog\Contract\ArticleStatsInterface;
use App\Career\Contract\ApplicationStatsInterface;
use App\Career\Contract\JobOfferStatsInterface;
use App\Career\Entity\JobApplication;
use App\Career\Enum\ApplicationStatus;
use App\ClientLogo\Contract\ClientLogoStatsInterface;
use App\Core\Routing\RouteCollector;
use App\Dashboard\Service\ActivityOverview;
use App\Dashboard\Service\AdminMenu;
use App\Dashboard\Service\SiteHealth;
use App\Dashboard\View\AdminViewHelper;
use App\Lead\Contract\LeadStatsInterface;
use App\Lead\Entity\Lead;
use App\Lead\Contract\LeadSource;
use App\Lead\Enum\LeadStatus;
use App\Newsletter\Contract\SubscriberStatsInterface;
use App\Portfolio\Contract\ProjectStatsInterface;
use App\Settings\Contract\SettingsInterface;
use App\Shared\Text\AdminTranslations;
use App\Team\Contract\TeamMemberProviderInterface;
use App\Tests\Functional\FunctionalTestCase;

/**
 * Vérifie le résumé de l'accueil du tableau de bord, son menu et ses voyants de santé.
 */
final class OverviewTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        $this->bootKernel(['TURNSTILE_SITE_KEY' => 'cle-publique', 'TURNSTILE_SECRET' => '']);
    }

    private function lead(int $id, LeadStatus $status, ?string $service, ?string $company, string $date): Lead
    {
        return new Lead($id, "DEV-$id", LeadSource::Contact, $service, 'Camille', 'c@example.invalid', null, $company, 'm', [], $status, null, true, $date, 'fr', $date, $date);
    }

    private function application(int $id, ApplicationStatus $status, string $date): JobApplication
    {
        return new JobApplication($id, "CAN-$id", null, 'Poste', null, null, 'Claude', 'Essai', 'e@example.invalid', '06', null, 'a', 'a.pdf', 'application/pdf', 1, $status, null, true, true, $date, $date, $date);
    }

    private function overview(int $leads, int $applications): ActivityOverview
    {
        $leadStats = $this->createStub(LeadStatsInterface::class);
        $leadStats->method('countNew')->willReturn($leads);
        $leadStats->method('countByStatus')->willReturn(['new' => $leads, 'spam' => 3]);
        $leadStats->method('weeklyCounts')->willReturn([0, 1, 0, 0, 0, 0, 2, 5]);
        $leadStats->method('recentToProcess')->willReturn([
            $this->lead(1, LeadStatus::InProgress, 'web', 'Essai SARL', '2027-01-01 10:00:00'),
            $this->lead(2, LeadStatus::New, null, '', '2026-01-01 10:00:00'),
        ]);
        $applicationStats = $this->createStub(ApplicationStatsInterface::class);
        $applicationStats->method('countNew')->willReturn($applications);
        $applicationStats->method('recentToProcess')->willReturn([
            $this->application(3, ApplicationStatus::New, '2027-01-01 12:00:00'),
        ]);

        return new ActivityOverview(
            $leadStats,
            $applicationStats,
            $this->createStub(SubscriberStatsInterface::class),
            $this->createStub(ArticleStatsInterface::class),
            $this->createStub(ProjectStatsInterface::class),
            $this->createStub(JobOfferStatsInterface::class),
            $this->container->get(AdminTranslations::class),
        );
    }

    public function testOpeningSentenceAndPendingItems(): void
    {
        $sentences = [];
        foreach ([[0, 0], [1, 0], [0, 1], [2, 2]] as [$leads, $applications]) {
            $snapshot = $this->overview($leads, $applications)->snapshot();
            $sentences[] = $snapshot->openingSentence;
        }
        self::assertCount(4, array_unique($sentences));
        self::assertSame([3, 2, 1], array_map(static fn ($item): int => $item->id, $snapshot->pendingItems));
        self::assertSame(8, $snapshot->weeklyTotal);
    }

    public function testMenuAndHelper(): void
    {
        self::assertSame([], (new AdminMenu(new RouteCollector()))->groupsFor(AccountRole::Admin));

        $menu = $this->container->get(AdminMenu::class);
        self::assertNotSame(
            count($menu->groupsFor(AccountRole::Admin, '')),
            0,
        );
        $menu->groupsFor(AccountRole::Editor, 'admin_leads_show');
        $menu->groupsFor(AccountRole::Editor, 'admin_autre');

        $functions = $this->container->get(AdminViewHelper::class)->functions();
        self::assertSame([], $functions['admin_menu']());
        self::assertFalse($functions['admin_route_exists']('route_absente'));
    }

    public function testHealthChecks(): void
    {
        self::assertStringContainsString('turnstile_ko', $this->container->get(SiteHealth::class)->checks()[0]->titleKey);

        $account = new Account(1, 'a@example.invalid', 'A', 'x', AccountRole::Admin, null, null, true, null, '', '');
        $current = $this->createStub(CurrentAccountInterface::class);
        $current->method('account')->willReturn($account);

        $titles = [];
        foreach ([[1, 1], [0, 0], [0, 1], [1, 0]] as [$team, $logos]) {
            $teamStub = $this->createStub(TeamMemberProviderInterface::class);
            $teamStub->method('countVisible')->willReturn($team);
            $logoStub = $this->createStub(ClientLogoStatsInterface::class);
            $logoStub->method('countVisible')->willReturn($logos);
            $checks = (new SiteHealth($this->container->get(SettingsInterface::class), $current, $teamStub, $logoStub, true))->checks();
            $titles[] = $checks[3]->titleKey;
        }
        self::assertCount(4, array_unique($titles));
    }
}
