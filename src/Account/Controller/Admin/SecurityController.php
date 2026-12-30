<?php

declare(strict_types=1);

namespace App\Account\Controller\Admin;

use App\Account\Entity\Account;
use App\Account\Form\PasswordChangeForm;
use App\Account\Security\CurrentAccount;
use App\Account\Service\PasswordChanger;
use App\Account\Service\TwoFactorManager;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\AccountRole;
use App\Core\Session\Session;
use App\Core\View\ViewFactory;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;

/**
 * Gère l'écran « Sécurité » (changement de mot de passe, 2FA TOTP et réinitialisation collègue).
 */
final class SecurityController
{
    public function __construct(
        private readonly CurrentAccount $currentAccount,
        private readonly PasswordChangeForm $passwordForm,
        private readonly PasswordChanger $passwordChanger,
        private readonly TwoFactorManager $twoFactor,
        private readonly ViewFactory $views,
        private readonly Session $session,
        private readonly RequestInput $input,
        private readonly AdminTranslations $translations,
    ) {
    }

    public function index(Request $request): Response
    {
        $account = $this->currentAccount->account();
        if ($account === null) {
            return new RedirectResponse('/admin/connexion');
        }

        $panel = $this->input->queryString($request, 'panneau');
        $resetId = $this->input->queryInt($request, 'reinitialiser', 0);

        return $this->render($request, $account, [
            'openPanel' => in_array($panel, ['act', 'des'], true) ? $panel : '',
            'resetTargetId' => $resetId > 0 ? $resetId : 0,
            'toast' => $this->consumeToast(),
        ]);
    }

    public function changePassword(Request $request): Response
    {
        $account = $this->currentAccount->account();
        if ($account === null) {
            return new RedirectResponse('/admin/connexion');
        }
        $parsed = $this->passwordForm->parseAndValidate($request);
        if ($parsed['errors'] !== []) {
            return $this->render($request, $account, ['passwordErrors' => $parsed['errors']], 422);
        }
        $result = $this->passwordChanger->change($account, $parsed['dto'], $request->ip());
        if ($result === PasswordChanger::RESULT_RATE_LIMITED) {
            return $this->render($request, $account, ['passwordErrors' => [$this->translations->get('admin.login.rate_limited')]], 429);
        }
        if ($result === PasswordChanger::RESULT_SAME_PASSWORD) {
            return $this->render($request, $account, ['passwordErrors' => [$this->translations->get('admin.security.password.error.same_as_current')]], 422);
        }
        if ($result !== PasswordChanger::RESULT_OK) {
            return $this->render($request, $account, ['passwordErrors' => [$this->translations->get('admin.security.password.error.current_invalid')]], 422);
        }
        $this->session->flash('admin_toast', 'admin.security.password.toast.changed');

        return $this->noStore(new RedirectResponse('/admin/securite'));
    }

    public function enableTotp(Request $request): Response
    {
        $account = $this->currentAccount->account();
        if ($account === null) {
            return new RedirectResponse('/admin/connexion');
        }

        $code = $this->input->postString($request, 'code');
        $result = $this->twoFactor->enable($account, $code, $request->ip());
        if ($result === TwoFactorManager::RESULT_OK) {
            $this->session->flash('admin_toast', 'admin.security.totp.toast.enabled');

            return $this->noStore(new RedirectResponse('/admin/securite'));
        }

        if ($result === TwoFactorManager::RESULT_ALREADY_ENABLED) {
            $refreshed = $this->currentAccount->account() ?? $account;

            return $this->render($request, $refreshed, [
                'totpBanner' => $this->translations->get('admin.security.totp.error.already_enabled'),
            ], 409);
        }

        $status = $result === TwoFactorManager::RESULT_RATE_LIMITED ? 429 : 422;
        $errorKey = match ($result) {
            TwoFactorManager::RESULT_RATE_LIMITED => 'admin.login.rate_limited',
            TwoFactorManager::RESULT_KEY_INVALID => 'admin.security.totp.error.key_invalid',
            default => 'admin.security.totp.error.code_invalid',
        };

        return $this->render($request, $account, [
            'openPanel' => 'act',
            'totpError' => $this->translations->get($errorKey),
            'totpCodeInvalid' => $result === TwoFactorManager::RESULT_INVALID,
        ], $status);
    }

