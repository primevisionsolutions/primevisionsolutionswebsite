<?php

declare(strict_types=1);

namespace App\Admin\Screen;

use App\Admin\AdminScreen;
use App\Http\Request;
use App\Http\Response;

/**
 * Administration — Sécurité du compte (double authentification) (/admin/security.php).
 * Traitement de l'écran ; l'affichage est dans resources/views/admin/security.php.
 */
final class SecurityScreen extends AdminScreen
{
    protected const ACCESS = self::ACCESS_LOGIN;
    protected const VIEW = 'admin/security';

    /** @return Response|array<string, mixed> */
    protected function process(Request $request): Response|array
    {
        $me = current_admin();
        $uid = (int) $me['id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_ok()) {
                flash('La session a expiré, réessayez.', 'err');
                return $this->redirect('/admin/security.php');
            }
            $action = p('action');

            if ($action === 'enable' && !$me['totp_enabled']) {
                $secret = (string) ($_SESSION['totp_pending'] ?? '');
                $step = $secret !== '' ? totp_verify($secret, p('code')) : null;
                if ($step === null) {
                    flash('Code incorrect : vérifiez l’heure de votre téléphone puis réessayez.', 'err');
                    return $this->redirect('/admin/security.php');
                }
                admin_user_set_totp($uid, $secret);
                admin_user_totp_used($uid, $step);
                unset($_SESSION['totp_pending']);
                admin_audit('user.2fa.enable', (string) $uid, ['email' => $me['email']]);
                flash('Double authentification activée. Elle sera demandée à chaque connexion.');
                return $this->redirect('/admin/security.php');
            }

            if ($action === 'disable' && $me['totp_enabled']) {
                $okPw = admin_user_check_password($uid, (string) ($_POST['pw'] ?? ''));
                $step = totp_verify($me['totp_secret'], p('code'), $me['totp_last_step']);
                if (!$okPw || $step === null) {
                    flash('Mot de passe ou code incorrect.', 'err');
                    return $this->redirect('/admin/security.php');
                }
                admin_user_set_totp($uid, null);
                admin_audit('user.2fa.disable', (string) $uid, ['email' => $me['email']]);
                flash('Double authentification désactivée.');
                return $this->redirect('/admin/security.php');
            }

            if ($action === 'reset' && ($me['role'] ?? '') === 'super_admin') {
                $target = admin_user_find((int) p('user'));
                if ($target !== null && $target['id'] !== $uid && admin_user_check_password($uid, (string) ($_POST['pw'] ?? ''))) {
                    admin_user_set_totp($target['id'], null);
                    admin_audit('user.2fa.reset', (string) $target['id'], ['email' => $target['email'], 'by' => $me['email']]);
                    flash('Double authentification réinitialisée pour '.$target['full_name'].'.');
                } else {
                    flash('Réinitialisation impossible : vérifiez votre mot de passe.', 'err');
                }
                return $this->redirect('/admin/security.php');
            }
            return $this->redirect('/admin/security.php');
        }

        if (!$me['totp_enabled'] && empty($_SESSION['totp_pending'])) {
            $_SESSION['totp_pending'] = totp_new_secret();
        }
        $pending = (string) ($_SESSION['totp_pending'] ?? '');

        return get_defined_vars();
    }
}
