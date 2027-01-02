<?php

declare(strict_types=1);

namespace App\Core\Mail;

use App\Core\Log\Logger;
use Closure;
use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Envoie les courriers électroniques via SMTP en s'appuyant sur PHPMailer.
 */
final class SmtpMailer implements MailerInterface
{
    /** Fabrique du transport, remplaçable pour vérifier le message sans serveur SMTP. */
    private readonly Closure $createTransport;

    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly string $username,
        private readonly string $password,
        private readonly string $fromAddress,
        private readonly string $fromName,
        private readonly Logger $logger,
        ?callable $createTransport = null,
    ) {
        $this->createTransport = Closure::fromCallable($createTransport ?? static fn (): PHPMailer => new PHPMailer(true));
    }

    public function send(Mail $mail): bool
    {
        if ($this->host === '' || $this->fromAddress === '') {
            $this->logger->error('Configuration SMTP incomplète : envoi annulé.');

            return false;
        }

        $mailer = ($this->createTransport)();
        try {
            $this->configureTransport($mailer);
            $mailer->setFrom($this->cleanHeader($this->fromAddress), $this->cleanHeader($this->fromName));
            $mailer->addAddress($this->cleanHeader($mail->to), $this->cleanHeader($mail->toName ?? ''));
            if ($mail->replyTo !== null && $mail->replyTo !== '') {
                $mailer->addReplyTo($this->cleanHeader($mail->replyTo), $this->cleanHeader($mail->replyToName ?? ''));
            }
            $mailer->Subject = $this->cleanHeader($mail->subject);
            $mailer->isHTML(true);
            $mailer->Body = $mail->htmlBody;
            $mailer->AltBody = $mail->textBody;
            $mailer->send();

            return true;
        } catch (MailerException $exception) {
            $this->logger->error('Échec d\'envoi SMTP.', ['code' => $exception->getCode()]);

            return false;
        }
    }

    private function configureTransport(PHPMailer $mailer): void
    {
        $mailer->isSMTP();
        $mailer->CharSet = PHPMailer::CHARSET_UTF8;
        $mailer->Host = $this->host;
        $mailer->Port = $this->port;
        $mailer->SMTPAuth = $this->username !== '';
        $mailer->Username = $this->username;
        $mailer->Password = $this->password;
        $mailer->SMTPSecure = $this->port === 465
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mailer->Timeout = 10;
    }

    private function cleanHeader(string $value): string
    {
        return trim((string) preg_replace('/[\r\n\x00-\x1F\x7F]+/', '', $value));
    }
}
