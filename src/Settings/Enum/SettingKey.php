<?php

declare(strict_types=1);

namespace App\Settings\Enum;

/**
 * Liste fermée des clés de réglages du site.
 */
enum SettingKey: string
{
    case ContactPhone = 'contact.phone';
    case ContactEmail = 'contact.email';
    case ContactStreet = 'contact.street';
    case ContactCity = 'contact.city';
    case SocialFacebook = 'social.facebook';
    case SocialInstagram = 'social.instagram';
    case SocialLinkedin = 'social.linkedin';
    case SeoLocalAddress = 'seo.local_address';
    case SeoShareImage = 'seo.share_image';
    case LinksRelatedArticles = 'links.related_articles';
    case LinksRelatedProjects = 'links.related_projects';
    case LinksTrustBanner = 'links.trust_banner';
    case LinksClientLogos = 'links.client_logos';
    case ChatbotEnabled = 'chatbot.enabled';
    case ChatbotHourlySession = 'chatbot.hourly_session';
    case ChatbotHourlyIp = 'chatbot.hourly_ip';

    public function defaultValue(): string|bool
    {
        return match ($this) {
            self::ContactPhone => '01 88 31 89 12',
            self::ContactEmail => 'contact@primevisionsolutions.fr',
            self::ContactStreet => '25 rue de Ponthieu',
            self::ContactCity => '75008 Paris',
            self::SocialFacebook => 'https://facebook.com/primevisionsolutions.fr',
            self::SocialInstagram => 'https://instagram.com/prime_vision_solutions',
            self::SocialLinkedin => 'https://linkedin.com/company/prime-vision-solutions-france',
            self::SeoLocalAddress => true,
            self::SeoShareImage => '',
            self::LinksRelatedArticles => true,
            self::LinksRelatedProjects => true,
            self::LinksTrustBanner => true,
            self::LinksClientLogos => false,
            self::ChatbotEnabled => false,
            self::ChatbotHourlySession => '15',
            self::ChatbotHourlyIp => '40',
        };
    }
}
