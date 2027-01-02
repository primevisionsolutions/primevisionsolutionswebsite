<?php

declare(strict_types=1);

namespace App\Chatbot\Controller\Site;

use App\Chatbot\Contract\ChatbotInterface;
use App\Chatbot\Contract\ChatMessage;
use App\Chatbot\Service\ChatLimits;
use App\Chatbot\Service\ReplyBuilder;
use App\Chatbot\Service\WrittenAnswers;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\HttpException;
use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Session\Session;
use App\Localization\Contract\LocaleProviderInterface;
use App\Shared\Http\JsonResult;
use App\Shared\Security\ClientKey;

/**
 * Reçoit les questions des visiteurs (POST /chatbot-ask) ; répond 404 tant que le chatbot est désactivé.
 */
final class ChatbotController
{
    private const int MAX_QUESTION = 500;

    private const int MAX_BODY_BYTES = 8192;

    public function __construct(
        private readonly ChatbotInterface $chatbot,
        private readonly WrittenAnswers $written,
        private readonly ChatLimits $limits,
        private readonly ReplyBuilder $replies,
        private readonly ContentReaderInterface $content,
        private readonly LocaleProviderInterface $locales,
        private readonly ClientKey $clientKey,
        private readonly Session $session,
    ) {
    }

    public function ask(Request $request): Response
    {
        if (!$this->chatbot->isEnabled()) {
            throw new HttpException(404, 'Page introuvable.');
        }
        $locale = $this->locales->current();
        $json = strlen($request->body()) <= self::MAX_BODY_BYTES ? ($request->json() ?? []) : [];
        $text = is_string($json['question'] ?? null) ? trim($json['question']) : '';
        $suggestion = is_string($json['suggestion'] ?? null) ? $json['suggestion'] : null;
        $code = $this->written->match($suggestion, $text, $locale);

        if (mb_strlen($text) > self::MAX_QUESTION) {
            return JsonResult::error($this->content->text('chatbot.messages.trop_longue', $locale), 'question');
        }
        if ($code === null && $text === '') {
            return JsonResult::error($this->content->text('formulaires.erreurs.echec_envoi', $locale), 'question');
        }
        if (!$this->allow($request, $code !== null)) {
            $reply = $this->replies->fallback('limite', $locale, true)->toArray();

            return new JsonResponse(['ok' => false] + $reply, 429);
        }

        $message = new ChatMessage(
            $text,
            $this->clientKey->fromSession($this->session->id(), 'chat_conversation'),
            $locale,
            is_string($json['conversation'] ?? null) ? $json['conversation'] : null,
            $code,
        );
        // Un fournisseur peut mettre plusieurs secondes : les autres pages du visiteur ne doivent pas attendre.
        $this->session->close();

        return new JsonResponse($this->chatbot->reply($message)->toArray());
    }

    private function allow(Request $request, bool $written): bool
    {
        return $written
            ? $this->limits->allowWritten($this->session->id(), $request->ip())
            : $this->limits->allowQuestion($this->session->id(), $request->ip());
    }
}
