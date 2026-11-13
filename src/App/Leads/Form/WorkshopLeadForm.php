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
 * Demande issue des outils interactifs (« ateliers ») : démo de chatbot métier, configurateur de style,
 * simulateur d'application mobile. Chaque outil fournit sa propre synthèse (méthodes brief*).
 */
final class WorkshopLeadForm implements LeadForm
{
    private const SOURCES = ['demo_ia', 'style_config', 'mobile_sim'];

    public function __construct(
        private readonly ContactRequestRepository $requests,
        private readonly LeadNotifier $notifier,
    ) {
    }

    public function policy(): LeadPolicy
    {
        return new LeadPolicy(
            csrfKey: 'pvs_atelier_csrf',
            historyKey: 'pvs_atelier_leads',
            maxPerSession: 8,
            rateLimitKey: 'atelier-lead',
            maxPerIp: 10,
            maxBodyBytes: 65536,
            maxJsonDepth: 20,
            invalidPayload: ['fr' => 'Données invalides.', 'en' => 'Invalid payload.', 'it' => 'Dati non validi.'],
            sessionExpired: ['fr' => 'Votre session a expiré. Rechargez la page puis réessayez.', 'en' => 'Your session has expired. Reload the page and try again.', 'it' => 'La sessione è scaduta. Ricarica la pagina e riprova.'],
            honeypot: ['fr' => 'Merci, votre demande a bien été enregistrée.', 'en' => 'Thank you, your inquiry has been recorded.', 'it' => 'Grazie, la tua richiesta è stata registrata.'],
            tooManyRequests: ['fr' => 'Trop de demandes envoyées récemment. Patientez quelques minutes.', 'en' => 'Too many requests sent recently. Please wait a few minutes.', 'it' => 'Troppe richieste inviate di recente. Attendi qualche minuto.'],
        );
    }

    public function language(array $input, Lang $pageLang): Lang
    {
        $requested = $input['lang'] ?? null;

        return is_string($requested) && in_array($requested, Lang::SUPPORTED, true) ? Lang::from($requested) : $pageLang;
    }

    public function handle(array $input, LeadContext $ctx): Response
    {
        $source = Text::line($input['source'] ?? '');
        $fields = ContactFields::fromInput($input);

        if (!in_array($source, self::SOURCES, true)) {
            return $ctx->reply(400, ['ok' => false, 'message' => $ctx->t('Source d’outil inconnue.', 'Unknown tool source.', 'Sorgente strumento sconosciuta.')]);
        }
        $error = $fields->validate($ctx, [
            'name' => ['Veuillez indiquer votre nom et prénom.', 'Please enter your full name.', 'Inserisci il tuo nome e cognome.'],
            'email' => ['Veuillez saisir une adresse e-mail valide.', 'Please enter a valid email address.', 'Inserisci un indirizzo e-mail valido.'],
            'phone' => ['Veuillez saisir un numéro de téléphone valide.', 'Please enter a valid phone number.', 'Inserisci un numero di telefono valido.'],
            'company' => ['Le nom de l’entreprise est trop long.', 'Company name is too long.', 'Il nome dell’azienda è troppo lungo.'],
            'consent' => ['Veuillez accepter d’être recontacté pour recevoir votre proposition.', 'Please agree to be contacted to receive your proposal.', 'Accetta di essere ricontattato per ricevere la tua proposta.'],
        ], checkCompany: true);
        if ($error !== null) {
            return $error;
        }

        $config = is_array($input['config'] ?? null) ? $input['config'] : [];
        $code = strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $date = $ctx->now->format('Ymd');
        $brief = match ($source) {
            'demo_ia' => $this->briefChatbotDemo($config, 'IA-'.$date.'-'.$code, $fields->note),
            'mobile_sim' => $this->briefMobileApp($config, 'MOB-'.$date.'-'.$code, $fields->note),
            default => $this->briefStyle($config, 'STY-'.$date.'-'.$code, $fields->note),
        };

        $storedInDb = false;
        $dbOn = $this->requests->isAvailable();
        if ($dbOn) {
            try {
                $this->requests->save(new ContactRequest(
                    $fields->name,
                    $fields->email,
                    $fields->phoneOrNull(),
                    $fields->companyOrNull(),
                    $brief->subject,
                    $brief->summary,
                    $brief->serviceCode,
                ));
                $storedInDb = true;
            } catch (Throwable $e) {
                error_log('PVS atelier lead DB insert failed: '.$e->getMessage());

                return $ctx->reply(500, ['ok' => false, 'message' => $ctx->t(
                    'Impossible d’enregistrer votre demande pour le moment. Vous pouvez nous écrire directement à '.$ctx->recipient.'.',
                    'Could not save your inquiry right now. You can email us directly at '.$ctx->recipient.'.',
                    'Impossibile salvare la richiesta al momento. Puoi scriverci direttamente a '.$ctx->recipient.'.',
                )]);
            }
        }

        $body = LeadNotifier::standardBody(
            'Nouvelle demande qualifiée depuis les Démos Interactives Prime Vision Solutions',
            $fields->name,
            $fields->company,
            $fields->email,
            $fields->phone,
            $brief->summary,
            $ctx->now,
        );
        $mailSent = $this->notifier->notify($ctx->recipient, $brief->subject, $body, $fields->email);

        if (!$dbOn && !$mailSent) {
            return $ctx->reply(503, ['ok' => false, 'message' => $ctx->t(
                'Envoi indisponible hors-ligne sans base MySQL active.',
                'Submission unavailable offline without an active database.',
                'Invio non disponibile offline senza database MySQL attivo.',
            )]);
        }

        $ctx->recordSubmission(rotateCsrf: false);

        return $ctx->reply(200, [
            'ok' => true,
            'ref' => $brief->ref,
            'stored_db' => $storedInDb,
            'mail_sent' => $mailSent,
            'message' => $ctx->t(...$brief->confirmation),
        ]);
    }

