<?php

declare(strict_types=1);

namespace App\Admin\Screen;

use App\Admin\AdminScreen;
use App\Http\Request;
use App\Http\Response;

/**
 * Administration — Déconnexion (/admin/logout.php).
 * Traitement de l'écran ; l'affichage est dans resources/views/admin/logout.php.
 */
final class LogoutScreen extends AdminScreen
{
    protected const ACCESS = self::ACCESS_PUBLIC;

    /** @return Response|array<string, mixed> */
    protected function process(Request $request): Response|array
    {
        $redirectTo = '/admin/login.php';

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
            if (!empty($_SESSION['uid'])) {
                $u = \App\Admin\AdminUsers::find((int) $_SESSION['uid']);
                if ($u !== null) {
                    $GLOBALS['__adm_user'] = $u;
                    \App\Admin\AdminUsers::audit('user.logout', (string) $u['id'], ['email' => $u['email']]);
                }
            }
            $ret = trim((string) ($_POST['return_to'] ?? ''));
            if ($ret !== '' && preg_match('#^/[A-Za-z0-9/_-]*$#', $ret) && !str_starts_with($ret, '//') && !str_starts_with($ret, '/admin')) {
                $redirectTo = $ret;
            }

            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $p = session_get_cookie_params();
                $cookiePath = $p['path'] ?: (PVS_BASE !== '' ? PVS_BASE : '/');
                setcookie(session_name(), '', [
                    'expires'  => time() - 42000,
                    'path'     => $cookiePath,
                    'domain'   => $p['domain'] ?: '',
                    'secure'   => (bool) $p['secure'],
                    'httponly' => (bool) $p['httponly'],
                    'samesite' => $p['samesite'] ?: 'Lax',
                ]);
                // Nettoyage d'un éventuel ancien cookie pvs_admin restreint à /admin
                setcookie('pvs_admin', '', [
                    'expires'  => time() - 42000,
                    'path'     => PVS_BASE.'/admin',
                    'secure'   => (bool) $p['secure'],
                    'httponly' => true,
                    'samesite' => 'Strict',
                ]);
            }
            session_destroy();
            if ($redirectTo === '/admin/login.php') {
                session_start();
                session_regenerate_id(true);
                flash('Vous êtes bien déconnecté.');
            }
        }
        return $this->redirect($redirectTo);

        return [];
    }
}
