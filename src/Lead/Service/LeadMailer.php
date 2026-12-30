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
    /**
     * @param array<string, string> $labels
     */
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly ContentReaderInterface $content,
        private readonly SettingsInterface $settings,
        private readonly ViewFactory $views,
        private readonly Logger $logger,
        private readonly string $templatesDir,
        private readonly array $labels = [],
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
        $meta = $this->buildMetaLabels($lead);

        try {
            $htmlBody = $this->views->create(new Request('GET', '/'))->render('email/lead_notification', [
                'subject' => $subject,
                'intro' => $intro,
                'lead' => $lead,
                'meta' => $meta,
                'footer' => $footer,
            ]);
            $textBody = $this->renderTextTemplate($intro, $lead, $meta, $footer);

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

    /**
     * @return array{service: string, source: string, type: string, budget: string, delay: string}
     */
    private function buildMetaLabels(Lead $lead): array
    {
        $service = $lead->serviceCode !== null
            ? ($this->labels['admin.leads.service.' . $lead->serviceCode] ?? $lead->serviceCode)
            : '';
        $source = $this->labels['admin.leads.source.' . $lead->source->value] ?? $lead->source->value;
        $typeCode = is_string($lead->details['type'] ?? null) ? $lead->details['type'] : '';
        $budgetCode = is_string($lead->details['budget'] ?? null) ? $lead->details['budget'] : '';
        $delayCode = is_string($lead->details['delai'] ?? null) ? $lead->details['delai'] : '';

        return [
            'service' => $service,
            'source' => $source,
            'type' => $typeCode !== '' ? ($this->labels['admin.leads.type.' . $typeCode] ?? '') : '',
            'budget' => $budgetCode !== '' ? ($this->labels['admin.leads.budget.' . $budgetCode] ?? '') : '',
            'delay' => $delayCode !== '' ? ($this->labels['admin.leads.delay.' . $delayCode] ?? '') : '',
        ];
    }

    /**
     * @param array{service: string, source: string, type: string, budget: string, delay: string} $meta
     */
    private function renderTextTemplate(string $intro, Lead $lead, array $meta, string $footer): string
    {
        $path = rtrim($this->templatesDir, '/\\') . '/email/lead_notification.txt.php';
        $result = require $path;

        return is_string($result) ? $result : '';
    }
}