    /** @param array<mixed> $cfg */
    private function briefChatbotDemo(array $cfg, string $ref, string $note): WorkshopBrief
    {
        $sector = Text::short($cfg['sector_label'] ?? 'Chatbot métier sur mesure', 120);
        $goal = Text::short($cfg['goal'] ?? 'Qualification de prospects & réponses 24h/24', 180);
        $sample = Text::short($cfg['captured_summary'] ?? '', 400);
        $channels = Text::short($cfg['channels'] ?? 'Site internet', 140);

        $lines = [
            '=== DEMANDE ISSUE DU BAC À SABLE CHATBOT MÉTIER ('.$ref.') ===',
            'Secteur testé : '.$sector,
            'Objectif principal : '.$goal,
            'Canaux souhaités : '.$channels,
        ];
        if ($sample !== '') {
            $lines[] = 'Exemple de qualification testée en direct : '.$sample;
        }
        self::appendNote($lines, 'Précisions du dirigeant :', $note);

        return new WorkshopBrief($ref, 'ai', 'Démo Chatbot Métier ('.$ref.') — '.$sector, implode("\n", $lines), [
            'Votre projet d’assistant IA métier ('.$ref.') a bien été transmis ! Un expert Prime Vision Solutions vous recontactera sous 24 h ouvrées avec une proposition adaptée à votre secteur.',
            'Your custom AI assistant brief ('.$ref.') has been sent! A Prime Vision Solutions specialist will reply within 24 business hours with a tailored proposal.',
            'Il brief del tuo assistente IA su misura ('.$ref.') è stato inviato! Uno specialista Prime Vision Solutions ti risponderà entro 24 ore lavorative con una proposta calibrata sul tuo settore.',
        ]);
    }

    /** @param array<mixed> $cfg */
    private function briefMobileApp(array $cfg, string $ref, string $note): WorkshopBrief
    {
        $appName = Text::short($cfg['app_name'] ?? 'Mon Application Mobile', 120);
        $platform = Text::short($cfg['platform_label'] ?? 'Cross-plateforme iOS + Android (Flutter / React Native)', 140);
        $type = Text::short($cfg['type_label'] ?? 'Réservation & Services', 120);
        $accent = Text::short($cfg['accent_label'] ?? 'Bleu Prime (#0B5CFF)', 80);
        $theme = Text::short($cfg['theme_label'] ?? 'Mode Clair', 60);
        $screens = max(4, min(35, (int) ($cfg['screens'] ?? 10)));
        $budget = Text::short($cfg['budget_estimate'] ?? '', 120);
        $delay = Text::short($cfg['delay_estimate'] ?? '', 80);
        $modules = self::cleanList($cfg['modules'] ?? null, 14, 100);

        $lines = [
            '=== SIMULATION D’APPLICATION MOBILE iOS / ANDROID ('.$ref.') ===',
            'Nom du projet mobile : '.$appName,
            'Plateforme & technologie : '.$platform,
            'Typologie d’application : '.$type,
            'Volume estimé : '.$screens.' écrans mobiles clés',
            'Identité d’interface : '.$accent.' · '.$theme,
        ];
        if ($modules !== []) {
            $lines[] = 'Fonctionnalités & stores activés : '.implode(', ', $modules);
        }
        if ($budget !== '') {
            $lines[] = 'Estimation budgétaire affichée : '.$budget;
        }
        if ($delay !== '') {
            $lines[] = 'Planning indicatif affiché : '.$delay;
        }
        self::appendNote($lines, 'Précisions du porteur de projet :', $note);

        return new WorkshopBrief($ref, 'mobile', 'Simulateur App Mobile ('.$ref.') — '.$platform.' · '.$type, implode("\n", $lines), [
            'Votre cahier des charges mobile et votre estimation ('.$ref.') ont bien été transmis ! Notre équipe vous recontactera sous 24 h ouvrées avec un chiffrage écrit détaillé.',
            'Your mobile app configuration and estimate ('.$ref.') have been sent! Our team will reply within 24 business hours with a detailed written quote.',
            'La configurazione della tua app mobile e la stima ('.$ref.') sono state inviate! Il nostro team ti risponderà entro 24 ore lavorative con un preventivo scritto dettagliato.',
        ]);
    }

