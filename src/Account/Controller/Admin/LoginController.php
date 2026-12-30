<?php

declare(strict_types=1);

namespace App\Account\Controller\Admin;

use App\Account\Security\Authenticator;
use App\Account\Security\CurrentAccount;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Session\Session;
use App\Core\View\ViewFactory;
use App\Shared\Security\HumanVerifierInterface;

/**
 * Gère les écrans de connexion, de saisie du code à six chiffres et de déconnexion du dashboard.
 */
final class LoginController
{
    public function __construct(
        private readonly Authenticator $authenticator,
        private readonly CurrentAccount $currentAccount,
        private readonly HumanVerifierInterface $humanVerifier,
        private readonly ViewFactory $views,
        private readonly Session $session,
        private readonly string $turnstileSiteKey,
    ) {
    }

    public function showLogin(Request $request): Response
    {
        if ($this->currentAccount->account() !== null) {
            return new RedirectResponse('/admin');
        }

        $errorKey = $this->session->consumeFlash('login_error');
        $oldEmail = $this->session->consumeFlash('login_email', '');

        return $this->renderLogin(
            $request,
            is_string($errorKey) ? $errorKey : null,
            is_string($oldEmail) ? $oldEmail : '',
        );
    }

    public function submitLogin(Request $request): Response
    {
        $email = trim((string) $request->post('email', ''));
        $password = (string) $request->post('password', '');

        if (!$this->humanVerifier->verify($request)) {
            return $this->renderLogin($request, 'admin.login.turnstile_failed', $email, 400);
        }

        $result = $this->authenticator->attemptPassword($email, $password, $request->ip());

        return match ($result) {
            Authenticator::RESULT_AUTHENTICATED => new RedirectResponse('/admin'),
            Authenticator::RESULT_TOTP_REQUIRED => new RedirectResponse('/admin/connexion/code'),
            Authenticator::RESULT_RATE_LIMITED => $this->renderLogin($request, 'admin.login.rate_limited', $email, 429),
            default => $this->renderLogin($request, 'admin.login.invalid', $email, 401),
        };
    }

    public function showCode(Request $request): Response
    {
        $status = $this->authenticator->pendingStatus();
        if ($status === Authenticator::RESULT_EXPIRED) {
            $this->session->flash('login_error', 'admin.login.code_expired');

            return new RedirectResponse('/admin/connexion');
        }
        if ($status !== 'ok') {
            return new RedirectResponse('/admin/connexion');
        }

        return $this->renderCode($request, null);
    }

    public function submitCode(Request $request): Response
    {
        if ((string) $request->post('action', '') === 'cancel') {
            $this->authenticator->cancelPendingTotp();

            return new RedirectResponse('/admin/connexion');
        }

        $code = (string) $request->post('code', '');
        $result = $this->authenticator->verifyTotp($code, $request->ip());

        if ($result === Authenticator::RESULT_AUTHENTICATED) {
            return new RedirectResponse('/admin');
        }
        if ($result === Authenticator::RESULT_EXPIRED) {
            $this->session->flash('login_error', 'admin.login.code_expired');

            return new RedirectResponse('/admin/connexion');
        }
        if ($result === Authenticator::RESULT_MISSING) {
            return new RedirectResponse('/admin/connexion');
        }
        if ($result === Authenticator::RESULT_RATE_LIMITED) {
            return $this->renderCode($request, 'admin.login.rate_limited', 429);
        }

        return $this->renderCode($request, 'admin.login.code_invalid', 401);
    }

    public function logout(Request $request): Response
    {
        $this->authenticator->logout();

        return new RedirectResponse('/admin/connexion');
    }

    private function renderLogin(Request $request, ?string $errorKey, string $email, int $status = 200): Response
    {
        $html = $this->views->create($request)->render('admin/login', [
            'errorKey' => $errorKey,
            'email' => $email,
            'turnstileSiteKey' => $this->turnstileSiteKey,
        ]);

        return Response::html($html, $status);
    }

    private function renderCode(Request $request, ?string $errorKey, int $status = 200): Response
    {
        $html = $this->views->create($request)->render('admin/login-code', [
            'errorKey' => $errorKey,
            'isInvalid' => $errorKey === 'admin.login.code_invalid',
            'isAlert' => $errorKey === 'admin.login.rate_limited',
        ]);

        return Response::html($html, $status);
    }
}
