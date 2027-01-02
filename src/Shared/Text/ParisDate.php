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
    private const array MONTHS_LONG_EN = [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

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

    public function toLocalizedDate(?string $utcDate, string $locale = 'fr'): string
    {
        if (strtolower(trim($locale)) !== 'en') {
            return $this->toFrenchDate($utcDate);
        }
        $date = $this->parseUtc($utcDate);
        if ($date === null) {
            return '';
        }

        return (int) $date->format('j') . ' ' . self::MONTHS_LONG_EN[(int) $date->format('n')] . ' ' . $date->format('Y');
    }

    /**
     * Formate une date UTC en date longue française à l'heure de Paris (« 27 novembre 2026 » ou « 1er novembre 2026 »).
     */
    public function toFrenchDate(?string $utcDate): string
    {
        $date = $this->parseUtc($utcDate);
        if ($date === null) {
            return '';
        }

        $day = (int) $date->format('j');
        $dayLabel = $day === 1 ? '1er' : (string) $day;

        return $dayLabel . "\u{00A0}" . self::MONTHS_LONG[(int) $date->format('n')] . ' ' . $date->format('Y');
    }

    /**
     * Formate une date UTC au format ISO AAAA-MM-JJ à l'heure de Paris pour l'attribut datetime.
     */
    public function toIsoDate(?string $utcDate): string
    {
        $date = $this->parseUtc($utcDate);

        return $date !== null ? $date->format('Y-m-d') : '';
    }

    public function toDateOnly(?string $utcDate, string $emptyLabel): string
    {
        $date = $this->parseUtc($utcDate);

        return $date !== null ? $date->format('d/m/Y') : $emptyLabel;
    }

    public function toInputValue(?string $utcDate): string
    {
        $date = $this->parseUtc($utcDate);

        return $date !== null ? $date->format('Y-m-d\TH:i') : '';
    }

    public function parisInputToUtc(?string $input): ?string
    {
        $trimmed = trim((string) ($input ?? ''));
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})(?::(\d{2}))?$/', $trimmed, $m) !== 1) {
            return null;
        }

        $year = (int) $m[1];
        $month = (int) $m[2];
        $day = (int) $m[3];
        $hour = (int) $m[4];
        $minute = (int) $m[5];
        $second = isset($m[6]) ? (int) $m[6] : 0;

        if (!checkdate($month, $day, $year) || $hour > 23 || $minute > 59 || $second > 59) {
            return null;
        }

        $canonical = sprintf('%04d-%02d-%02dT%02d:%02d:%02d', $year, $month, $day, $hour, $minute, $second);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s', $canonical, new DateTimeZone('Europe/Paris'));

        // La date et l'heure ont été vérifiées plus haut : il ne reste rien d'autre à refuser.
        return $date === false ? null : $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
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
