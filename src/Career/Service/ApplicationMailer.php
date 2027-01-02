<?php

declare(strict_types=1);

namespace App\Career\Service;

use App\Career\Entity\JobApplication;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Config\Config;
use App\Core\Http\Request;
use App\Core\Log\Logger;
use App\Core\Mail\Mail;
use App\Core\Mail\MailerInterface;
use App\Core\View\ViewFactory;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use Throwable;

/**
 * Envoie les notifications internes et la confirmation candidat d'une candidature, sans pièce jointe.
 */
final class ApplicationMailer
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly ContentReaderInterface $content,
        private readonly SettingsInterface $settings,
        private readonly ViewFactory $views,
        private readonly Config $config,
        private readonly Logger $logger,
        private readonly string $templatesDir,
    ) {
    }

    public function sendTeamNotification(JobApplication $application): bool
    {
        $recipient = trim((string) $this->settings->get(SettingKey::ContactEmail));
        if ($recipient === '') {
            $this->logger->error('Adresse de contact absente : notification de candidature non envoyée.', ['application_id' => $application->id]);

            return false;
        }

        try {
            return $this->mailer->send($this->buildTeamMail($application, $recipient));
        } catch (Throwable $exception) {
            $this->logger->error('Échec d’envoi de notification de candidature.', [
                'application_id' => $application->id,
                'class' => $exception::class,
            ]);

            return false;
        }
    }

    public function sendCandidateConfirmation(JobApplication $application, string $locale = 'fr'): bool
    {
        $replyTo = trim((string) $this->settings->get(SettingKey::ContactEmail));
        try {
            return $this->mailer->send($this->buildCandidateMail($application, $replyTo, $locale));
        } catch (Throwable $exception) {
            $this->logger->error('Échec d’envoi de confirmation de candidature.', [
                'application_id' => $application->id,
                'class' => $exception::class,
            ]);

            return false;
        }
    }

    private function buildTeamMail(JobApplication $application, string $recipient): Mail
    {
        $subject = $this->sanitizeHeader(str_replace('{reference}', $application->reference, $this->content->text('emails.candidature_equipe.objet', 'fr')));
        $intro = $this->content->text('emails.candidature_equipe.introduction', 'fr');
        $cvNote = $this->content->text('emails.candidature_equipe.cv_note', 'fr');
        $footer = $this->content->text('emails.candidature_equipe.pied', 'fr');
        $adminUrl = rtrim($this->config->string('url', 'http://localhost'), '/') . '/admin/candidatures/' . $application->id;
        $civilityLabel = $application->civility === 'mme' ? 'Mme' : ($application->civility === 'm' ? 'M.' : '');
        $fullName = $this->sanitizeHeader(trim($application->firstName . ' ' . $application->lastName));

        $htmlBody = $this->views->create(new Request('GET', '/'))->render('email/application_team', [
            'subject' => $subject,
            'intro' => $intro,
            'application' => $application,
            'civilityLabel' => $civilityLabel,
            'cvNote' => $cvNote,
            'adminUrl' => $adminUrl,
            'footer' => $footer,
        ]);

        return new Mail(
            to: $this->sanitizeHeader($recipient),
            subject: $subject,
            htmlBody: $htmlBody,
            textBody: $this->renderText('application_team', compact('intro', 'application', 'civilityLabel', 'cvNote', 'adminUrl', 'footer')),
            replyTo: $this->sanitizeHeader($application->email),
            replyToName: $fullName,
        );
    }

    private function buildCandidateMail(JobApplication $application, string $replyTo, string $locale = 'fr'): Mail
    {
        $lang = strtolower(trim($locale)) !== '' ? strtolower(trim($locale)) : 'fr';
        $subject = $this->sanitizeHeader(str_replace('{reference}', $application->reference, $this->content->text('emails.candidature_candidat.objet', $lang)));
        $body = str_replace(
            ['{prenom}', '{poste}', '{reference}'],
            [$application->firstName, $application->offerTitle, $application->reference],
            $this->content->text('emails.candidature_candidat.corps', $lang),
        );
        $footer = $this->content->text('emails.candidature_candidat.pied', $lang);

        $htmlBody = $this->views->create(new Request('GET', '/'))->render('email/application_candidate', [
            'lang' => $lang,
            'subject' => $subject,
            'body' => $body,
            'footer' => $footer,
        ]);

        return new Mail(
            to: $this->sanitizeHeader($application->email),
            subject: $subject,
            htmlBody: $htmlBody,
            textBody: $this->renderText('application_candidate', compact('body', 'footer')),
            replyTo: $replyTo !== '' ? $this->sanitizeHeader($replyTo) : null,
            replyToName: $replyTo !== '' ? 'Prime Vision Solutions' : null,
        );
    }

    /**
     * @param array<string, mixed> $vars
     */
    private function renderText(string $template, array $vars): string
    {
        $path = rtrim($this->templatesDir, '/\\') . '/email/' . $template . '.txt.php';
        $result = (static function (string $file, array $data): mixed {
            extract($data, EXTR_SKIP);

            return require $file;
        })($path, $vars);

        return is_string($result) ? $result : '';
    }

    private function sanitizeHeader(string $value): string
    {
        return trim((string) preg_replace('/[\r\n]+/', ' ', $value));
    }
}
