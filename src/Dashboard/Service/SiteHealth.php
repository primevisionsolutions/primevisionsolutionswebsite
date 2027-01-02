<?php

declare(strict_types=1);

namespace App\Dashboard\Service;

use App\Account\Contract\CurrentAccountInterface;
use App\ClientLogo\Contract\ClientLogoStatsInterface;
use App\Dashboard\Dto\HealthCheck;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use App\Team\Contract\TeamMemberProviderInterface;

/**
 * Exécute les quatre contrôles réels d'état du site affichés sur l'accueil du dashboard.
 */
final class SiteHealth
{
    public function __construct(
        private readonly SettingsInterface $settings,
        private readonly CurrentAccountInterface $currentAccount,
        private readonly TeamMemberProviderInterface $teamMembers,
        private readonly ClientLogoStatsInterface $clientLogos,
        private readonly bool $turnstileConfigured,
    ) {
    }

    /**
     * @return list<HealthCheck>
     */
    public function checks(): array
    {
        $phone = trim((string) $this->settings->get(SettingKey::ContactPhone));
        $street = trim((string) $this->settings->get(SettingKey::ContactStreet));
        $city = trim((string) $this->settings->get(SettingKey::ContactCity));
        $contactOk = $phone !== '' && $street !== '' && $city !== '';

        $account = $this->currentAccount->account();
        $totpOk = $account !== null && $account->hasTotp();

        return [
            new HealthCheck(
                ok: $this->turnstileConfigured,
                titleKey: $this->turnstileConfigured ? 'admin.home.health.turnstile_ok' : 'admin.home.health.turnstile_ko',
                descriptionKey: $this->turnstileConfigured ? 'admin.home.health.turnstile_ok_desc' : 'admin.home.health.turnstile_ko_desc',
            ),
            new HealthCheck(
                ok: $contactOk,
                titleKey: $contactOk ? 'admin.home.health.contact_ok' : 'admin.home.health.contact_ko',
                descriptionKey: $contactOk ? 'admin.home.health.contact_ok_desc' : 'admin.home.health.contact_ko_desc',
            ),
            new HealthCheck(
                ok: $totpOk,
                titleKey: $totpOk ? 'admin.home.health.totp_ok' : 'admin.home.health.totp_ko',
                descriptionKey: $totpOk ? 'admin.home.health.totp_ok_desc' : 'admin.home.health.totp_ko_desc',
            ),
            $this->buildTeamAndLogosCheck(),
        ];
    }

    private function buildTeamAndLogosCheck(): HealthCheck
    {
        $hasTeam = $this->teamMembers->countVisible() > 0;
        $hasLogos = $this->clientLogos->countVisible() > 0;

        if ($hasTeam && $hasLogos) {
            return new HealthCheck(true, 'admin.home.health.team_ok', 'admin.home.health.team_ok_desc');
        }
        if (!$hasTeam && !$hasLogos) {
            return new HealthCheck(false, 'admin.home.health.team_ko', 'admin.home.health.team_ko_desc');
        }
        $titleKey = !$hasTeam ? 'admin.home.health.team_missing_team' : 'admin.home.health.team_missing_logos';

        return new HealthCheck(false, $titleKey, 'admin.home.health.team_missing_one_desc');
    }
}