    /** @param array<mixed> $cfg */
    private function briefStyle(array $cfg, string $ref, string $note): WorkshopBrief
    {
        $projectType = Text::line($cfg['project_type'] ?? 'web');
        $serviceCode = in_array($projectType, ['web', 'shop', 'app', 'ux'], true) ? $projectType : 'web';
        $sector = Text::short($cfg['sector_label'] ?? '', 120);
        $mood = Text::short($cfg['mood_label'] ?? 'Minimaliste & Épuré', 100);
        $palette = Text::short($cfg['palette_label'] ?? 'Bleu Prime', 100);
        $paletteHex = Text::short($cfg['palette_hex'] ?? '#0B5CFF', 60);
        $font = Text::short($cfg['font_label'] ?? 'Moderne Géométrique', 100);
        $header = Text::short($cfg['header_label'] ?? 'Barre flottante Glass', 100);
        $layout = Text::short($cfg['layout_label'] ?? 'Split Texte + Photo HD', 100);
        $radius = Text::short($cfg['radius_label'] ?? 'Arrondi doux', 100);
        $brand = Text::short($cfg['brand_preview'] ?? '', 120);
        $features = self::cleanList($cfg['features'] ?? null, 12, 90);

        $lines = ['=== CONFIGURATION VISUELLE & FONCTIONNELLE DE FUTUR SITE ('.$ref.') ==='];
        if ($sector !== '') {
            $lines[] = 'Profil d’activité : '.$sector;
        }
        if ($brand !== '') {
            $lines[] = 'Nom affiché sur la maquette : '.$brand;
        }
        $lines[] = 'Ambiance choisie : '.$mood;
        $lines[] = 'Palette de couleurs : '.$palette.' ('.$paletteHex.')';
        $lines[] = 'Typographie : '.$font;
        $lines[] = 'Style d’en-tête & navigation : '.$header;
        $lines[] = 'Mise en page Hero : '.$layout;
        $lines[] = 'Style des boutons & cartes : '.$radius;
        if ($features !== []) {
            $lines[] = 'Fonctionnalités souhaitées sur le site : '.implode(', ', $features);
        }
        self::appendNote($lines, 'Message / inspirations complémentaires :', $note);

        return new WorkshopBrief($ref, $serviceCode, 'Configurateur de Style ('.$ref.') — '.$mood.' · '.$palette, implode("\n", $lines), [
            'Votre direction artistique et vos options fonctionnelles ('.$ref.') ont bien été jointes à votre demande de devis ! Notre équipe vous recontactera sous 24 h ouvrées.',
            'Your visual direction and selected features ('.$ref.') have been attached to your quote inquiry! Our team will reply within 24 business hours.',
            'La direzione visiva e le funzionalità selezionate ('.$ref.') sono state allegate alla tua richiesta di preventivo! Il nostro team ti risponderà entro 24 ore lavorative.',
        ]);
    }

    /**
     * @param list<string> $lines
     */
    private static function appendNote(array &$lines, string $title, string $note): void
    {
        if ($note === '') {
            return;
        }
        $lines[] = '';
        $lines[] = $title;
        $lines[] = $note;
    }

    /**
     * @return list<string>
     */
    private static function cleanList(mixed $items, int $maxItems, int $maxLength): array
    {
        $clean = [];
        foreach (array_slice(is_array($items) ? $items : [], 0, $maxItems) as $item) {
            $value = Text::short($item, $maxLength);
            if ($value !== '') {
                $clean[] = $value;
            }
        }

        return $clean;
    }
}