    public function disableTotp(Request $request): Response
    {
        $account = $this->currentAccount->account();
        if ($account === null) {
            return new RedirectResponse('/admin/connexion');
        }

        $password = $this->input->postString($request, 'current_password');
        $code = $this->input->postString($request, 'code');
        $result = $this->twoFactor->disable($account, $password, $code, $request->ip());
        if ($result === TwoFactorManager::RESULT_OK) {
            $this->session->flash('admin_toast', 'admin.security.totp.toast.disabled');

            return $this->noStore(new RedirectResponse('/admin/securite'));
        }

        if ($result === TwoFactorManager::RESULT_ALREADY_ENABLED) {
            $refreshed = $this->currentAccount->account() ?? $account;

            return $this->render($request, $refreshed, [
                'totpBanner' => $this->translations->get('admin.security.totp.error.already_enabled'),
            ], 409);
        }

        $status = $result === TwoFactorManager::RESULT_RATE_LIMITED ? 429 : 422;
        $errorKey = match ($result) {
            TwoFactorManager::RESULT_RATE_LIMITED => 'admin.login.rate_limited',
            TwoFactorManager::RESULT_KEY_INVALID => 'admin.security.totp.error.key_invalid',
            default => 'admin.security.totp.error.disable_invalid',
        };

        return $this->render($request, $account, [
            'openPanel' => 'des',
            'disableError' => $this->translations->get($errorKey),
            'totpCodeInvalid' => $result === TwoFactorManager::RESULT_INVALID,
        ], $status);
    }

    public function cancelTotpSetup(Request $request): Response
    {
        $this->twoFactor->clearPendingSetup();

        return $this->noStore(new RedirectResponse('/admin/securite'));
    }

    /** @param array<string, string> $params */
    public function resetColleagueTotp(Request $request, array $params): Response
    {
        $admin = $this->currentAccount->account();
        if ($admin === null) {
            return new RedirectResponse('/admin/connexion');
        }
        if ($admin->role !== AccountRole::Admin) {
            return $this->noStore(Response::html('Accès refusé.', 403));
        }

        $targetId = (int) ($params['id'] ?? 0);
        $adminPassword = $this->input->postString($request, 'admin_password');
        $result = $this->twoFactor->resetForColleague($admin, $targetId, $adminPassword, $request->ip());

        if ($result['status'] === TwoFactorManager::RESULT_OK) {
            $message = $this->translations->get('admin.security.reset.toast.done', [
                'name' => (string) ($result['targetName'] ?? ''),
            ]);
            $this->session->flash('admin_toast_raw', $message);

            return $this->noStore(new RedirectResponse('/admin/securite'));
        }

        $status = match ($result['status']) {
            TwoFactorManager::RESULT_RATE_LIMITED => 429,
            TwoFactorManager::RESULT_FORBIDDEN => 403,
            TwoFactorManager::RESULT_NOT_FOUND => 404,
            default => 422,
        };
        $errorKey = $result['status'] === TwoFactorManager::RESULT_RATE_LIMITED
            ? 'admin.login.rate_limited'
            : 'admin.security.reset.error.password_invalid';

        return $this->render($request, $admin, [
            'resetTargetId' => $targetId,
            'resetError' => $this->translations->get($errorKey),
        ], $status);
    }

    /** @param array<string, mixed> $overrides */
    private function render(Request $request, Account $account, array $overrides = [], int $status = 200): Response
    {
        $keyValid = $this->twoFactor->isEncryptionKeyValid();
        $setup = !$account->hasTotp() ? $this->twoFactor->prepareSetup($account) : null;
        $colleagues = $account->role === AccountRole::Admin ? $this->twoFactor->listColleagues($account) : [];

        $html = $this->views->create($request)->render('admin/security/index', [
            'account' => $account,
            'keyValid' => $keyValid,
            'setup' => $setup,
            'colleagues' => $colleagues,
            'isAdmin' => $account->role === AccountRole::Admin,
            'openPanel' => (string) ($overrides['openPanel'] ?? ''),
            'passwordErrors' => $overrides['passwordErrors'] ?? [],
            'totpBanner' => (string) ($overrides['totpBanner'] ?? ''),
            'totpError' => (string) ($overrides['totpError'] ?? ''),
            'disableError' => (string) ($overrides['disableError'] ?? ''),
            'totpCodeInvalid' => (bool) ($overrides['totpCodeInvalid'] ?? false),
            'resetTargetId' => (int) ($overrides['resetTargetId'] ?? 0),
            'resetError' => (string) ($overrides['resetError'] ?? ''),
            'toast' => (string) ($overrides['toast'] ?? ''),
            'activeRoute' => 'admin_security',
        ]);

        return $this->noStore(Response::html($html, $status));
    }

    private function noStore(Response $response): Response
    {
        return $response->withHeader('Cache-Control', 'no-store');
    }

    private function consumeToast(): string
    {
        $raw = $this->session->consumeFlash('admin_toast_raw');
        if (is_string($raw) && $raw !== '') {
            return $raw;
        }
        $key = $this->session->consumeFlash('admin_toast');

        return is_string($key) && $key !== '' ? $this->translations->get($key) : '';
    }
}
