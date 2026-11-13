<?php

declare(strict_types=1);

namespace App\Leads\Form;

use App\Http\Response;
use App\Leads\ContactRequest;
use App\Leads\ContactRequestRepository;
use App\Leads\LeadContext;
use App\Leads\LeadForm;
use App\Leads\LeadNotifier;
use App\Leads\LeadPolicy;
use App\Support\Lang;
use App\Support\Text;
use Throwable;

/**
 * Demande de rendez-vous envoyée depuis l'assistant (chatbot) présent sur toutes les pages.
 */
final class ChatbotLeadForm implements LeadForm
{
    /**
     * @param array<string, array{0:string, 1:string}> $services code => [nom, description] (catalogue localisé)
     * @param array<string, array{0:string, 1:list<array<int, mixed>>}> $tarifs code => [unité, offres]
     */
    public function __construct(
        private readonly ContactRequestRepository $requests,
        private readonly LeadNotifier $notifier,
        private readonly array $services,
        private readonly array $tarifs,
    ) {
    }

    public function policy(): LeadPolicy
    {
        return new LeadPolicy(
            csrfKey: 'pvs_chat_csrf',
            historyKey: 'pvs_chat_submits',
            maxPerSession: 4,
            rateLimitKey: 'chatbot-lead',
            maxPerIp: 8,
            maxBodyBytes: 32768,
            maxJsonDepth: 20,
            invalidPayload: ['fr' => 'La demande est illisible. Réessayez.', 'en' => 'Unreadable request. Please try again.', 'it' => 'Richiesta non leggibile. Riprova.'],
            sessionExpired: ['fr' => 'Votre session a expiré. Rechargez la page puis réessayez.', 'en' => 'Your session has expired. Reload the page and try again.', 'it' => 'La sessione è scaduta. Ricarica la pagina e riprova.'],
            honeypot: ['fr' => 'Merci.', 'en' => 'Thank you.', 'it' => 'Grazie.'],
            tooManyRequests: ['fr' => 'Trop de demandes ont été envoyées. Réessayez dans un moment.', 'en' => 'Too many requests submitted. Please try again shortly.', 'it' => 'Troppe richieste inviate. Riprova tra qualche istante.'],
        );
    }

    public function language(array $input, Lang $pageLang): Lang
    {
        return $pageLang;
    }

