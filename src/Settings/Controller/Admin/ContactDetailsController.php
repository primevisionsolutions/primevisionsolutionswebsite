<?php

declare(strict_types=1);

namespace App\Settings\Controller\Admin;

use App\Activity\Contract\ActivityLoggerInterface;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Session\Session;
use App\Core\View\ViewFactory;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use App\Settings\Form\ContactDetailsForm;
use App\Shared\Text\AdminTranslations;

/**
 * Gère l'écran « Coordonnées » du tableau de bord (coordonnées, réseaux HTTPS et adresse locale Google).
 */
final class ContactDetailsController
{
    /** @var list<SettingKey> */
    private const array KEYS = [
        SettingKey::ContactPhone,
        SettingKey::ContactEmail,
        SettingKey::ContactStreet,
        SettingKey::ContactCity,
        SettingKey::SocialFacebook,
        SettingKey::SocialInstagram,
        SettingKey::SocialLinkedin,
        SettingKey::SeoLocalAddress,
    ];

    public function __construct(
        private readonly SettingsInterface $settings,
        private readonly ContactDetailsForm $form,
        private readonly ActivityLoggerInterface $activityLogger,
        private readonly ViewFactory $views,
        private readonly Session $session,
        private readonly AdminTranslations $translations,
    ) {
    }

    public function index(Request $request): Response
    {
        $values = [];
        foreach (self::KEYS as $key) {
            $values[$key->value] = $this->settings->get($key);
        }

        return $this->render($request, $values, [], $this->consumeToast());
    }

    public function save(Request $request): Response
    {
        $parsed = $this->form->parseAndValidate($request);
        if ($parsed['errors'] !== []) {
            return $this->render($request, $parsed['values'], $parsed['errors'], '', 422);
        }

        $changed = false;
        foreach (self::KEYS as $key) {
            $next = $parsed['values'][$key->value];
            $current = $this->settings->get($key);
            if ($current !== $next) {
                $this->settings->set($key, $next);
                $changed = true;
            }
        }

        if ($changed) {
            $this->activityLogger->log('settings.contact.updated', 'contact');
        }
        $this->session->flash('admin_toast', 'admin.publish.toast.saved');

        return new RedirectResponse('/admin/coordonnees');
    }

    /**
     * @param array<string, string|bool> $values
     * @param list<string> $errors
     */
    private function render(Request $request, array $values, array $errors, string $toast, int $status = 200): Response
    {
        $html = $this->views->create($request)->render('admin/settings/contact', [
            'values' => $values,
            'errors' => $errors,
            'activeRoute' => 'admin_settings_contact',
            'toast' => $toast,
        ]);

        return Response::html($html, $status);
    }

    private function consumeToast(): string
    {
        $key = $this->session->consumeFlash('admin_toast');

        return is_string($key) && $key !== '' ? $this->translations->get($key) : '';
    }
}
