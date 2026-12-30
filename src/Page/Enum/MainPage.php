<?php

declare(strict_types=1);

namespace App\Page\Enum;

/**
 * Liste fermée des huit pages principales affichées en tête de la rubrique Pages (D.pag).
 */
enum MainPage: string
{
    case Home = '/';
    case Services = '/services';
    case Pricing = '/tarifs';
    case About = '/about';
    case Audit = '/audit-gratuit';
    case Contact = '/contact';
    case Legal = '/mentions-legales';
    case Privacy = '/confidentialite';

    public function title(): string
    {
        return match ($this) {
            self::Home => 'Accueil',
            self::Services => 'Services',
            self::Pricing => 'Tarifs',
            self::About => 'L’agence',
            self::Audit => 'Audit gratuit',
            self::Contact => 'Contact et devis',
            self::Legal => 'Mentions légales',
            self::Privacy => 'Confidentialité',
        };
    }

    public function path(): string
    {
        return $this->value;
    }

    public function contentPageCode(): string
    {
        return match ($this) {
            self::Home => 'accueil',
            self::Services => 'services',
            self::Pricing => 'tarifs',
            self::About => 'agence',
            self::Audit => 'audit-gratuit',
            self::Contact => 'contact',
            self::Legal => 'mentions-legales',
            self::Privacy => 'confidentialite',
        };
    }
}
