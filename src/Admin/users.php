<?php
declare(strict_types=1);

// Gestion des comptes utilisateurs du tableau de bord (stockés exclusivement dans MySQL : table admin_users).
// La table et ses colonnes (first_name, last_name, updated_at) sont créées ou migrées automatiquement.

const ADMIN_DUMMY_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
const PVS_AUTH_SESSION = App\Admin\AdminSession::COOKIE;

/** @deprecated Utiliser \App\Admin\AdminUsers::pwFingerprint(). */
function admin_pw_fingerprint(string $passwordHash): string  { return \App\Admin\AdminUsers::pwFingerprint($passwordHash); }

/** @deprecated Utiliser \App\Admin\AdminUsers::publicAdmin(). */
function pvs_public_admin(): ?array  { return \App\Admin\AdminUsers::publicAdmin(); }

/** @deprecated Utiliser \App\Admin\AdminUsers::ready(). */
function admin_users_ready(): bool  { return \App\Admin\AdminUsers::ready(); }

/** @deprecated Utiliser \App\Admin\AdminUsers::normalize(). */
function admin_user_normalize(array $row): array  { return \App\Admin\AdminUsers::normalize($row); }

/** @deprecated Utiliser \App\Admin\AdminUsers::count(). */
function admin_users_count(): int  { return \App\Admin\AdminUsers::count(); }

/** @deprecated Utiliser \App\Admin\AdminUsers::all(). */
function admin_users_all(string $q = ''): array  { return \App\Admin\AdminUsers::all($q); }

/** @deprecated Utiliser \App\Admin\AdminUsers::find(). */
function admin_user_find(int $id): ?array  { return \App\Admin\AdminUsers::find($id); }

/** @deprecated Utiliser \App\Admin\AdminUsers::byEmail(). */
function admin_user_by_email(string $email): ?array  { return \App\Admin\AdminUsers::byEmail($email); }

/** @deprecated Utiliser \App\Admin\AdminUsers::validate(). */
function admin_user_validate(array $in, ?int $ignoreId = null, bool $requirePassword = true): array  { return \App\Admin\AdminUsers::validate($in, $ignoreId, $requirePassword); }

/** @deprecated Utiliser \App\Admin\AdminUsers::audit(). */
function admin_audit(string $action, ?string $entityKey = null, array $details = []): void  { \App\Admin\AdminUsers::audit($action, $entityKey, $details); }

/** @deprecated Utiliser \App\Admin\AdminUsers::create(). */
function admin_user_create(string $firstName, string $lastName, string $email, string $password): int  { return \App\Admin\AdminUsers::create($firstName, $lastName, $email, $password); }

/** @deprecated Utiliser \App\Admin\AdminUsers::update(). */
function admin_user_update(int $id, string $firstName, string $lastName, string $email, ?string $newPassword = null): bool  { return \App\Admin\AdminUsers::update($id, $firstName, $lastName, $email, $newPassword); }

/** @deprecated Utiliser \App\Admin\AdminUsers::delete(). */
function admin_user_delete(int $id, int $currentUserId): array  { return \App\Admin\AdminUsers::delete($id, $currentUserId); }

/** @deprecated Utiliser \App\Admin\AdminUsers::setTotp(). */
function admin_user_set_totp(int $id, ?string $secretB32): bool  { return \App\Admin\AdminUsers::setTotp($id, $secretB32); }

/** @deprecated Utiliser \App\Admin\AdminUsers::totpUsed(). */
function admin_user_totp_used(int $id, int $step): void  { \App\Admin\AdminUsers::totpUsed($id, $step); }

/** @deprecated Utiliser \App\Admin\AdminUsers::checkPassword(). */
function admin_user_check_password(int $id, string $password): bool  { return \App\Admin\AdminUsers::checkPassword($id, $password); }

/** @deprecated Utiliser \App\Admin\AdminUsers::authenticate(). */
function admin_user_authenticate(string $email, string $password): ?array  { return \App\Admin\AdminUsers::authenticate($email, $password); }
