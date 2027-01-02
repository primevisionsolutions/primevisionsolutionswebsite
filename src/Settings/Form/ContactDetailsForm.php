<?php

declare(strict_types=1);

namespace App\Settings\Form;

use App\Core\Http\Request;
use App\Core\Security\SafeUrl;
use App\Core\Validation\Validator;
use App\Settings\Enum\SettingKey;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;

/**
 * Analyse et valide les coordonnées de contact et liens sociaux de l'agence.
 */
final class ContactDetailsForm
{
    public function __construct(
        private readonly RequestInput $input,
        private readonly AdminTranslations $translations,
        private readonly Validator $validator,
    ) {
    }

    /**
     * @return array{values: array<string, string|bool>, errors: list<string>}
     */
    public function parseAndValidate(Request $request): array
    {
        $phone = trim($this->input->postString($request, 'phone'));
        $email = trim($this->input->postString($request, 'email'));
        $street = trim($this->input->postString($request, 'street'));
        $city = trim($this->input->postString($request, 'city'));
        $facebook = trim($this->input->postString($request, 'facebook'));
        $instagram = trim($this->input->postString($request, 'instagram'));
        $linkedin = trim($this->input->postString($request, 'linkedin'));
        $localAddress = $this->input->postString($request, 'seo_local_address') === '1';
        $shareImagePosted = array_key_exists('cover_media_id', $request->post());
        $shareImage = trim($this->input->postString($request, 'cover_media_id'));
        $shareAlt = trim($this->input->postString($request, 'cover_alt'));

        $errors = [];
        $this->validatePhone($phone, $errors);
        $this->validateEmail($email, $errors);
        $this->validateMax($street, 190, 'street', $errors);
        $this->validateMax($city, 190, 'city', $errors);
        $this->validateHttpsUrl($facebook, 'facebook', $errors);
        $this->validateHttpsUrl($instagram, 'instagram', $errors);
        $this->validateHttpsUrl($linkedin, 'linkedin', $errors);
        if ($shareImagePosted && $shareImage !== '' && ctype_digit($shareImage) === false) {
            $errors[] = $this->translations->get('admin.contact.error.share_image_invalid');
        }

        $values = [
            SettingKey::ContactPhone->value => $phone,
            SettingKey::ContactEmail->value => $email,
            SettingKey::ContactStreet->value => $street,
            SettingKey::ContactCity->value => $city,
            SettingKey::SocialFacebook->value => $facebook,
            SettingKey::SocialInstagram->value => $instagram,
            SettingKey::SocialLinkedin->value => $linkedin,
            SettingKey::SeoLocalAddress->value => $localAddress,
        ];
        if ($shareImagePosted) {
            $values[SettingKey::SeoShareImage->value] = $shareImage;
            if ($shareAlt !== '') {
                $values['seo_share_image_alt'] = mb_substr($shareAlt, 0, 255, 'UTF-8');
            }
        }

        return [
            'values' => $values,
            'errors' => $errors,
        ];
    }

    /** @param list<string> $errors */
    private function validatePhone(string $phone, array &$errors): void
    {
        if ($phone === '') {
            $errors[] = $this->translations->get('admin.contact.error.phone_required');

            return;
        }
        if (!$this->validator->phone($phone)) {
            $errors[] = $this->translations->get('admin.contact.error.phone_invalid');
        }
    }

    /** @param list<string> $errors */
    private function validateEmail(string $email, array &$errors): void
    {
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email, 'UTF-8') > 190) {
            $errors[] = $this->translations->get('admin.contact.error.email_invalid');
        }
    }

    /** @param list<string> $errors */
    private function validateMax(string $value, int $max, string $field, array &$errors): void
    {
        if (mb_strlen($value, 'UTF-8') > $max) {
            $errors[] = $this->translations->get('admin.contact.error.max_length', [
                'field' => $this->translations->get('admin.contact.field.' . $field),
                'max' => $max,
            ]);
        }
    }

    /** @param list<string> $errors */
    private function validateHttpsUrl(string $url, string $field, array &$errors): void
    {
        if ($url === '') {
            return;
        }
        if (mb_strlen($url, 'UTF-8') > 255 || !SafeUrl::isHttps($url)) {
            $errors[] = $this->translations->get('admin.contact.error.social_https', [
                'field' => $this->translations->get('admin.contact.field.' . $field),
            ]);
        }
    }
}
