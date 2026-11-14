<?php

declare(strict_types=1);

namespace App\Admin\Screen;

use App\Admin\AdminScreen;
use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\Security\Security;

/**
 * Administration — Création du premier compte (/admin/setup.php).
 * Traitement de l'écran ; l'affichage est dans resources/views/admin/setup.php.
 */
final class SetupScreen extends AdminScreen
{
    protected const ACCESS = self::ACCESS_PUBLIC;
    protected const VIEW = 'admin/setup';

    /** @return Response|array<string, mixed> */
    protected function process(Request $request): Response|array
    {
        if (!\App\Cms\CmsStore::databaseEnabled() || !\App\Admin\AdminUsers::ready()) {
            return $this->redirect('/admin/login.php');
        }
        // Dès qu'au moins un utilisateur existe en base, aucune création publique n'est possible :
        // seuls les utilisateurs connectés peuvent ajouter des comptes depuis /admin/users.php.
        if (\App\Admin\AdminUsers::count() > 0) {
            return $this->redirect('/admin/login.php');
        }

        $legacyAdmin = \App\Cms\CmsStore::json('admin.json');
        $hasLegacyHash = !empty($legacyAdmin['hash']) && is_string($legacyAdmin['hash']);

        $private = \App\Support\AppConfig::all();
        $cfgKey = trim((string) ($private['install_key'] ?? ''));
        $kf = STORAGE_PATH.'/data/install-key.txt';
        if ($cfgKey === '' && !$hasLegacyHash) {
            if (!is_file($kf) && pvs_is_local()) {
                @is_dir(dirname($kf)) || @mkdir(dirname($kf), 0750, true);
                @file_put_contents($kf, bin2hex(random_bytes(16))."\n", LOCK_EX);
                @chmod($kf, 0600);
            }
        }
        $expectedKey = $cfgKey !== '' ? $cfgKey : (is_file($kf) ? trim((string) file_get_contents($kf)) : '');
        $canInitialize = ($expectedKey !== '' || $hasLegacyHash);

        $ipKey = hash('sha256', 'setup|'.($_SERVER['REMOTE_ADDR'] ?? '?'));
        $now   = time();
        $errs  = [];
        $vals  = ['last_name' => '', 'first_name' => '', 'email' => ''];

        if ($canInitialize && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $vals = [
                'last_name'  => p('last_name'),
                'first_name' => p('first_name'),
                'email'      => p('email'),
            ];
            $att    = array_filter(\App\Cms\CmsStore::json('attempts.json'), fn($x) => is_array($x) && (($x['t'] ?? 0) > $now - 900));
            $curAtt = $att[$ipKey] ?? ['n' => 0, 't' => 0];

            if (!csrf_ok()) {
                $errs[] = 'La session a expiré, rechargez la page.';
            } elseif (($curAtt['n'] ?? 0) >= 5 || !Security::rateLimit('admin-setup', 6, 900)) {
                $errs[] = 'Trop d’essais infructueux. Réessayez dans 15 minutes.';
            } else {
                $secret = p('key');
                $keyValid = ($expectedKey !== '' && hash_equals($expectedKey, $secret))
                         || ($hasLegacyHash && password_verify((string) ($_POST['key'] ?? ''), $legacyAdmin['hash']));

                if (!$keyValid) {
                    $att[$ipKey] = ['n' => (int) ($curAtt['n'] ?? 0) + 1, 't' => $now];
                    \App\Cms\CmsStore::save('attempts.json', $att);
                    usleep(300000);
                    $errs[] = $hasLegacyHash
                      ? 'Code d’installation ou ancien mot de passe administrateur incorrect.'
                      : 'Code d’installation incorrect.';
                } else {
                    $errs = \App\Admin\AdminUsers::validate([
                        'last_name'        => $vals['last_name'],
                        'first_name'       => $vals['first_name'],
                        'email'            => $vals['email'],
                        'password'         => (string) ($_POST['pw'] ?? ''),
                        'password_confirm' => (string) ($_POST['pw2'] ?? ''),
                    ], null, true);

                    if (!$errs) {
                        unset($att[$ipKey]);
                        \App\Cms\CmsStore::save('attempts.json', $att);
                        \App\Admin\AdminUsers::create($vals['first_name'], $vals['last_name'], $vals['email'], (string) $_POST['pw']);
                        if (is_file($kf)) {
                            @unlink($kf);
                        }
                        flash('Premier compte utilisateur créé. Vous pouvez maintenant vous connecter.');
                        return $this->redirect('/admin/login.php');
                    }
                }
            }
        }

        return get_defined_vars();
    }
}
