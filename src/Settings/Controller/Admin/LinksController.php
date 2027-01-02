<?php

declare(strict_types=1);

namespace App\Settings\Controller\Admin;

use App\Activity\Contract\ActivityLoggerInterface;
use App\ClientLogo\Contract\ClientLogoStatsInterface;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Session\Session;
use App\Core\View\ViewFactory;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;

/**
 * Gère l'écran « Liens entre pages » du tableau de bord (quatre interrupteurs d'affichage).
 */
final class LinksController
{
    /** @var list<SettingKey> */
    private const array KEYS = [
        SettingKey::LinksRelatedArticles,
        SettingKey::LinksRelatedProjects,
        SettingKey::LinksTrustBanner,
        SettingKey::LinksClientLogos,
    ];

    public function __construct(
        private readonly SettingsInterface $settings,
        private readonly ClientLogoStatsInterface $clientLogos,
        private readonly ActivityLoggerInterface $activityLogger,
        private readonly ViewFactory $views,
        private readonly Session $session,
        private readonly RequestInput $input,
        private readonly AdminTranslations $translations,
    ) {
    }

    public function index(Request $request): Response
    {
        $values = [];
        foreach (self::KEYS as $key) {
            $values[$key->value] = (bool) $this->settings->get($key);
        }

        $focusSwitch = $this->session->consumeFlash('admin_links_focus');
        $html = $this->views->create($request)->render('admin/settings/links', [
            'values' => $values,
            'visibleLogosCount' => $this->clientLogos->countVisible(),
            'focusSwitch' => is_string($focusSwitch) ? $focusSwitch : '',
            'activeRoute' => 'admin_internal_links_index',
            'toast' => $this->consumeToast(),
        ]);

        return Response::html($html);
    }

    public function save(Request $request): Response
    {
        $changed = false;
        foreach (self::KEYS as $key) {
            $field = str_replace('.', '_', $key->value);
            $next = $this->input->postString($request, $field) === '1';
            $current = (bool) $this->settings->get($key);
            if ($current !== $next) {
                $this->settings->set($key, $next);
                $changed = true;
            }
        }

        if ($changed) {
            $this->activityLogger->log('settings.links.updated', 'links');
        }
        $focusSwitch = $this->input->postString($request, 'focus_switch');
        if ($focusSwitch !== '') {
            $this->session->flash('admin_links_focus', $focusSwitch);
        }
        $this->session->flash('admin_toast', 'admin.publish.toast.saved');

        return new RedirectResponse('/admin/liens');
    }

    private function consumeToast(): string
    {
        $key = $this->session->consumeFlash('admin_toast');

        return is_string($key) && $key !== '' ? $this->translations->get($key) : '';
    }
}
