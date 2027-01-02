<?php

declare(strict_types=1);

namespace App\Chatbot\Controller\Site;

use App\Chatbot\Contract\ChatbotInterface;
use App\Chatbot\Dto\ContactInput;
use App\Chatbot\Form\ChatLeadForm;
use App\Chatbot\Service\ChatLimits;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Session\Session;
use App\Lead\Contract\LeadInput;
use App\Lead\Contract\LeadRecorderInterface;
use App\Lead\Contract\LeadSource;
use App\Localization\Contract\LocaleProviderInterface;
use App\Shared\Http\JsonResult;
use App\Shared\Security\Honeypot;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Enregistre la demande de contact saisie dans la fenêtre (POST /chatbot-lead).
 */
final class ChatbotLeadController
{
    public function __construct(
        private readonly ChatbotInterface $chatbot,
        private readonly ChatLeadForm $form,
        private readonly ChatLimits $limits,
        private readonly LeadRecorderInterface $recorder,
        private readonly Honeypot $honeypot,
        private readonly ContentReaderInterface $content,
        private readonly LocaleProviderInterface $locales,
        private readonly Session $session,
    ) {
    }

    public function submit(Request $request): Response
    {
        if (!$this->chatbot->isEnabled()) {
            throw new HttpException(404, 'Page introuvable.');
        }
        $locale = $this->locales->current();
        $confirmation = $this->content->text('chatbot.formulaire.envoye_titre', $locale)
            . '. ' . $this->content->text('chatbot.formulaire.envoye_texte', $locale);
        if ($this->honeypot->isTriggered($request)) {
            return JsonResult::ok($confirmation);
        }
        if (!$this->limits->allowContact($this->session->id(), $request->ip())) {
            return JsonResult::error($this->content->text('formulaires.erreurs.trop_envois', $locale), null, 429);
        }

        $result = $this->form->handle($request);
        $input = $result->data();
        if (!$input instanceof ContactInput) {
            $key = ($result->errors()['form'] ?? '') === 'consentement' ? 'erreur_consentement' : 'erreur_champs';

            return JsonResult::error($this->content->text('chatbot.formulaire.' . $key, $locale));
        }

        $receipt = $this->recorder->record(new LeadInput(
            source: LeadSource::Chatbot,
            name: $input->name,
            email: $input->email,
            phone: null,
            company: null,
            message: $input->message,
            serviceCode: null,
            details: [],
            consentAt: new DateTimeImmutable('now', new DateTimeZone('UTC')),
            locale: $locale,
        ));

        return JsonResult::ok($confirmation, $receipt->reference);
    }
}
