<?php

declare(strict_types=1);

namespace App\Admin;

use Throwable;

require_once \dirname(__DIR__, 2).'/Admin/users.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Admin/users.php (les fonctions historiques restent disponibles comme façades).
 */
final class AdminUsers
{
    public static function pwFingerprint(string $passwordHash): string
    {
        return substr(hash('sha256', 'pvs-pwh|'.$passwordHash), 0, 32);
    }

    /**
     * Retourne l'utilisateur administrateur actuellement connecté (avec son jeton CSRF)
     * lorsqu'il visite le site public, sans perturber la session publique (PHPSESSID).
     */
    public static function publicAdmin(): ?array
    {
        static $cached = false;
        if ($cached !== false) {
            return $cached;
        }
        $sid = $_COOKIE[PVS_AUTH_SESSION] ?? '';
        if (!is_string($sid) || !preg_match('/^[A-Za-z0-9,-]{16,128}$/', $sid)) {
            return $cached = null;
        }
        if (!function_exists('cms_db_enabled') || !\App\Cms\CmsStore::databaseEnabled()) {
            return $cached = null;
        }

        $wasActive = (session_status() === PHP_SESSION_ACTIVE);
        $prevName  = session_name();
        $prevId    = session_id();
        if ($wasActive) {
            session_write_close();
        }

        $ok = false;
        $uid = 0;
        $csrf = '';
        $sessPwh = null;
        $expired = false;
        try {
            session_name(PVS_AUTH_SESSION);
            session_id($sid);
            if (function_exists('pvs_session_path')) {
                \App\Http\Session\PhpSession::useProjectSavePath();
            }
            if (@session_start(['use_cookies' => false, 'use_only_cookies' => false, 'use_strict_mode' => false])) {
                $ok = !empty($_SESSION['ok']);
                $uid = (int) ($_SESSION['uid'] ?? 0);
                if (isset($_SESSION['last_seen']) && (time() - (int) $_SESSION['last_seen']) > 7200) {
                    $expired = true;
                }
                if (isset($_SESSION['pwh']) && is_string($_SESSION['pwh'])) {
                    $sessPwh = $_SESSION['pwh'];
                }
                if ($ok && $uid > 0 && !$expired) {
                    $csrf = (string) ($_SESSION['csrf'] ??= bin2hex(random_bytes(16)));
                }
                session_write_close();
            }
        } catch (Throwable $e) {
            @session_write_close();
        }

        session_name($prevName);
        if ($prevId !== '') {
            session_id($prevId);
        }
        if ($wasActive) {
            @session_start(['use_cookies' => false]);
        }

        if (!$ok || $uid <= 0 || $expired) {
            return $cached = null;
        }
        $user = self::find($uid);
        if ($user === null || !$user['is_active']) {
            return $cached = null;
        }
        if ($sessPwh !== null && !hash_equals($sessPwh, self::pwFingerprint($user['password_hash']))) {
            return $cached = null;
        }
        $user['csrf'] = $csrf;
        return $cached = $user;
    }

