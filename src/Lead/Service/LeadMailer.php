<?php

declare(strict_types=1);

namespace App\Lead\Service;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Core\Log\Logger;
use App\Core\Mail\Mail;
use App\Core\Mail\MailerInterface;
use App\Core\View\ViewFactory;
use App\Lead\Entity\Lead;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use Throwable;

/**
 * Prépare et envoie l'e-mail de notification interne lors de la réception d'une demande.
 */
final class LeadMailer
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly ContentReaderInterface $content,
        private readonly SettingsInterface $settings,
        private readonly ViewFactory $views,
        private readonly Logger $logger,
        private readonly string $templatesDir,
    ) {
    }

    public function sendNotification(Lead $lead): bool
    {
        $recipient = trim((string) $this->settings->get(SettingKey::ContactEmail));
        if ($recipient === '') {
            $this->logger->error('Adresse de contact absente : notification de demande non envoyée.', ['lead_id' => $lead->id]);

            return false;
        }

        $subject = str_replace('{reference}', $lead->reference, $this->content->text('emails.demande.objet', 'fr'));
        $intro = $this->content->text('emails.demande.introduction', 'fr');
        $footer = $this->content->text('emails.demande.pied', 'fr');

        try {
            $htmlBody = $this->views->create(new Request('GET', '/'))->render('email/lead_notification', [
                'subject' => $subject,
                'intro' => $intro,
                'lead' => $lead,
                'footer' => $footer,
            ]);
            $textBody = $this->renderTextTemplate($intro, $lead, $footer);

            return $this->mailer->send(new Mail(
                to: $recipient,
                subject: $subject,
                htmlBody: $htmlBody,
                textBody: $textBody,
                replyTo: $lead->email,
                replyToName: $lead->name,
            ));
        } catch (Throwable $exception) {
            $this->logger->error('Échec d’envoi de notification de demande.', [
                'lead_id' => $lead->id,
                'class' => $exception::class,
            ]);

            return false;
        }
    }

    private function renderTextTemplate(string $intro, Lead $lead, string $footer): string
    {
        $path = rtrim($this->templatesDir, '/\\') . '/email/lead_notification.txt.php';
        $result = require $path;

        return is_string($result) ? $result : '';
    }
}
