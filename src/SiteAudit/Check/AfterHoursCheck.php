<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Détecte un outil de messagerie ou d'assistant virtuel reconnu dans la page.
 */
final class AfterHoursCheck implements AuditCheckInterface
{
    /** @var list<string> */
    private const array SIGNATURES = [
        'crisp', 'intercom', 'tawk', 'tidio', 'hubspot', 'drift', 'zendesk',
        'freshchat', 'livechat', 'chatbox', 'chatbot', 'olark', 'gorgias',
        'botpress', 'chatling', 'landbot', 'whatsapp', 'messenger', 'pvs-chat',
    ];

    public function code(): string
    {
        return 'after_hours';
    }

    public function pillar(): AuditPillar
    {
        return AuditPillar::Contact;
    }

    public function maxPoints(): int
    {
        return 3;
    }

    public function evaluate(PageSnapshot $page): CheckResult
    {
        $doc = $page->document;
        if ($doc === null) {
            return new CheckResult(0, 'aucun');
        }

        $haystack = implode(' ', array_merge($doc->scriptSrcs, $doc->iframeSrcs, $doc->classTokens));
        foreach (self::SIGNATURES as $signature) {
            if (str_contains($haystack, $signature)) {
                return new CheckResult(3, 'assistant_en_place');
            }
        }

        return new CheckResult(0, 'aucun');
    }
}
