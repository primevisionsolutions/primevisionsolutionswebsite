<?php

declare(strict_types=1);

namespace App\Contact;

use App\Infrastructure\Mail\Mailer;
use App\Infrastructure\Mail\Message;
use App\Leads\ContactRequest;
use App\Leads\ContactRequestRepository;
use App\Support\Text;
use Throwable;

/**
 * Traitement d'une demande de devis validée : enregistrement (consultable dans /admin) puis e-mail à l'agence.
 */
final class QuoteRequestService
{
    /**
     * @param array<string, mixed> $services catalogue des services (code => [libellé, …])
     */
    public function __construct(
        private readonly ContactRequestRepository $requests,
        private readonly Mailer $mailer,
        private readonly QuoteOptions $options,
        private readonly array $services,
        private readonly string $siteEmail,
    ) {}

    /**
     * @param array<string, string> $v valeurs validées par QuoteRequestForm
     */
    public function submit(array $v): QuoteSubmission
    {
        $entry = $this->services[$v['service']] ?? null;
        $service = is_array($entry) && isset($entry[0]) && is_scalar($entry[0]) ? (string) $entry[0] : 'Autre';
        $subject = 'Demande de devis : '.$service;
        $qualification = $this->qualification($v);

        $databaseOn = $this->requests->isAvailable();
        if ($databaseOn) {
            try {
                $this->requests->save(new ContactRequest(
                    $v['nom'],
                    $v['email'],
                    $v['tel'] ?: null,
                    $v['entreprise'] ?: null,
                    $subject,
                    $v['message']."\n\n---\n".implode("\n", $qualification),
                    $v['service'],
                ));
            } catch (Throwable $e) {
                error_log('Contact request DB insert failed: '.$e->getMessage());

                return new QuoteSubmission(QuoteSubmission::NOT_SAVED, $service, false);
            }
        }

        $replyTo = Text::headerSafe($v['email']);
        $body = "Nom : {$v['nom']}\nE-mail : {$replyTo}\nTéléphone : {$v['tel']}\nEntreprise : {$v['entreprise']}\nService : {$service}\n"
            .implode("\n", $qualification)."\n\n".$v['message'];
        $mailSent = $this->mailer->send(new Message($this->siteEmail, $subject, $body, $this->siteEmail, '', $replyTo));
        if (!$mailSent) {
            error_log('Contact request: mail() failed.');
        }

        return new QuoteSubmission(!$databaseOn && !$mailSent ? QuoteSubmission::NOT_SENT : QuoteSubmission::DONE, $service, $mailSent);
    }

    /**
     * Réponses de qualification, jointes au message.
     *
     * @param array<string, string> $v
     *
     * @return list<string>
     */
    private function qualification(array $v): array
    {
        $lines = [
            'Type de projet : '.$this->options->types[$v['type']],
            'Budget indicatif : '.$this->options->budgets[$v['budget']],
            'Délai souhaité : '.$this->options->delays[$v['delai']],
        ];
        if ($v['site'] !== '') {
            $lines[] = 'Site actuel : '.$v['site'];
        }
        if ($v['offre'] !== '') {
            $lines[] = 'Offre qui m’intéresse : '.$v['offre'];
        }

        return $lines;
    }
}
