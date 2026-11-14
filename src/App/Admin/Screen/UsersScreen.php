<?php

declare(strict_types=1);

namespace App\Admin\Screen;

use App\Admin\AdminScreen;
use App\Http\Request;
use App\Http\Response;

/**
 * Administration — Comptes administrateurs (/admin/users.php).
 * Traitement de l'écran ; l'affichage est dans resources/views/admin/users.php.
 */
final class UsersScreen extends AdminScreen
{
    protected const ACCESS = self::ACCESS_SUPER_ADMIN;
    protected const VIEW = 'admin/users';

    /** @return Response|array<string, mixed> */
    protected function process(Request $request): Response|array
    {
        $me = current_admin();
        $myId = (int) ($me['id'] ?? 0);

        $editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
        $isNew  = isset($_GET['new']) && $_GET['new'] === '1';
        $errs   = [];
        $formVals = ['last_name' => '', 'first_name' => '', 'email' => ''];

        if ($editId > 0) {
            $editing = \App\Admin\AdminUsers::find($editId);
            if ($editing === null) {
                flash('Ce compte utilisateur est introuvable.', 'err');
                return $this->redirect('/admin/users.php');
            }
            $formVals = [
                'last_name'  => $editing['last_name'],
                'first_name' => $editing['first_name'],
                'email'      => $editing['email'],
            ];
        } else {
            $editing = null;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_ok()) {
                flash('Session expirée, veuillez réessayer.', 'err');
                return $this->redirect('/admin/users.php');
            }
            $op = p('op');

            if ($op === 'create') {
                $isNew = true;
                $editing = null;
                $editId = 0;
                $formVals = [
                    'last_name'  => p('last_name'),
                    'first_name' => p('first_name'),
                    'email'      => p('email'),
                ];
                $errs = \App\Admin\AdminUsers::validate([
                    'last_name'        => $formVals['last_name'],
                    'first_name'       => $formVals['first_name'],
                    'email'            => $formVals['email'],
                    'password'         => (string) ($_POST['password'] ?? ''),
                    'password_confirm' => (string) ($_POST['password_confirm'] ?? ''),
                ], null, true);

                if (!$errs) {
                    \App\Admin\AdminUsers::create($formVals['first_name'], $formVals['last_name'], $formVals['email'], (string) $_POST['password']);
                    flash('Le compte utilisateur a été ajouté avec succès.');
                    return $this->redirect('/admin/users.php');
                }
            } elseif ($op === 'update') {
                $targetId = (int) ($_POST['id'] ?? 0);
                $editing = \App\Admin\AdminUsers::find($targetId);
                if ($editing === null) {
                    flash('Ce compte utilisateur n’existe plus.', 'err');
                    return $this->redirect('/admin/users.php');
                }
                $editId = $targetId;
                $isNew = false;
                $formVals = [
                    'last_name'  => p('last_name'),
                    'first_name' => p('first_name'),
                    'email'      => p('email'),
                ];
                $pw  = (string) ($_POST['password'] ?? '');
                $pw2 = (string) ($_POST['password_confirm'] ?? '');
                $errs = \App\Admin\AdminUsers::validate([
                    'last_name'        => $formVals['last_name'],
                    'first_name'       => $formVals['first_name'],
                    'email'            => $formVals['email'],
                    'password'         => $pw,
                    'password_confirm' => $pw2,
                ], $targetId, false);

                if (!$errs) {
                    \App\Admin\AdminUsers::update($targetId, $formVals['first_name'], $formVals['last_name'], $formVals['email'], $pw !== '' ? $pw : null);
                    flash('Les informations du compte ont été mises à jour.');
                    return $this->redirect('/admin/users.php');
                }
            } elseif ($op === 'delete') {
                $targetId = (int) ($_POST['id'] ?? 0);
                $res = \App\Admin\AdminUsers::delete($targetId, $myId);
                flash($res['msg'], $res['ok'] ? 'ok' : 'err');
                return $this->redirect('/admin/users.php');
            }
        }

        $q = trim((string) ($_GET['q'] ?? ''));
        $users = \App\Admin\AdminUsers::all($q);
        $totalUsers = \App\Admin\AdminUsers::count();

        $fmtDate = static function (?string $dt, bool $withTime = false): string {
            if (!$dt) {
                return '—';
            }
            $ts = strtotime($dt);
            if (!$ts) {
                return h($dt);
            }
            return date($withTime ? 'd/m/Y à H:i' : 'd/m/Y', $ts);
        };

        return get_defined_vars();
    }
}
