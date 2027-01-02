<?php

declare(strict_types=1);

namespace App\Lead\Enum;

/**
 * Statuts possibles d'une demande de devis suivie dans le dashboard.
 */
enum LeadStatus: string
{
    case New = 'new';
    case InProgress = 'in_progress';
    case QuoteSent = 'quote_sent';
    case Won = 'won';
    case Lost = 'lost';
    case Closed = 'closed';
    case Spam = 'spam';

    public function labelKey(): string
    {
        return match ($this) {
            self::New => 'admin.leads.status.new',
            self::InProgress => 'admin.leads.status.in_progress',
            self::QuoteSent => 'admin.leads.status.quote_sent',
            self::Won => 'admin.leads.status.won',
            self::Lost => 'admin.leads.status.lost',
            self::Closed => 'admin.leads.status.closed',
            self::Spam => 'admin.leads.status.spam',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::New => 'warning',
            self::InProgress, self::QuoteSent => 'info',
            self::Won => 'active',
            default => 'default',
        };
    }
}
