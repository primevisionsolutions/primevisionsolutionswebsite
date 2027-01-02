<?php

declare(strict_types=1);

namespace App\Page\Service;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Security\SafeUrl;
use App\Page\Dto\NavigationItem;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;

/**
 * Construit les menus de l'en-tête, du téléphone et du pied de page à partir des contenus et réglages.
 */
final class Navigation
{
    public function __construct(
        private readonly ContentReaderInterface $content,
        private readonly SettingsInterface $settings,
    ) {
    }

    /**
     * @return array<string, list<array{title: string, items: list<NavigationItem>}>>
     */
    public function headerPanels(): array
    {
        $agence = $this->content->section('commun', 'menus_agence');

        return [
            'services' => [
                $this->column('commun.menus_services.col_1_titre', 'commun.menus_services.col_1_liens'),
                $this->column('commun.menus_services.col_2_titre', 'commun.menus_services.col_2_liens'),
                $this->column('commun.menus_services.col_3_titre', 'commun.menus_services.col_3_liens'),
            ],
            'essayer' => [
                $this->column('commun.menus_essayer.col_1_titre', 'commun.menus_essayer.col_1_liens'),
                $this->column('commun.menus_essayer.col_2_titre', 'commun.menus_essayer.col_2_liens'),
                $this->column('commun.menus_essayer.col_3_titre', 'commun.menus_essayer.col_3_liens'),
            ],
            'agence' => [
                $this->singleLinkColumn('commun.menus_agence.col_1_titre', $agence['col_1_lien'] ?? null),
                $this->singleLinkColumn('commun.menus_agence.col_2_titre', $agence['col_2_lien'] ?? null),
                $this->column('commun.menus_agence.col_3_titre', 'commun.menus_agence.col_3_liens'),
            ],
        ];
    }

    /**
     * @return list<NavigationItem>
     */
    public function mobileItems(): array
    {
        $items = $this->linkList('commun.menu_mobile.liens');
        $phone = trim((string) $this->settings->get(SettingKey::ContactPhone));
        if ($phone !== '') {
            $href = self::phoneHref($phone);
            if ($href !== '') {
                $items[] = new NavigationItem($phone, $href);
            }
        }

        return $items;
    }

    /**
     * @return list<array{title: string, items: list<NavigationItem>}>
     */
    public function footerColumns(): array
    {
        $columns = [
            $this->column('commun.pied.col_services', 'commun.pied.col_services_liens'),
            $this->column('commun.pied.col_decouvrir', 'commun.pied.col_decouvrir_liens'),
            $this->column('commun.pied.col_agence', 'commun.pied.col_agence_liens'),
        ];

        $social = $this->socialItems();
        if ($social !== []) {
            $columns[] = [
                'title' => $this->content->text('commun.pied.col_suivre'),
                'items' => $social,
            ];
        }

        return $columns;
    }

    public static function phoneHref(string $phone): string
    {
        $digits = preg_replace('/[^0-9+]/', '', $phone) ?? '';

        return $digits !== '' ? 'tel:' . $digits : '';
    }

    /**
     * @return array{title: string, items: list<NavigationItem>}
     */
    private function column(string $titleKey, string $linksKey): array
    {
        return [
            'title' => $this->content->text($titleKey),
            'items' => $this->linkList($linksKey),
        ];
    }

    /**
     * @return array{title: string, items: list<NavigationItem>}
     */
    private function singleLinkColumn(string $titleKey, mixed $rawLink): array
    {
        $items = [];
        $item = $this->toItem($rawLink);
        if ($item !== null) {
            $items[] = $item;
        }

        return [
            'title' => $this->content->text($titleKey),
            'items' => $items,
        ];
    }

    /**
     * @return list<NavigationItem>
     */
    private function linkList(string $key): array
    {
        $items = [];
        foreach ($this->content->items($key) as $entry) {
            $item = $this->toItem($entry['lien'] ?? $entry);
            if ($item !== null) {
                $items[] = $item;
            }
        }

        return $items;
    }

    private function toItem(mixed $raw): ?NavigationItem
    {
        if (!is_array($raw)) {
            return null;
        }

        $label = trim((string) ($raw['label'] ?? ''));
        $url = SafeUrl::sanitize(is_string($raw['url'] ?? null) ? $raw['url'] : null);
        if ($label === '' || $url === null) {
            return null;
        }

        return new NavigationItem($label, $url, str_starts_with($url, 'https://'));
    }

    /**
     * @return list<NavigationItem>
     */
    private function socialItems(): array
    {
        $sources = [
            ['commun.pied.reseau_facebook', SettingKey::SocialFacebook],
            ['commun.pied.reseau_instagram', SettingKey::SocialInstagram],
            ['commun.pied.reseau_linkedin', SettingKey::SocialLinkedin],
        ];

        $items = [];
        foreach ($sources as [$labelKey, $settingKey]) {
            $url = trim((string) $this->settings->get($settingKey));
            if ($url !== '' && SafeUrl::isHttps($url)) {
                $items[] = new NavigationItem($this->content->text($labelKey), $url, true);
            }
        }

        return $items;
    }
}
