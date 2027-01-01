<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Vérifie la présence d'appels à l'action de contact et d'un formulaire sur la page.
 */
final class ContactCtaCheck implements AuditCheckInterface
{
    private const string CTA_PATTERN = '/(?:^|[^\p{L}\p{N}])(contact(?:er|ez)?|devis|rendez-vous|rdv|r[ée]serv(?:er|ez|ation)|appel(?:er|ez)|[ée]cri(?:re|vez)|command(?:er|ez)|acheter|achetez|panier|d[ée]mo|quote|book)(?:$|[^\p{L}\p{N}])/iu';

    /** @var list<string> */
    private const array SOCIAL_HOSTS = [
        'facebook.com', 'fb.com', 'instagram.com', 'linkedin.com', 'twitter.com',
        'x.com', 'youtube.com', 'tiktok.com', 'pinterest.', 'snapchat.com', 'threads.net',
    ];

    public function code(): string
    {
        return 'contact_cta';
    }

    public function pillar(): AuditPillar
    {
        return AuditPillar::Contact;
    }

    public function maxPoints(): int
    {
        return 5;
    }

    public function evaluate(PageSnapshot $page): CheckResult
    {
        $doc = $page->document;
        if ($doc === null) {
            return new CheckResult(0, 'absente');
        }

        $ctaCount = 0;
        foreach ($doc->links as $link) {
            if ($this->isSocialLink($link['href'])) {
                continue;
            }
            if (preg_match(self::CTA_PATTERN, $link['href'] . ' ' . $link['text']) === 1) {
                $ctaCount++;
            }
        }
        foreach ($doc->actionButtons as $buttonText) {
            if (preg_match(self::CTA_PATTERN, $buttonText) === 1) {
                $ctaCount++;
            }
        }

        $hasForm = $doc->formCount > 0;
        if ($ctaCount >= 2 && $hasForm) {
            return new CheckResult(5, 'visible');
        }
        if ($ctaCount > 0 || $hasForm) {
            return new CheckResult(3, 'plus_visible');
        }

        return new CheckResult(0, 'absente');
    }

    private function isSocialLink(string $href): bool
    {
        $host = strtolower((string) parse_url($href, PHP_URL_HOST));
        if ($host === '') {
            return false;
        }
        foreach (self::SOCIAL_HOSTS as $social) {
            if (str_ends_with($social, '.') ? str_contains($host, $social) : ($host === $social || str_ends_with($host, '.' . $social))) {
                return true;
            }
        }

        return false;
    }
}