    public static function ready(): bool
    {
        static $ready = null;
        if ($ready !== null) {
            return $ready;
        }
        if (!function_exists('cms_db_enabled') || !\App\Cms\CmsStore::databaseEnabled()) {
            return $ready = false;
        }
        try {
            $db = \App\Cms\CmsStore::database();
            $db->exec("CREATE TABLE IF NOT EXISTS admin_users (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(100) NOT NULL DEFAULT '',
        last_name VARCHAR(100) NOT NULL DEFAULT '',
        name VARCHAR(190) NOT NULL DEFAULT '',
        email VARCHAR(190) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('super_admin','editor') NOT NULL DEFAULT 'super_admin',
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        last_login_at DATETIME NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // Migration transparente si la table existait déjà avec l'ancien schéma (sans first_name / last_name / updated_at).
            $cols = [];
            foreach ($db->query('SHOW COLUMNS FROM admin_users') as $col) {
                if (isset($col['Field'])) {
                    $cols[$col['Field']] = true;
                }
            }
            if (!isset($cols['first_name'])) {
                $db->exec("ALTER TABLE admin_users ADD COLUMN first_name VARCHAR(100) NOT NULL DEFAULT '' AFTER id");
            }
            if (!isset($cols['last_name'])) {
                $db->exec("ALTER TABLE admin_users ADD COLUMN last_name VARCHAR(100) NOT NULL DEFAULT '' AFTER first_name");
            }
            if (!isset($cols['updated_at'])) {
                $db->exec('ALTER TABLE admin_users ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at');
            }
            // Double authentification (TOTP) : secret Base32 et dernier pas de temps utilisé (anti-rejeu)
            if (!isset($cols['totp_secret'])) {
                $db->exec('ALTER TABLE admin_users ADD COLUMN totp_secret VARCHAR(64) NULL DEFAULT NULL AFTER password_hash');
            }
            if (!isset($cols['totp_last_step'])) {
                $db->exec('ALTER TABLE admin_users ADD COLUMN totp_last_step BIGINT NULL DEFAULT NULL AFTER totp_secret');
            }
            if (!isset($cols['first_name']) || !isset($cols['last_name'])) {
                foreach ($db->query('SELECT id, name, first_name, last_name FROM admin_users') as $row) {
                    if ($row['first_name'] === '' && $row['last_name'] === '' && trim((string) $row['name']) !== '') {
                        $parts = preg_split('/\s+/u', trim((string) $row['name']), 2) ?: [''];
                        $fn = mb_substr($parts[0] ?? '', 0, 100);
                        $ln = mb_substr($parts[1] ?? '', 0, 100);
                        $up = $db->prepare('UPDATE admin_users SET first_name = :fn, last_name = :ln WHERE id = :id');
                        $up->execute(['fn' => $fn, 'ln' => $ln, 'id' => (int) $row['id']]);
                    }
                }
            }
            return $ready = true;
        } catch (Throwable $e) {
            error_log('Admin users schema check failed: '.$e->getMessage());
            return $ready = false;
        }
    }

    public static function normalize(array $row): array
    {
        $fn = trim((string) ($row['first_name'] ?? ''));
        $ln = trim((string) ($row['last_name'] ?? ''));
        $full = trim($fn.' '.$ln);
        if ($full === '') {
            $full = trim((string) ($row['name'] ?? ''));
        }
        if ($fn === '' && $full !== '') {
            $parts = preg_split('/\s+/u', $full, 2) ?: [''];
            $fn = (string) ($parts[0] ?? '');
            $ln = (string) ($parts[1] ?? '');
        }
        $i1 = $fn !== '' ? mb_strtoupper(mb_substr($fn, 0, 1)) : '';
        $i2 = $ln !== '' ? mb_strtoupper(mb_substr($ln, 0, 1)) : '';
        $initials = ($i1.$i2) !== '' ? ($i1.$i2) : mb_strtoupper(mb_substr((string) ($row['email'] ?? 'U'), 0, 1));
        return [
            'id'            => (int) $row['id'],
            'first_name'    => $fn,
            'last_name'     => $ln,
            'full_name'     => $full !== '' ? $full : (string) ($row['email'] ?? ''),
            'initials'      => $initials,
            'email'         => mb_strtolower(trim((string) ($row['email'] ?? ''))),
            'password_hash' => (string) ($row['password_hash'] ?? ''),
            'totp_secret'   => (string) ($row['totp_secret'] ?? ''),
            'totp_enabled'  => trim((string) ($row['totp_secret'] ?? '')) !== '',
            'totp_last_step' => isset($row['totp_last_step']) ? (int) $row['totp_last_step'] : null,
            'role'          => (string) ($row['role'] ?? 'super_admin'),
            'is_active'     => (int) ($row['is_active'] ?? 1) === 1,
            'last_login_at' => $row['last_login_at'] ?? null,
            'created_at'    => $row['created_at'] ?? null,
            'updated_at'    => $row['updated_at'] ?? null,
        ];
    }

    public static function count(): int
    {
        if (!self::ready()) {
            return 0;
        }
        try {
            return (int) \App\Cms\CmsStore::database()->query('SELECT COUNT(*) FROM admin_users WHERE is_active = 1')->fetchColumn();
        } catch (Throwable $e) {
            error_log('admin_users_count failed: '.$e->getMessage());
            return 0;
        }
    }

    public static function all(string $q = ''): array
    {
        if (!self::ready()) {
            return [];
        }
        $db = \App\Cms\CmsStore::database();
        $q = trim($q);
        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $st = $db->prepare('SELECT * FROM admin_users WHERE first_name LIKE :q1 OR last_name LIKE :q2 OR name LIKE :q3 OR email LIKE :q4 ORDER BY created_at ASC, id ASC');
            $st->execute(['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like]);
            $rows = $st->fetchAll();
        } else {
            $rows = $db->query('SELECT * FROM admin_users ORDER BY created_at ASC, id ASC')->fetchAll();
        }
        return array_map('admin_user_normalize', $rows ?: []);
    }

    public static function find(int $id): ?array
    {
        if ($id <= 0 || !self::ready()) {
            return null;
        }
        $st = \App\Cms\CmsStore::database()->prepare('SELECT * FROM admin_users WHERE id = :id LIMIT 1');
        $st->execute(['id' => $id]);
        $row = $st->fetch();
        return is_array($row) ? self::normalize($row) : null;
    }

    public static function byEmail(string $email): ?array
    {
        $email = mb_strtolower(trim($email));
        if ($email === '' || !self::ready()) {
            return null;
        }
        $st = \App\Cms\CmsStore::database()->prepare('SELECT * FROM admin_users WHERE LOWER(email) = :email LIMIT 1');
        $st->execute(['email' => $email]);
        $row = $st->fetch();
        return is_array($row) ? self::normalize($row) : null;
    }

    /** @return list<string> Liste des messages d'erreur en français (vide si tout est valide). */
    public static function validate(array $in, ?int $ignoreId = null, bool $requirePassword = true): array
    {
        $errs = [];
        $ln = trim((string) ($in['last_name'] ?? ''));
        $fn = trim((string) ($in['first_name'] ?? ''));
        $em = mb_strtolower(trim((string) ($in['email'] ?? '')));
        $pw = (string) ($in['password'] ?? '');
        $pw2 = (string) ($in['password_confirm'] ?? '');

        if ($ln === '') {
            $errs[] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($ln) > 100 || preg_match('/[<>]/u', $ln)) {
            $errs[] = 'Le nom est invalide (100 caractères maximum, sans < ni >).';
        }

        if ($fn === '') {
            $errs[] = 'Le prénom est obligatoire.';
        } elseif (mb_strlen($fn) > 100 || preg_match('/[<>]/u', $fn)) {
            $errs[] = 'Le prénom est invalide (100 caractères maximum, sans < ni >).';
        }

        if ($em === '' || mb_strlen($em) > 190 || !filter_var($em, FILTER_VALIDATE_EMAIL) || preg_match('/[<>"\'\s]/u', $em)) {
            $errs[] = 'Indiquez une adresse e-mail valide (exemple : prenom.nom@entreprise.fr).';
        } else {
            $existing = self::byEmail($em);
            if ($existing !== null && ($ignoreId === null || $existing['id'] !== $ignoreId)) {
                $errs[] = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
            }
        }

        if ($requirePassword || $pw !== '' || $pw2 !== '') {
            if (strlen($pw) < 8) {
                $errs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
            } elseif (strlen($pw) > 256) {
                $errs[] = 'Le mot de passe est trop long (256 caractères maximum).';
            } elseif ($pw !== $pw2) {
                $errs[] = 'La confirmation du mot de passe ne correspond pas.';
            }
        }

        return $errs;
    }

    public static function audit(string $action, ?string $entityKey = null, array $details = []): void
    {
        if (!function_exists('cms_db_enabled') || !\App\Cms\CmsStore::databaseEnabled()) {
            return;
        }
        try {
            $actor = isset($GLOBALS['__adm_user']['email']) ? (string) $GLOBALS['__adm_user']['email'] : null;
            $json = $details ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
            $st = \App\Cms\CmsStore::database()->prepare('INSERT INTO audit_logs (admin_email, action, entity_type, entity_key, details) VALUES (:em, :ac, :et, :ek, :dt)');
            $st->execute(['em' => $actor, 'ac' => $action, 'et' => 'admin_user', 'ek' => $entityKey, 'dt' => $json]);
        } catch (Throwable $e) {
            // Journal d'audit optionnel : ne bloque jamais l'action principale.
        }
    }

    public static function create(string $firstName, string $lastName, string $email, string $password): int
    {
        $fn = trim(preg_replace('/\s+/u', ' ', $firstName));
        $ln = trim(preg_replace('/\s+/u', ' ', $lastName));
        $full = trim($fn.' '.$ln);
        $em = mb_strtolower(trim($email));
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $st = \App\Cms\CmsStore::database()->prepare('INSERT INTO admin_users (first_name, last_name, name, email, password_hash, role, is_active) VALUES (:fn, :ln, :nm, :em, :ph, :rl, 1)');
        $st->execute(['fn' => $fn, 'ln' => $ln, 'nm' => $full, 'em' => $em, 'ph' => $hash, 'rl' => 'super_admin']);
        $id = (int) \App\Cms\CmsStore::database()->lastInsertId();
        self::audit('user.create', (string) $id, ['email' => $em, 'first_name' => $fn, 'last_name' => $ln]);
        return $id;
    }

    public static function update(int $id, string $firstName, string $lastName, string $email, ?string $newPassword = null): bool
    {
        $fn = trim(preg_replace('/\s+/u', ' ', $firstName));
        $ln = trim(preg_replace('/\s+/u', ' ', $lastName));
        $full = trim($fn.' '.$ln);
        $em = mb_strtolower(trim($email));

        if ($newPassword !== null && $newPassword !== '') {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $st = \App\Cms\CmsStore::database()->prepare('UPDATE admin_users SET first_name = :fn, last_name = :ln, name = :nm, email = :em, password_hash = :ph WHERE id = :id');
            $ok = $st->execute(['fn' => $fn, 'ln' => $ln, 'nm' => $full, 'em' => $em, 'ph' => $hash, 'id' => $id]);
            // Si l'administrateur modifie son propre mot de passe, maintenir sa session courante et révoquer toutes les autres
            if ($ok && session_status() === PHP_SESSION_ACTIVE && (int) ($_SESSION['uid'] ?? 0) === $id) {
                session_regenerate_id(true);
                $_SESSION['pwh']      = self::pwFingerprint($hash);
                $_SESSION['regen_at'] = time();
            }
        } else {
            $st = \App\Cms\CmsStore::database()->prepare('UPDATE admin_users SET first_name = :fn, last_name = :ln, name = :nm, email = :em WHERE id = :id');
            $ok = $st->execute(['fn' => $fn, 'ln' => $ln, 'nm' => $full, 'em' => $em, 'id' => $id]);
        }
        if ($ok) {
            self::audit('user.update', (string) $id, ['email' => $em, 'first_name' => $fn, 'last_name' => $ln, 'password_changed' => ($newPassword !== null && $newPassword !== '')]);
        }
        return $ok;
    }

    /** @return array{ok:bool,msg:string} */
    public static function delete(int $id, int $currentUserId): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'msg' => 'Compte introuvable.'];
        }
        if ($id === $currentUserId) {
            return ['ok' => false, 'msg' => 'Vous ne pouvez pas supprimer votre propre compte pendant que vous êtes connecté.'];
        }
        $target = self::find($id);
        if ($target === null) {
            return ['ok' => false, 'msg' => 'Ce compte n’existe plus.'];
        }
        if (self::count() <= 1) {
            return ['ok' => false, 'msg' => 'Impossible de supprimer le dernier compte utilisateur actif.'];
        }
        $st = \App\Cms\CmsStore::database()->prepare('DELETE FROM admin_users WHERE id = :id');
        $st->execute(['id' => $id]);
        self::audit('user.delete', (string) $id, ['email' => $target['email'], 'name' => $target['full_name']]);
        return ['ok' => true, 'msg' => 'Le compte de '.$target['full_name'].' a été supprimé.'];
    }

    /** Active (secret Base32) ou désactive (null) la double authentification d'un compte. */
    public static function setTotp(int $id, ?string $secretB32): bool
    {
        if ($id <= 0 || !self::ready()) {
            return false;
        }
        $st = \App\Cms\CmsStore::database()->prepare('UPDATE admin_users SET totp_secret = :s, totp_last_step = NULL WHERE id = :id');
        return $st->execute(['s' => $secretB32, 'id' => $id]);
    }

    /** Mémorise le dernier pas TOTP accepté : un même code ne peut pas servir deux fois. */
    public static function totpUsed(int $id, int $step): void
    {
        if ($id <= 0 || !self::ready()) {
            return;
        }
        \App\Cms\CmsStore::database()->prepare('UPDATE admin_users SET totp_last_step = :s WHERE id = :id')->execute(['s' => $step, 'id' => $id]);
    }

    /** Vérifie le mot de passe d'un compte déjà identifié (sans mettre à jour la date de connexion). */
    public static function checkPassword(int $id, string $password): bool
    {
        $user = self::find($id);
        return $user !== null && $password !== '' && password_verify($password, $user['password_hash']);
    }

    public static function authenticate(string $email, string $password): ?array
    {
        $user = self::byEmail($email);
        if ($user === null || !$user['is_active']) {
            password_verify($password, ADMIN_DUMMY_HASH); // temps constant contre l'énumération d'adresses e-mail
            return null;
        }
        if (!password_verify($password, $user['password_hash'])) {
            return null;
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $rehash = password_hash($password, PASSWORD_DEFAULT);
            \App\Cms\CmsStore::database()->prepare('UPDATE admin_users SET password_hash = :ph WHERE id = :id')->execute(['ph' => $rehash, 'id' => $user['id']]);
        }
        \App\Cms\CmsStore::database()->prepare('UPDATE admin_users SET last_login_at = NOW() WHERE id = :id')->execute(['id' => $user['id']]);
        return self::find($user['id']);
    }
}
