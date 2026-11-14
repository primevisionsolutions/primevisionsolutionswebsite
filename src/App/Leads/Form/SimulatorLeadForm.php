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
 * Demande de devis issue du simulateur de budget (/simulateur).
 */
final class SimulatorLeadForm implements LeadForm
{
    /**
     * @param array<string, mixed> $services
     * @param array<string, mixed> $tarifs
     * @param array<string, string> $slugs
     */
    public function __construct(
        private readonly ContactRequestRepository $requests,
        private readonly LeadNotifier $notifier,
        private readonly array $services,
        private readonly array $tarifs,
        private readonly array $slugs,
        private readonly string $simulatorLibrary,
    ) {}

    public function policy(): LeadPolicy
    {
        return new LeadPolicy(
            csrfKey: 'pvs_sim_csrf',
            historyKey: 'pvs_sim_submits',
            maxPerSession: 6,
            rateLimitKey: 'simulateur-lead',
            maxPerIp: 8,
            maxBodyBytes: 65536,
            maxJsonDepth: 20,
            invalidPayload: ['fr' => 'Données de simulation invalides.', 'en' => 'Invalid estimate payload.', 'it' => 'Dati di simulazione non validi.'],
            sessionExpired: ['fr' => 'Votre session a expiré. Rechargez la page puis réessayez.', 'en' => 'Your session has expired. Reload the page and try again.', 'it' => 'La sessione è scaduta. Ricarica la pagina e riprova.'],
            honeypot: ['fr' => 'Merci, votre estimation a bien été transmise.', 'en' => 'Thank you, your estimate has been submitted.', 'it' => 'Grazie, la tua stima è stata inviata.'],
            tooManyRequests: ['fr' => 'Trop de demandes ont été envoyées récemment. Réessayez dans quelques minutes.', 'en' => 'Too many requests sent recently. Please try again in a few minutes.', 'it' => 'Troppe richieste inviate di recente. Riprova tra qualche minuto.'],
        );
    }

    public function language(array $input, Lang $pageLang): Lang
    {
        return $pageLang;
    }

    public function handle(array $input, LeadContext $ctx): Response
    {
        $fields = ContactFields::fromInput($input);
        $error = $fields->validate($ctx, [
            'name' => ['Veuillez indiquer votre nom et prénom.', 'Please enter your full name.', 'Inserisci nome e cognome.'],
            'email' => ['Veuillez saisir une adresse e-mail professionnelle valide.', 'Please enter a valid work email address.', 'Inserisci un indirizzo e-mail aziendale valido.'],
            'phone' => ['Veuillez saisir un numéro de téléphone valide.', 'Please enter a valid phone number.', 'Inserisci un numero di telefono valido.'],
            'company' => ['Le nom de l’entreprise est trop long (190 caractères max).', 'Company name is too long (190 characters max).', 'Il nome dell’azienda è troppo lungo (max 190 caratteri).'],
            'consent' => ['Veuillez accepter d’être recontacté pour recevoir votre devis définitif.', 'Please agree to be contacted to receive your exact quote.', 'Accetta di essere ricontattato per ricevere il preventivo definitivo.'],
        ], checkCompany: true);
        if ($error !== null) {
            return $error;
        }

        require_once $this->simulatorLibrary;
        $config = is_array($input['config'] ?? null) ? $input['config'] : [];
        $calc = \App\Simulator\Pricing::compute($config, $this->services, $this->tarifs, $this->slugs);

        $rawRef = Text::line($input['ref'] ?? '');
        $ref = preg_match('/^EST-\d{8}-[A-Z0-9]{4}$/', $rawRef)
            ? $rawRef
            : 'EST-'.$ctx->now->format('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

        $summary = \App\Simulator\Pricing::textSummary($calc, $ref, $fields->note);
        $subject = 'Estimation simulateur ('.$ref.') : '.$calc['service_label'];

        $storedInDb = false;
        $dbOn = $this->requests->isAvailable();
        if ($dbOn) {
            try {
                $this->requests->save(new ContactRequest(
                    $fields->name,
                    $fields->email,
                    $fields->phoneOrNull(),
                    $fields->companyOrNull(),
                    $subject,
                    $summary,
                    (string) $calc['service_code'],
                ));
                $storedInDb = true;
            } catch (Throwable $e) {
                error_log('PVS simulator lead DB insert failed: '.$e->getMessage());

                return $ctx->reply(500, ['ok' => false, 'message' => $ctx->t(
                    'Impossible d’enregistrer votre estimation pour le moment. Vous pouvez télécharger votre PDF ou nous écrire à '.$ctx->recipient.'.',
                    'Could not save your estimate right now. You can download your PDF or email us at '.$ctx->recipient.'.',
                    'Impossibile salvare la stima in questo momento. Puoi scaricare il PDF o scriverci a '.$ctx->recipient.'.',
                )]);
            }
        }

        $body = LeadNotifier::standardBody(
            'Nouvelle demande de devis issue du Simulateur de budget Prime Vision Solutions',
            $fields->name,
            $fields->company,
            $fields->email,
            $fields->phone,
            $summary,
            $ctx->now,
        );
        $mailSent = $this->notifier->notify($ctx->recipient, $subject, $body, $fields->email);

        if (!$dbOn && !$mailSent) {
            return $ctx->reply(503, ['ok' => false, 'message' => $ctx->t(
                'Envoi indisponible en environnement hors-ligne sans base configurée. Votre devis PDF reste téléchargeable immédiatement ci-dessous.',
                'Submission unavailable in offline mode without a configured database. Your PDF estimate remains downloadable right below.',
                'Invio non disponibile in modalità offline senza database configurato. Il preventivo PDF resta scaricabile subito qui sotto.',
            )]);
        }

        $nextCsrf = $ctx->recordSubmission(rotateCsrf: true);

        return $ctx->reply(200, [
            'ok' => true,
            'ref' => $ref,
            'stored_db' => $storedInDb,
            'mail_sent' => $mailSent,
            'next_csrf' => $nextCsrf,
            'message' => $ctx->t(
                'Votre configuration ('.$ref.') a bien été transmise à notre équipe ! Un expert Prime Vision Solutions vous recontactera sous 24 h ouvrées avec votre devis définitif.',
                'Your configuration ('.$ref.') has been sent to our team! A Prime Vision Solutions specialist will reply within 24 business hours with your exact fixed-price quote.',
                'La tua configurazione ('.$ref.') è stata inviata al nostro team! Uno specialista Prime Vision Solutions ti risponderà entro 24 ore lavorative con il preventivo definitivo.',
            ),
        ]);
    }
}
