<?php

declare(strict_types=1);

namespace App\Dashboard\Service;

use App\Account\Contract\CurrentAccountInterface;
use App\Dashboard\Dto\HealthCheck;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;

/**
 * Exécute les quatre contrôles réels d'état du site affichés sur l'accueil du dashboard.
 */
final class SiteHealth
{
    public function __construct(
        private readonly SettingsInterface $settings,
        private readonly CurrentAccountInterface $currentAccount,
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
            new HealthCheck(
                ok: false,
                titleKey: 'admin.home.health.team_ko',
                descriptionKey: 'admin.home.health.team_ko_desc',
            ),
        ];
    }
}
