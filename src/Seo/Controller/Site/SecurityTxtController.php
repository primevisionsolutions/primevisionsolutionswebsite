<?php

declare(strict_types=1);

namespace App\Seo\Controller\Site;

use App\Core\Config\Config;
use App\Core\Http\Response;
use App\Seo\Service\CanonicalUrl;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;

/**
 * Rend /.well-known/security.txt (RFC 9116) : contact pour signaler une faille et date d'expiration.
 */
final class SecurityTxtController
{
    public function __construct(
        private readonly Config $config,
        private readonly SettingsInterface $settings,
        private readonly CanonicalUrl $canonicalUrl,
    ) {
    }

    public function show(): Response
    {
        return Response::text(implode("\n", [
            'Contact: mailto:' . (string) $this->settings->get(SettingKey::ContactEmail),
            'Expires: ' . $this->config->string('security_txt_expires', required: true),
            'Preferred-Languages: fr, en, it',
            'Canonical: ' . $this->canonicalUrl->absolute('/.well-known/security.txt'),
            'Policy: ' . $this->canonicalUrl->absolute('/mentions-legales'),
            '',
        ]));
    }
}
