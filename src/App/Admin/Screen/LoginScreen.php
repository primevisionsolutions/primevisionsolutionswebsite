<?php

declare(strict_types=1);

namespace App\Admin\Screen;

use App\Admin\AdminScreen;
use App\Http\Request;
use App\Http\Response;

/**
 * Administration — Connexion (/admin/login.php).
 * Traitement de l'écran ; l'affichage est dans resources/views/admin/login.php.
 */
final class LoginScreen extends AdminScreen
{
    protected const ACCESS = self::ACCESS_PUBLIC;
    protected const VIEW = 'admin/login';

    /** @return Response|array<string, mixed> */
    protected function process(Request $request): Response|array
    {
        $dbReady = \App\Cms\CmsStore::databaseEnabled() && \App\Admin\AdminUsers::ready();
        $logLang = admin_public_lang();
        $L = static fn(string $fr, string $en, string $it): string => match ($logLang) {
            'en' => $en, 'it' => $it, default => $fr
        };

        if ($dbReady) {
            if (\App\Admin\AdminUsers::count() === 0) {
                return $this->redirect('/admin/setup.php');
            }
            if (!empty($_SESSION['ok']) && !empty($_SESSION['uid'])) {
                $existing = \App\Admin\AdminUsers::find((int) $_SESSION['uid']);
                if ($existing !== null && $existing['is_active']) {
                    return $this->redirect('/admin/index.php');
                }
            }
        }

        \defined('LOGIN_MAX_PER_IP') || \define('LOGIN_MAX_PER_IP', 5);   // échecs tolérés par adresse IP sur 15 minutes
        \defined('LOGIN_MAX_PER_ACCOUNT') || \define('LOGIN_MAX_PER_ACCOUNT', 10);  // échecs tolérés par compte (toutes IP confondues) sur 15 minutes
        \defined('LOGIN_2FA_TTL') || \define('LOGIN_2FA_TTL', 300); // délai pour saisir le code à 6 chiffres après le mot de passe

        $now = time();
        $ipKey = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '?');
        $acctKey = static fn(string $email): string => 'acct:'.hash('sha256', mb_strtolower(trim($email)));
        $err = '';
        $emailVal = '';

        // Connexion validée (mot de passe + éventuel code 2FA) : ouverture de la session d'administration.
        $completeLogin = static function (array $user, array &$att) use ($ipKey, $acctKey, $now): never {
            unset($att[$ipKey], $att[$acctKey($user['email'])]);
            \App\Cms\CmsStore::save('attempts.json', $att);
            session_regenerate_id(true);
            unset($_SESSION['2fa_uid'], $_SESSION['2fa_at']);
            $_SESSION['ok']        = 1;
            $_SESSION['uid']       = $user['id'];
            $_SESSION['pwh']       = \App\Admin\AdminUsers::pwFingerprint($user['password_hash']);
            $_SESSION['last_seen'] = $now;
            $_SESSION['regen_at']  = $now;
            unset($_SESSION['csrf']);
            $GLOBALS['__adm_user'] = $user;
            \App\Admin\AdminUsers::audit('user.login', (string) $user['id'], ['email' => $user['email'], '2fa' => $user['totp_enabled']]);
            flash('Bienvenue, '.($user['first_name'] !== '' ? $user['first_name'] : $user['full_name']).' !');
            go('/admin/index.php');
        };
        $recordFailure = static function (array &$att, array $keys) use ($now): void {
            foreach ($keys as $k) {
                $cur = $att[$k] ?? ['n' => 0, 't' => 0];
                $att[$k] = ['n' => (int) ($cur['n'] ?? 0) + 1, 't' => $now];
            }
            \App\Cms\CmsStore::save('attempts.json', $att);
            usleep(random_int(250000, 450000));
        };

