<?php

declare(strict_types=1);

namespace App\Admin;

use App\Http\Session\Session;
use App\Support\Clock;
use Closure;

/**
 * Contrôle d'accès des écrans de l'administration : session connectée, compte actif, mot de passe inchangé,
 * déconnexion après 2 heures d'inactivité et renouvellement régulier de l'identifiant de session.
 */
final class AdminGuard
{
    public const IDLE_TIMEOUT = 7200;
    private const REGENERATE_EVERY = 900;

    /**
     * @param Closure(): void $regenerateId renouvelle l'identifiant de session (session_regenerate_id)
     */
    public function __construct(
        private readonly AdminDirectory $users,
        private readonly Session $session,
        private readonly Closure $regenerateId,
        private readonly Clock $clock,
    ) {}

    public function check(): AdminAccess
    {
        if (!$this->users->isReady()) {
            return AdminAccess::redirect('/admin/login.php');
        }
        if ($this->users->activeCount() === 0) {
            return AdminAccess::redirect('/admin/setup.php'); // premier compte à créer
        }
        $uid = (int) $this->scalar('uid');
        if (empty($this->session->get('ok')) || $uid <= 0) {
            return AdminAccess::redirect('/admin/login.php');
        }

        $now = $this->clock->now()->getTimestamp();
        $lastSeen = $this->session->get('last_seen');
        if ($lastSeen !== null && ($now - (int) $this->scalar('last_seen')) > self::IDLE_TIMEOUT) {
            $this->restart();
            $this->session->set('fl', ['Votre session a expiré après 2 heures d’inactivité. Veuillez vous reconnecter.', 'err']);

            return AdminAccess::redirect('/admin/login.php');
        }

        $user = $this->users->find($uid);
        $fingerprint = $user !== null ? $this->users->passwordFingerprint((string) ($user['password_hash'] ?? '')) : '';
        $known = $this->session->get('pwh');
        if ($user === null || empty($user['is_active']) || ($known !== null && !hash_equals((string) $this->scalar('pwh'), $fingerprint))) {
            $this->restart(); // compte supprimé ou désactivé, ou mot de passe changé depuis une autre session

            return AdminAccess::redirect('/admin/login.php');
        }

        $this->session->set('pwh', $fingerprint);
        $this->session->set('last_seen', $now);
        $regeneratedAt = $this->session->get('regen_at');
        if ($regeneratedAt === null || ($now - (int) $this->scalar('regen_at')) > self::REGENERATE_EVERY) {
            ($this->regenerateId)();
            $this->session->set('regen_at', $now);
        }

        return AdminAccess::granted($user);
    }

    private function restart(): void
    {
        $this->session->clear();
        ($this->regenerateId)();
    }

    private function scalar(string $key): string|int|float|bool
    {
        $value = $this->session->get($key);

        return is_scalar($value) ? $value : 0;
    }
}
