<?php

declare(strict_types=1);

namespace App\Newsletter\Service;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Core\Log\Logger;
use App\Core\Mail\Mail;
use App\Core\Mail\MailerInterface;
use App\Core\View\ViewFactory;
use Throwable;

/**
 * Envoie l'e-mail de confirmation de newsletter avec un lien à jeton unique.
 */
final class NewsletterMailer
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly ContentReaderInterface $content,
        private readonly ViewFactory $views,
        private readonly Logger $logger,
        private readonly string $appUrl,
        private readonly string $templatesDir,
    ) {
    }

    public function sendConfirmation(int $subscriberId, string $email, string $rawToken, string $locale = 'fr'): bool
    {
        $lang = strtolower(trim($locale)) !== '' ? strtolower(trim($locale)) : 'fr';
        $link = rtrim($this->appUrl, '/') . '/newsletter?a=confirm&t=' . rawurlencode($rawToken);
        if ($lang !== 'fr') {
            $link .= '&lang=' . rawurlencode($lang);
        }
        $subject = $this->content->text('emails.newsletter.objet', $lang);
        $bodyTemplate = $this->content->text('emails.newsletter.corps', $lang);
        $body = str_replace('{lien}', $link, $bodyTemplate);

        try {
            $htmlBody = $this->views->create(new Request('GET', '/'))->render('email/newsletter_confirm', [
                'lang' => $lang,
                'subject' => $subject,
                'body' => $body,
            ]);
            $textBody = $this->renderTextTemplate($body);

            return $this->mailer->send(new Mail(
                to: $email,
                subject: $subject,
                htmlBody: $htmlBody,
                textBody: $textBody,
            ));
        } catch (Throwable $exception) {
            $this->logger->error('Échec d’envoi de confirmation newsletter.', [
                'subscriber_id' => $subscriberId,
                'class' => $exception::class,
            ]);

            return false;
        }
    }

    private function renderTextTemplate(string $body): string
    {
        $path = rtrim($this->templatesDir, '/\\') . '/email/newsletter_confirm.txt.php';
        $result = require $path;

        return is_string($result) ? $result : $body;
    }
}
