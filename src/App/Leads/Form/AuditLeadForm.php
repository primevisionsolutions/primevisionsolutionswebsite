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
use Throwable;

/**
 * Demande d'analyse experte envoyée après un audit gratuit (/audit-gratuit).
 * Le rapport joint doit porter une signature valide (il a été produit par notre serveur).
 */
final class AuditLeadForm implements LeadForm
{
    private const SERVICE_CODES = ['web', 'app', 'shop', 'mobile', 'ai', 'data', 'ux', 'maint', 'autre'];

    public function __construct(
        private readonly ContactRequestRepository $requests,
        private readonly LeadNotifier $notifier,
        private readonly string $auditLibrary,
    ) {}

    public function policy(): LeadPolicy
    {
        return new LeadPolicy(
            csrfKey: 'pvs_audit_csrf',
            historyKey: 'pvs_audit_leads',
            maxPerSession: 6,
            rateLimitKey: 'audit-lead',
            maxPerIp: 8,
            maxBodyBytes: 262144,
            maxJsonDepth: 24,
            invalidPayload: ['fr' => 'Données invalides.', 'en' => 'Invalid payload.', 'it' => 'Dati non validi.'],
            sessionExpired: ['fr' => 'Session expirée. Rechargez la page puis réessayez.', 'en' => 'Session expired. Reload the page and try again.', 'it' => 'Sessione scaduta. Ricarica la pagina e riprova.'],
            honeypot: ['fr' => 'Merci, votre diagnostic a bien été transmis.', 'en' => 'Thank you, your audit report has been sent.', 'it' => 'Grazie, il tuo report di audit è stato inviato.'],
            tooManyRequests: ['fr' => 'Trop de demandes envoyées récemment. Patientez quelques minutes.', 'en' => 'Too many requests sent recently. Please wait a few minutes.', 'it' => 'Troppe richieste inviate di recente. Attendi qualche minuto.'],
        );
    }

    /** La langue du rapport d'audit, si elle est connue, prime sur celle de la page. */
    public function language(array $input, Lang $pageLang): Lang
    {
        $reportLang = is_array($input['report'] ?? null) ? ($input['report']['lang'] ?? null) : null;

        return is_string($reportLang) && in_array($reportLang, Lang::SUPPORTED, true) ? Lang::from($reportLang) : $pageLang;
    }

    public function handle(array $input, LeadContext $ctx): Response
    {
        require_once $this->auditLibrary;

        $report = is_array($input['report'] ?? null) ? $input['report'] : null;
        $signature = is_scalar($input['sig'] ?? null) ? (string) $input['sig'] : '';
        if ($report === null || !\App\Audit\AuditEngine::verify($report, $signature)) {
            return $ctx->reply(403, ['ok' => false, 'message' => $ctx->t('Rapport d’audit expiré. Veuillez relancer l’analyse.', 'Audit report expired. Please run the scan again.', 'Report di audit scaduto. Riavvia l’analisi.')]);
        }

        $fields = ContactFields::fromInput($input);
        $error = $fields->validate($ctx, [
            'name' => ['Veuillez renseigner votre nom et prénom.', 'Please enter your full name.', 'Inserisci il tuo nome e cognome.'],
            'email' => ['Veuillez saisir une adresse e-mail valide.', 'Please enter a valid email address.', 'Inserisci un indirizzo e-mail valido.'],
            'phone' => ['Numéro de téléphone invalide.', 'Invalid phone number.', 'Numero di telefono non valido.'],
            'consent' => ['Veuillez accepter d’être recontacté au sujet de votre audit.', 'Please agree to be contacted regarding your audit.', 'Accetta di essere ricontattato in merito al tuo audit.'],
        ], checkCompany: false);
        if ($error !== null) {
            return $error;
        }

        $ref = (string) ($report['ref'] ?? ('AUD-'.$ctx->now->format('Ymd')));
        $host = (string) ($report['host'] ?? 'site');
        $score = (int) ($report['score'] ?? 0);
        $summary = \App\Audit\AuditEngine::textSummary($report, $fields->note);
        $subject = sprintf('Audit Web (%s) — %s (%d/100)', $ref, $host, $score);
        $serviceCode = (string) ($report['recommendations'][0]['service_key'] ?? 'web');
        if (!in_array($serviceCode, self::SERVICE_CODES, true)) {
            $serviceCode = 'web';
        }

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
                    $serviceCode,
                ));
                $storedInDb = true;
            } catch (Throwable $e) {
                error_log('PVS audit lead DB insert failed: '.$e->getMessage());

                return $ctx->reply(500, ['ok' => false, 'message' => $ctx->t(
                    'Impossible d’enregistrer votre demande pour le moment. Vous pouvez télécharger votre rapport PDF ci-dessus.',
                    'Could not save your request right now. You can download your PDF report above.',
                    'Impossibile salvare la richiesta al momento. Puoi scaricare il tuo report PDF qui sopra.',
                )]);
            }
        }

        $body = LeadNotifier::standardBody(
            'Nouvelle demande d’analyse expert issue de l’Outil d’Audit Gratuit Prime Vision Solutions',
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
                'Envoi indisponible hors-ligne sans base MySQL active. Votre rapport PDF reste téléchargeable immédiatement.',
                'Submission unavailable offline without an active database. Your PDF report remains downloadable immediately.',
                'Invio non disponibile offline senza database MySQL attivo. Il tuo report PDF resta scaricabile immediatamente.',
            )]);
        }

        $ctx->recordSubmission(rotateCsrf: false);

        return $ctx->reply(200, [
            'ok' => true,
            'ref' => $ref,
            'stored_db' => $storedInDb,
            'mail_sent' => $mailSent,
            'message' => $ctx->t(
                'Votre diagnostic ('.$ref.') a bien été transmis ! Un expert Prime Vision Solutions vous recontactera sous 24 h ouvrées avec votre plan d’action chiffré.',
                'Your audit diagnosis ('.$ref.') has been sent! A Prime Vision Solutions specialist will reply within 24 business hours with your costed action plan.',
                'La tua diagnosi ('.$ref.') è stata inviata! Uno specialista Prime Vision Solutions ti ricontatterà entro 24 ore lavorative con il piano d’azione quotato.',
            ),
        ]);
    }
}
