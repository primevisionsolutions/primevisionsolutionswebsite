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
use App\Shared\Text\AdminTranslations;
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
        private readonly AdminTranslations $translations,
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

        try {
            return $this->mailer->send($this->buildMail($lead, $recipient));
        } catch (Throwable $exception) {
            $this->logger->error('Échec d’envoi de notification de demande.', [
                'lead_id' => $lead->id,
                'class' => $exception::class,
            ]);

            return false;
        }
    }

    private function buildMail(Lead $lead, string $recipient): Mail
    {
        $subject = str_replace('{reference}', $lead->reference, $this->content->text('emails.demande.objet', 'fr'));
        $intro = $this->content->text('emails.demande.introduction', 'fr');
        $footer = $this->content->text('emails.demande.pied', 'fr');
        $meta = $this->buildMetaLabels($lead);

        $htmlBody = $this->views->create(new Request('GET', '/'))->render('email/lead_notification', [
            'subject' => $subject,
            'intro' => $intro,
            'lead' => $lead,
            'meta' => $meta,
            'footer' => $footer,
        ]);

        return new Mail(
            to: $recipient,
            subject: $subject,
            htmlBody: $htmlBody,
            textBody: $this->renderTextTemplate($intro, $lead, $meta, $footer),
            replyTo: $lead->email,
            replyToName: $lead->name,
        );
    }

    /**
     * @return array{service: string, source: string, type: string, budget: string, delay: string, offer: string, site: string}
     */
    private function buildMetaLabels(Lead $lead): array
    {
        $service = $lead->serviceCode !== null
            ? $this->translations->get('admin.leads.service.' . $lead->serviceCode, [], $lead->serviceCode)
            : '';
        $typeCode = is_string($lead->details['type'] ?? null) ? $lead->details['type'] : '';
        $budgetCode = is_string($lead->details['budget'] ?? null) ? $lead->details['budget'] : '';
        $delayCode = is_string($lead->details['delai'] ?? null) ? $lead->details['delai'] : '';

        return [
            'service' => $service,
            'source' => $this->translations->get('admin.leads.source.' . $lead->source->value, [], $lead->source->value),
            'type' => $typeCode !== '' ? $this->translations->get('admin.leads.type.' . $typeCode, [], '') : '',
            'budget' => $budgetCode !== '' ? $this->translations->get('admin.leads.budget.' . $budgetCode, [], '') : '',
            'delay' => $delayCode !== '' ? $this->translations->get('admin.leads.delay.' . $delayCode, [], '') : '',
            'offer' => is_string($lead->details['offre'] ?? null) ? $lead->details['offre'] : '',
            'site' => is_string($lead->details['site'] ?? null) ? $lead->details['site'] : '',
        ];
    }

    /**
     * @param array{service: string, source: string, type: string, budget: string, delay: string, offer: string, site: string} $meta
     */
    private function renderTextTemplate(string $intro, Lead $lead, array $meta, string $footer): string
    {
        $path = rtrim($this->templatesDir, '/\\') . '/email/lead_notification.txt.php';
        $result = require $path;

        return is_string($result) ? $result : '';
    }
}
