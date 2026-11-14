<?php

declare(strict_types=1);

namespace App\Admin\Screen;

use App\Admin\AdminScreen;
use App\Http\Request;
use App\Http\Response;

/**
 * Administration — Coordonnées et réglages (/admin/settings.php).
 * Traitement de l'écran ; l'affichage est dans resources/views/admin/settings.php.
 */
final class SettingsScreen extends AdminScreen
{
    protected const ACCESS = self::ACCESS_LOGIN;
    protected const VIEW = 'admin/settings';

    /** @return Response|array<string, mixed> */
    protected function process(Request $request): Response|array
    {
        ['social' => $social] = $this->site;
        $errs = [];
        $rawSettings = \App\Cms\CmsStore::json('settings.json');
        $trustInit = \App\Cms\TrustSettings::all();
        $v = $rawSettings + [
            'email' => MAIL, 'phone' => PHONE, 'street' => ADDR_STREET, 'city' => ADDR_CITY,
            'facebook' => $social['facebook'][1], 'instagram' => $social['instagram'][1], 'linkedin' => $social['linkedin'][1],
            'schema_address' => SCHEMA_WITH_ADDRESS,
            'legal_form' => LEGAL_FORM, 'legal_capital' => LEGAL_CAPITAL, 'legal_rcs' => LEGAL_RCS, 'legal_publisher' => LEGAL_PUBLISHER,
        ];
        $v['email']           = MAIL;
        $v['phone']           = PHONE;
        $v['street']          = ADDR_STREET;
        $v['city']            = ADDR_CITY;
        $v['facebook']        = $social['facebook'][1];
        $v['instagram']       = $social['instagram'][1];
        $v['linkedin']        = $social['linkedin'][1];
        $v['schema_address']  = SCHEMA_WITH_ADDRESS;
        $v['legal_form']      = LEGAL_FORM;
        $v['legal_capital']   = LEGAL_CAPITAL;
        $v['legal_rcs']       = LEGAL_RCS;
        $v['legal_publisher'] = LEGAL_PUBLISHER;
        $v['show_clients']              = $trustInit['show_clients'];
        $v['show_reassurance']          = $trustInit['show_reassurance'];
        $v['show_prototype_notice']     = $trustInit['show_prototype_notice'];
        $v['enable_public_cache']       = $trustInit['enable_public_cache'];
        $v['show_seo_editorial_blocks'] = $trustInit['show_seo_editorial_blocks'];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_ok()) {
                flash('Session expirée : réessayez.', 'err');
                return $this->redirect('/admin/settings.php');
            }
            if (p('op') === 'settings') {
                foreach (['email','phone','street','city','facebook','instagram','linkedin','legal_form','legal_capital','legal_rcs','legal_publisher'] as $k) {
                    $v[$k] = p($k);
                }
                $v['schema_address']            = !empty($_POST['schema_address']);
                $v['show_clients']              = !empty($_POST['show_clients']);
                $v['show_reassurance']          = !empty($_POST['show_reassurance']);
                $v['show_prototype_notice']     = !empty($_POST['show_prototype_notice']);
                $v['enable_public_cache']       = !empty($_POST['enable_public_cache']);
                $v['show_seo_editorial_blocks'] = !empty($_POST['show_seo_editorial_blocks']);
                if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || preg_match('/[<>"\'\s]/', $v['email'])) {
                    $errs[] = 'Adresse e-mail invalide.';
                }
                if (!preg_match('/^[0-9 +().-]{0,25}$/', $v['phone'])) {
                    $errs[] = 'Numéro de téléphone invalide (chiffres, espaces, + . - ( ) uniquement).';
                }
                foreach (['street' => 'La rue', 'city' => 'Le code postal et la ville'] as $k => $l) {
                    if ($v[$k] === '' || mb_strlen($v[$k]) > 120 || preg_match('/[<>]/', $v[$k])) {
                        $errs[] = "$l : valeur obligatoire (120 caractères maximum, sans < ni >).";
                    }
                }
                foreach (['legal_form' => 'Forme juridique', 'legal_capital' => 'Capital social', 'legal_rcs' => 'Immatriculation RCS', 'legal_publisher' => 'Directeur de la publication'] as $k => $l) {
                    if (mb_strlen($v[$k]) > 120 || preg_match('/[<>]/', $v[$k])) {
                        $errs[] = "$l : 120 caractères maximum, sans < ni >.";
                    }
                }
                foreach (['facebook','instagram','linkedin'] as $k) {
                    if ($v[$k] !== '' && !preg_match('#^https://[^\s<>"\']+$#', $v[$k])) {
                        $errs[] = ucfirst($k).' : indiquez une adresse complète commençant par https:// (ou laissez vide pour masquer l’icône).';
                    }
                }
                if (!$errs) {
                    if (\App\Cms\CmsStore::save('settings.json', $v) && \App\Cms\TrustSettings::save(['show_clients' => $v['show_clients'], 'show_reassurance' => $v['show_reassurance'], 'show_prototype_notice' => $v['show_prototype_notice'], 'enable_public_cache' => $v['enable_public_cache'], 'show_seo_editorial_blocks' => $v['show_seo_editorial_blocks']])) {
                        flash('Coordonnées et réglages de transparence enregistrés : ils sont mis à jour sur tout le site.');
                        return $this->redirect('/admin/settings.php');
                    }
                    $errs[] = 'Écriture impossible dans le dossier data/ : vérifiez ses droits.';
                }
            } elseif (p('op') === 'password') {
                $me = current_admin();
                $new = (string) ($_POST['new'] ?? '');
                if ($me === null || !password_verify((string) ($_POST['cur'] ?? ''), (string) ($me['password_hash'] ?? ''))) {
                    $errs[] = 'Mot de passe actuel incorrect.';
                } elseif (strlen($new) < 8) {
                    $errs[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
                } elseif (strlen($new) > 256) {
                    $errs[] = 'Le nouveau mot de passe est trop long (256 caractères maximum).';
                } elseif ($new !== (string) ($_POST['new2'] ?? '')) {
                    $errs[] = 'Les deux nouveaux mots de passe sont différents.';
                } else {
                    \App\Admin\AdminUsers::update((int) $me['id'], $me['first_name'], $me['last_name'], $me['email'], $new);
                    session_regenerate_id(true);
                    flash('Votre mot de passe a été modifié.');
                    return $this->redirect('/admin/settings.php');
                }
            }
        }

        return get_defined_vars();
    }
}
