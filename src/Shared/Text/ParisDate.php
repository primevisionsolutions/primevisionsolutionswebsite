<?php

declare(strict_types=1);

namespace App\Shared\Text;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Convertit des dates UTC stockées en base vers l'heure de Paris selon les formats du dashboard.
 */
final class ParisDate
{
    /** @var array<int, string> */
    private const array MONTHS_SHORT = [1 => 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

    /** @var array<int, string> */
    private const array MONTHS_LONG = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    /** @var array<int, string> */
    private const array WEEKDAYS = [1 => 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];

    public function toDateTime(?string $utcDate): string
    {
        $date = $this->parseUtc($utcDate);

        return $date !== null ? $date->format('Y-m-d H:i:s') : (string) ($utcDate ?? '');
    }

    public function toNumeric(?string $utcDate, string $todayLabel, string $emptyLabel): string
    {
        if ($utcDate === null || trim($utcDate) === '') {
            return $emptyLabel;
        }

        $date = $this->parseUtc($utcDate);
        if ($date === null) {
            return $utcDate;
        }

        $today = $this->todayParis();

        return $date->format('Y-m-d') === $today->format('Y-m-d') ? $todayLabel : $date->format('d/m/Y');
    }

    public function toShort(?string $utcDate, string $todayLabel, string $yesterdayLabel): string
    {
        $date = $this->parseUtc($utcDate);
        if ($date === null) {
            return (string) ($utcDate ?? '');
        }

        $today = $this->todayParis();
        if ($date->format('Y-m-d') === $today->format('Y-m-d')) {
            return $todayLabel;
        }
        if ($date->format('Y-m-d') === $today->modify('-1 day')->format('Y-m-d')) {
            return $yesterdayLabel;
        }

        $label = (int) $date->format('j') . ' ' . self::MONTHS_SHORT[(int) $date->format('n')];

        return $date->format('Y') !== $today->format('Y') ? $label . ' ' . $date->format('Y') : $label;
    }

    public function toLong(?string $utcDate): string
    {
        $date = $this->parseUtc($utcDate);
        if ($date === null) {
            return (string) ($utcDate ?? '');
        }

        $today = $this->todayParis();
        $label = self::WEEKDAYS[(int) $date->format('N')]
            . ' ' . (int) $date->format('j')
            . ' ' . self::MONTHS_LONG[(int) $date->format('n')];
        if ($date->format('Y') !== $today->format('Y')) {
            $label .= ' ' . $date->format('Y');
        }

        return $label . ' à ' . $date->format('H') . ' h ' . $date->format('i');
    }

    private function parseUtc(?string $utcDate): ?DateTimeImmutable
    {
        if ($utcDate === null || trim($utcDate) === '') {
            return null;
        }

        try {
            return (new DateTimeImmutable($utcDate, new DateTimeZone('UTC')))
                ->setTimezone(new DateTimeZone('Europe/Paris'));
        } catch (Throwable) {
            return null;
        }
    }

    public function toInputValue(?string $utcDate): string
    {
        $date = $this->parseUtc($utcDate);

        return $date !== null ? $date->format('Y-m-d\TH:i') : '';
    }

    public function parisInputToUtc(?string $input): ?string
    {
        $trimmed = trim((string) ($input ?? ''));
        if ($trimmed === '') {
            return null;
        }

        try {
            $normalized = str_replace('T', ' ', $trimmed);
            $date = new DateTimeImmutable($normalized, new DateTimeZone('Europe/Paris'));

            return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        } catch (Throwable) {
            return null;
        }
    }

    public function nowUtc(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
    }

    private function todayParis(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('Europe/Paris'));
    }
}