        // Étape 2 en attente (mot de passe déjà validé) ?
        $pendingUid = (int) ($_SESSION['2fa_uid'] ?? 0);
        if ($pendingUid > 0 && ($now - (int) ($_SESSION['2fa_at'] ?? 0)) > LOGIN_2FA_TTL) {
            unset($_SESSION['2fa_uid'], $_SESSION['2fa_at']);
            $pendingUid = 0;
            $err = $L('Le délai de saisie du code a expiré. Reconnectez-vous.', 'The code entry time expired. Please sign in again.', 'Il tempo per inserire il codice è scaduto. Accedi di nuovo.');
        }
        $pendingUser = $pendingUid > 0 && $dbReady ? \App\Admin\AdminUsers::find($pendingUid) : null;
        if ($pendingUid > 0 && ($pendingUser === null || !$pendingUser['is_active'] || !$pendingUser['totp_enabled'])) {
            unset($_SESSION['2fa_uid'], $_SESSION['2fa_at']);
            $pendingUser = null;
        }
        if (isset($_GET['cancel'])) {
            unset($_SESSION['2fa_uid'], $_SESSION['2fa_at']);
            return $this->redirect('/admin/login.php');
        }

        if ($dbReady && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $att = array_filter(\App\Cms\CmsStore::json('attempts.json'), fn($x) => is_array($x) && (($x['t'] ?? 0) > $now - 900));
            $ipBlocked = (int) ($att[$ipKey]['n'] ?? 0) >= LOGIN_MAX_PER_IP;

            if (!csrf_ok()) {
                $err = $L('La session a expiré, réessayez.', 'Your session expired, please try again.', 'La sessione è scaduta, riprova.');
            } elseif ($pendingUser !== null) {
                // ---- Étape 2 : code de l'application d'authentification
                $acct = $acctKey($pendingUser['email']);
                if ($ipBlocked || (int) ($att[$acct]['n'] ?? 0) >= LOGIN_MAX_PER_ACCOUNT) {
                    $err = $L('Trop d’essais infructueux. Réessayez dans 15 minutes.', 'Too many failed attempts. Please try again in 15 minutes.', 'Troppi tentativi falliti. Riprova tra 15 minuti.');
                } else {
                    $step = \App\Admin\Totp::verify($pendingUser['totp_secret'], (string) ($_POST['code'] ?? ''), $pendingUser['totp_last_step']);
                    if ($step !== null) {
                        \App\Admin\AdminUsers::totpUsed($pendingUser['id'], $step);
                        $completeLogin($pendingUser, $att);
                    }
                    $recordFailure($att, [$ipKey, $acct]);
                    $err = $L('Code incorrect ou déjà utilisé.', 'Invalid or already used code.', 'Codice errato o già utilizzato.');
                }
            } else {
                // ---- Étape 1 : adresse e-mail + mot de passe (+ Turnstile si configuré)
                $emailVal = trim((string) ($_POST['email'] ?? ''));
                $acct = $acctKey($emailVal);
                if ($ipBlocked || (int) ($att[$acct]['n'] ?? 0) >= LOGIN_MAX_PER_ACCOUNT) {
                    $err = $L('Trop d’essais infructueux. Réessayez dans 15 minutes.', 'Too many failed attempts. Please try again in 15 minutes.', 'Troppi tentativi falliti. Riprova tra 15 minuti.');
                } elseif (TURNSTILE_SITE !== '' && !\App\Infrastructure\Security\Turnstile::verify((string) ($_POST['cf-turnstile-response'] ?? ''))) {
                    $err = $L('Vérification anti-robot échouée. Réessayez.', 'Anti-bot check failed. Please try again.', 'Verifica anti-robot non riuscita. Riprova.');
                } else {
                    $pw = (string) ($_POST['pw'] ?? '');
                    $user = ($emailVal !== '' && $pw !== '') ? \App\Admin\AdminUsers::authenticate($emailVal, $pw) : null;
                    if ($user !== null && $user['totp_enabled']) {
                        session_regenerate_id(true);
                        $_SESSION['2fa_uid'] = $user['id'];
                        $_SESSION['2fa_at']  = $now;
                        return $this->redirect('/admin/login.php');
                    }
                    if ($user !== null) {
                        $completeLogin($user, $att);
                    }
                    $recordFailure($att, [$ipKey, $acct]);
                    $err = $L('Adresse e-mail ou mot de passe incorrect.', 'Invalid email address or password.', 'Indirizzo e-mail o password non corretti.');
                }
            }
        }

        return get_defined_vars();
    }
}
