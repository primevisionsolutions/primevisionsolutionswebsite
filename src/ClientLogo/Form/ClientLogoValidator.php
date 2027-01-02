<?php

declare(strict_types=1);

namespace App\ClientLogo\Form;

use App\ClientLogo\Dto\ClientLogoInput;
use App\Shared\Text\AdminTranslations;

/**
 * Valide les longueurs, le lien http/https et la présence du logo avant publication.
 */
final class ClientLogoValidator
{
    public const int MAX_NAME = 160;
    public const int MAX_URL = 255;
    public const int MAX_ORDER = 9999;

    public function __construct(
        private readonly AdminTranslations $translations,
    ) {
    }

    /**
     * @return list<string>
     */
    public function validate(ClientLogoInput $input, bool $logoExists): array
    {
        $errors = [];
        if ($input->name === '') {
            $errors[] = $this->translations->get('admin.logos.error.name_required');
        } elseif (mb_strlen($input->name) > self::MAX_NAME) {
            $errors[] = $this->translations->get('admin.logos.error.name_too_long');
        }
        if ($input->websiteUrl !== '' && !$this->isValidUrl($input->websiteUrl)) {
            $errors[] = $this->translations->get('admin.logos.error.url_invalid');
        }
        if ($input->sortOrderInput !== '' && (!ctype_digit($input->sortOrderInput) || (int) $input->sortOrderInput > self::MAX_ORDER)) {
            $errors[] = $this->translations->get('admin.logos.error.order_invalid');
        }
        if ($input->logoMediaId !== null && !$logoExists) {
            $errors[] = $this->translations->get('admin.logos.error.logo_missing');
        } elseif ($input->isVisible && $input->logoMediaId === null) {
            $errors[] = $this->translations->get('admin.logos.error.logo_required');
        }

        return $errors;
    }

    private function isValidUrl(string $url): bool
    {
        if (mb_strlen($url) > self::MAX_URL || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return $scheme === 'https' || $scheme === 'http';
    }
}
