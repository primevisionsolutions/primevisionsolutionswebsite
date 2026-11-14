<?php

declare(strict_types=1);

namespace App\Newsletter;

use App\Infrastructure\Database\SchemaGuard;
use App\Infrastructure\Mail\Mailer;
use App\Infrastructure\Mail\Message;
use App\Support\Lang;
use App\Support\Text;
use Closure;
use PDO;
use Throwable;

/**
 * Abonnements à la newsletter avec double confirmation (RGPD), table newsletter_subscribers (MySQL).
 */
final class NewsletterSubscriptions
{
    public const SENT = 'sent';
    public const ALREADY = 'already';
    public const THROTTLED = 'throttled';
    public const MAIL_FAILED = 'mailfail';

    private ?bool $ready = null;

    /**
     * @param Closure(): bool $isConfigured base de données configurée
     * @param Closure(): PDO  $connection
     */
    public function __construct(
        private readonly Closure $isConfigured,
        private readonly Closure $connection,
        private readonly SchemaGuard $schema,
        private readonly Mailer $mailer,
        private readonly string $siteName,
        private readonly string $siteEmail,
        private readonly string $siteUrl,
        private readonly string $schemaSource,
    ) {
    }

    /** La table existe (créée au premier usage) et la base répond. */
    public function isReady(): bool
    {
        if ($this->ready !== null) {
            return $this->ready;
        }
        if (!($this->isConfigured)()) {
            return $this->ready = false;
        }
        if ($this->schema->isVerified('newsletter', $this->schemaSource)) {
            return $this->ready = true;
        }
        try {
            ($this->connection)()->exec("CREATE TABLE IF NOT EXISTS newsletter_subscribers (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      email VARCHAR(254) NOT NULL UNIQUE,
      token CHAR(48) NOT NULL UNIQUE,
      status ENUM('pending','confirmed','unsubscribed') NOT NULL DEFAULT 'pending',
      source VARCHAR(40) NOT NULL DEFAULT 'site',
      consent_at DATETIME NULL,
      confirmed_at DATETIME NULL,
      unsubscribed_at DATETIME NULL,
      last_sent_at DATETIME NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      INDEX idx_nl_status (status, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $this->schema->markVerified('newsletter', $this->schemaSource);

            return $this->ready = true;
        } catch (Throwable $e) {
            error_log('Newsletter : '.$e->getMessage());

            return $this->ready = false;
        }
    }

    /**
     * Enregistre une demande d'inscription et envoie le lien de confirmation.
     *
     * @return self::SENT|self::ALREADY|self::THROTTLED|self::MAIL_FAILED
     */
    public function subscribe(string $email, string $source, Lang $lang): string
    {
        $db = ($this->connection)();
        // Les inscriptions jamais confirmées sont supprimées après 7 jours.
        $db->exec("DELETE FROM newsletter_subscribers WHERE status = 'pending' AND created_at < (NOW() - INTERVAL 7 DAY)");
        $statement = $db->prepare('SELECT id, token, status, (last_sent_at IS NOT NULL AND last_sent_at > (NOW() - INTERVAL 10 MINUTE)) AS recent FROM newsletter_subscribers WHERE email = :e LIMIT 1');
        $statement->execute(['e' => $email]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            $token = bin2hex(random_bytes(24));
            try {
                $db->prepare("INSERT INTO newsletter_subscribers (email, token, status, source, consent_at, last_sent_at) VALUES (:e, :t, 'pending', :s, NOW(), NOW())")
                    ->execute(['e' => $email, 't' => $token, 's' => $source]);
            } catch (Throwable) {
                return self::THROTTLED; // doublon concurrent
            }
        } elseif ($row['status'] === 'confirmed') {
            return self::ALREADY;
        } elseif ($row['status'] === 'pending') {
            if ((int) $row['recent'] === 1) {
                return self::THROTTLED;
            }
            $token = (string) $row['token'];
            $db->prepare('UPDATE newsletter_subscribers SET last_sent_at = NOW() WHERE id = :i')->execute(['i' => $row['id']]);
        } else { // désinscrit : nouvelle demande, nouveau consentement
            $token = bin2hex(random_bytes(24));
            $db->prepare("UPDATE newsletter_subscribers SET token = :t, status = 'pending', source = :s, consent_at = NOW(), unsubscribed_at = NULL, confirmed_at = NULL, last_sent_at = NOW() WHERE id = :i")
                ->execute(['t' => $token, 's' => $source, 'i' => $row['id']]);
        }

        return $this->sendConfirmation($email, $token, $lang) ? self::SENT : self::MAIL_FAILED;
    }

    public function confirm(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
            return false;
        }
        $db = ($this->connection)();
        $update = $db->prepare("UPDATE newsletter_subscribers SET status = 'confirmed', confirmed_at = NOW() WHERE token = :t AND status = 'pending'");
        $update->execute(['t' => $token]);
        if ($update->rowCount() > 0) {
            return true;
        }
        $statement = $db->prepare('SELECT status FROM newsletter_subscribers WHERE token = :t LIMIT 1');
        $statement->execute(['t' => $token]);

        return $statement->fetchColumn() === 'confirmed'; // lien déjà utilisé
    }

    public function unsubscribe(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
            return false;
        }
        $db = ($this->connection)();
        $update = $db->prepare("UPDATE newsletter_subscribers SET status = 'unsubscribed', unsubscribed_at = NOW() WHERE token = :t AND status <> 'unsubscribed'");
        $update->execute(['t' => $token]);
        if ($update->rowCount() > 0) {
            return true;
        }
        $statement = $db->prepare('SELECT 1 FROM newsletter_subscribers WHERE token = :t LIMIT 1');
        $statement->execute(['t' => $token]);

        return (bool) $statement->fetchColumn();
    }

    private function sendConfirmation(string $email, string $token, Lang $lang): bool
    {
        $link = $this->siteUrl.'/newsletter?a=confirm&t='.$token.($lang->code !== 'fr' ? '&lang='.urlencode($lang->code) : '');
        $signature = '— '.$this->siteName."\n".$this->siteUrl."\n";
        [$subject, $body] = match ($lang->code) {
            'en' => ['Confirm your newsletter subscription', "Hello,\n\nYou requested to subscribe to the ".$this->siteName." newsletter.\n\n"
                ."Please click the link below to confirm your subscription:\n$link\n\n"
                ."If you did not initiate this request, simply ignore this email — you will not be subscribed.\n\n".$signature],
            'it' => ['Conferma la tua iscrizione alla newsletter', "Buongiorno,\n\nHai richiesto l’iscrizione alla newsletter di ".$this->siteName.".\n\n"
                ."Per confermare la tua iscrizione, clicca su questo link:\n$link\n\n"
                ."Se non hai effettuato tu questa richiesta, ignora semplicemente questo messaggio: non riceverai alcuna email.\n\n".$signature],
            default => ['Confirmez votre inscription à la newsletter', "Bonjour,\n\nVous avez demandé à recevoir la newsletter de ".$this->siteName.".\n\n"
                ."Pour confirmer votre inscription, cliquez sur ce lien :\n$link\n\n"
                ."Si vous n’êtes pas à l’origine de cette demande, ignorez simplement ce message : vous ne recevrez rien.\n\n".$signature],
        };

        $to = Text::headerSafe($email);
        if ($to === '' || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }
        $sent = $this->mailer->send(new Message($to, $subject, $body, $this->siteEmail, $this->siteName, $this->siteEmail));
        if (!$sent) {
            error_log('Newsletter : mail() a échoué.');
        }

        return $sent;
    }
}