    public function handle(array $input, LeadContext $ctx): Response
    {
        $name = Text::line($input['name'] ?? '');
        $phone = Text::line($input['phone'] ?? '');
        $email = trim(is_scalar($input['email'] ?? null) ? (string) $input['email'] : '');
        $serviceCode = trim(is_scalar($input['service'] ?? null) ? (string) $input['service'] : '');
        if ($serviceCode === '' || (!isset($this->services[$serviceCode]) && $serviceCode !== 'autre')) {
            $serviceCode = 'autre';
        }
        $context = trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', ' ', is_scalar($input['context'] ?? null) ? (string) $input['context'] : ''));
        if (mb_strlen($context) > 800) {
            $context = mb_substr($context, 0, 800).'…';
        }

        if ($name === '' || mb_strlen($name) > 190) {
            return $this->error($ctx, 'Veuillez renseigner votre nom et prénom.', 'Please enter your full name.', 'Inserisci il tuo nome e cognome.');
        }
        if ($phone === '' || mb_strlen($phone) > 50) {
            return $this->error($ctx, 'Veuillez renseigner un numéro de téléphone valide.', 'Please enter a valid phone number.', 'Inserisci un numero di telefono valido.');
        }
        if (!Text::isEmail($email)) {
            return $this->error($ctx, 'Veuillez saisir une adresse e-mail valide.', 'Please enter a valid email address.', 'Inserisci un indirizzo email valido.');
        }
        if (empty($input['consent'])) {
            return $this->error($ctx, 'Votre accord est nécessaire pour traiter votre demande.', 'Your consent is required to process your request.', 'Il tuo consenso è necessario per elaborare la richiesta.');
        }
        if (!$this->requests->isAvailable()) {
            return $ctx->reply(503, ['ok' => false, 'message' => $ctx->t(
                'La base de données n’est pas encore configurée. Vous pouvez nous écrire à '.$ctx->recipient.'.',
                'Database is temporarily unavailable. You can email us at '.$ctx->recipient.'.',
                'Il database è temporaneamente non disponibile. Puoi scriverci a '.$ctx->recipient.'.',
            )]);
        }

        $serviceName = isset($this->services[$serviceCode]) ? (string) $this->services[$serviceCode][0] : 'Projet sur mesure / Conseil général';
        $summary = $this->summary($serviceCode, $serviceName, $context);
        $subject = 'Rendez-vous demandé : '.$serviceName;

        try {
            $this->requests->save(new ContactRequest($name, $email, $phone, null, $subject, $summary, $serviceCode));
        } catch (Throwable $e) {
            error_log('PVS chatbot lead DB insert failed: '.$e->getMessage());

            return $ctx->reply(500, ['ok' => false, 'message' => $ctx->t(
                'Votre demande n’a pas pu être enregistrée. Réessayez ou écrivez-nous à '.$ctx->recipient.'.',
                'Your request could not be saved. Please try again or email us at '.$ctx->recipient.'.',
                'Impossibile salvare la richiesta. Riprova oppure scrivici a '.$ctx->recipient.'.',
            )]);
        }

        $line = static fn (string $s): string => str_replace(["\r", "\n"], ' ', $s);
        $body = "Nouvelle demande de rendez-vous via l’assistant Prime Vision Solutions\n\n"
            .'Nom et prénom : '.$line($name)."\n"
            .'Téléphone : '.$line($phone)."\n"
            .'E-mail : '.$line($email)."\n"
            .'Service : '.$line($serviceName)."\n\n"
            .$summary."\n\nConsentement donné le : ".$ctx->now->format('Y-m-d H:i:s');
        $mailSent = $this->notifier->notify($ctx->recipient, $subject, $body, $email);
        if (!$mailSent) {
            error_log('PVS chatbot: lead saved in database but mail() failed.');
        }

        $nextCsrf = $ctx->recordSubmission(rotateCsrf: true);

        return $ctx->reply(200, [
            'ok' => true,
            'mail_sent' => $mailSent,
            'next_csrf' => $nextCsrf,
            'message' => $ctx->t(
                $mailSent
                    ? 'Merci ! Votre demande est bien enregistrée. Un expert Prime Vision Solutions vous recontactera très vite.'
                    : 'Merci ! Votre demande a bien été enregistrée dans notre espace. Notre équipe vous recontactera très vite.',
                'Thank you! Your request has been saved. A Prime Vision Solutions specialist will get back to you very soon.',
                'Grazie! La tua richiesta è stata salvata. Uno specialista Prime Vision Solutions ti ricontatterà molto presto.',
            ),
        ]);
    }

    private function summary(string $serviceCode, string $serviceName, string $context): string
    {
        $offers = [];
        foreach ($this->tarifs[$serviceCode][1] ?? [] as $offer) {
            if (isset($offer[0], $offer[1])) {
                $offers[] = (string) $offer[0].' : à partir de '.number_format((float) $offer[1], 0, ',', ' ').' € HT'.(string) ($this->tarifs[$serviceCode][0] ?? '');
            }
        }
        $summary = "Demande de rendez-vous via l’assistant hybride (Guidé + IA) du site.\nService concerné : {$serviceName}";
        if ($offers !== []) {
            $summary .= "\nOffres indicatives : ".implode(' ; ', $offers);
        }
        if ($context !== '') {
            $summary .= "\nQuestions / contexte de la conversation :\n".$context;
        }

        return $summary."\nLe visiteur souhaite être recontacté par un expert.";
    }

    /** Erreur de validation (le chatbot n'indique pas le champ concerné). */
    private function error(LeadContext $ctx, string $fr, string $en, string $it): Response
    {
        return $ctx->reply(422, ['ok' => false, 'message' => $ctx->t($fr, $en, $it)]);
    }
}
