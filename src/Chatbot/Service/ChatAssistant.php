<?php

declare(strict_types=1);

namespace App\Chatbot\Service;

use App\Chatbot\Contract\ChatbotInterface;
use App\Chatbot\Contract\ChatMessage;
use App\Chatbot\Contract\ChatReply;
use App\Chatbot\Repository\ChatConversationRepository;
use App\Core\Log\Logger;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;

/**
 * Répond à un visiteur : réponse écrite, sinon fiche des prix et extraits soumis au relais puis contrôlés.
 */
final class ChatAssistant implements ChatbotInterface
{
    private const int HISTORY_MESSAGES = 8;

    public function __construct(
        private readonly SettingsInterface $settings,
        private readonly ConversationKeeper $conversations,
        private readonly ChatConversationRepository $repository,
        private readonly WrittenAnswers $written,
        private readonly PassageSearch $search,
        private readonly PromptBuilder $prompts,
        private readonly ProviderRelay $relay,
        private readonly AnswerGuard $guard,
        private readonly ReplyBuilder $replies,
        private readonly Logger $logger,
    ) {
    }

    public function isEnabled(): bool
    {
        return (bool) $this->settings->get(SettingKey::ChatbotEnabled);
    }

    public function reply(ChatMessage $message): ChatReply
    {
        $conversation = $this->conversations->resolve($message);
        $id = $conversation['id'];
        $history = $this->repository->lastMessages($id, self::HISTORY_MESSAGES);

        $code = $this->written->match($message->suggestion, $message->text, $message->locale);
        $question = $code !== null ? $this->written->question($code, $message->locale) : $message->text;
        $this->repository->addMessage($id, 'visitor', $question);

        if ($code !== null) {
            $reply = $this->written->reply($code, $message->locale);
            $this->repository->addMessage($id, 'assistant', $reply->text);

            return $reply->withConversation($conversation['publicId']);
        }

        return $this->fromSite($message, $id, $history)->withConversation($conversation['publicId']);
    }

    /** @param list<array{role: string, body: string}> $history */
    private function fromSite(ChatMessage $message, int $conversationId, array $history): ChatReply
    {
        $locale = $message->locale;
        $previous = $this->previousVisitorQuestions($history);
        $terms = $this->search->terms($message->text);
        $direct = $this->search->find($locale, $terms);
        $passages = $this->search->completeWithContext($locale, $direct, $previous);
        $sheet = $this->replies->priceSheet($locale);
        $answer = $this->relay->ask($this->prompts->build($locale, $sheet, $passages, $history, $message->text));
        if ($answer === null) {
            return $this->record($conversationId, $this->replies->fallback('indisponible', $locale, true));
        }

        $result = $answer->result;
        $text = $this->guard->plain($result->text);
        $sources = $sheet . "\n" . implode("\n", array_column($passages, 'body'));
        $rejection = $this->guard->rejection($text, $sources, $sheet);
        if ($rejection !== null) {
            $this->logger->warning('Réponse du chatbot rejetée.', [
                'reason' => $rejection['reason'],
                'amounts' => implode(', ', $rejection['amounts']),
            ]);
            $reply = $this->replies->fallback('introuvable', $locale);
        } else {
            $asksPrice = $this->search->asksPrice($message->text, $previous);
            $linkPassages = ($terms === [] || ($direct === [] && !$asksPrice)) ? [] : $passages;
            $withPrices = $asksPrice && !$this->guard->hasTotal($text, $sheet);
            $reply = $this->replies->answer($text, $locale, $linkPassages, $withPrices);
        }
        $this->repository->addMessage($conversationId, 'assistant', $reply->text, $answer->providerId, $result->tokensSent, $result->tokensReceived);

        return $reply;
    }

    /**
     * @param list<array{role: string, body: string}> $history
     * @return list<string>
     */
    private function previousVisitorQuestions(array $history): array
    {
        $questions = [];
        foreach ($history as $entry) {
            if ($entry['role'] === 'visitor') {
                $questions[] = $entry['body'];
            }
        }

        return $questions;
    }

    private function record(int $conversationId, ChatReply $reply): ChatReply
    {
        $this->repository->addMessage($conversationId, 'assistant', $reply->text);

        return $reply;
    }
}
