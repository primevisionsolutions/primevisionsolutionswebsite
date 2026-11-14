<?php

declare(strict_types=1);

namespace App\Chatbot;

use App\Http\Controller\Controller;
use App\Http\Request;
use App\Http\Response;
use App\Http\RouteMatch;
use App\Http\Session\Session;
use App\Infrastructure\Security\RateLimiter;
use App\Support\Lang;
use Closure;

/**
 * Questions posées à l'assistant (/chatbot-ask) : jeton de session (GET ?a=csrf) et réponses (POST JSON).
 */
final class ChatbotAnswerController implements Controller
{
    private const HEADERS = [
        'Content-Type' => 'application/json; charset=utf-8',
        'Cache-Control' => 'no-store, max-age=0',
        'X-Content-Type-Options' => 'nosniff',
        'X-Robots-Tag' => 'noindex, nofollow',
    ];
    private const MAX_QUESTION_LENGTH = 400;

    /**
     * @param Closure(int, int): ?array<string, mixed> $readJsonBody
     * @param Closure(): string                         $pageLanguage
     */
    public function __construct(
        private readonly KnowledgeBase $knowledge,
        private readonly Session $session,
        private readonly RateLimiter $rateLimiter,
        private readonly Closure $readJsonBody,
        private readonly Closure $pageLanguage,
        private readonly string $basePath,
    ) {
    }

    public function __invoke(Request $request, RouteMatch $route): Response
    {
        $this->session->start();
        $lang = Lang::from(($this->pageLanguage)());

        if ($request->isMethod('GET') && $request->query('a') === 'csrf') {
            if (empty($this->session->get('pvs_chat_csrf'))) {
                $this->session->set('pvs_chat_csrf', bin2hex(random_bytes(32)));
            }

            return $this->reply(200, ['ok' => true, 'csrf' => (string) $this->session->get('pvs_chat_csrf')]);
        }
        if (!$request->isMethod('POST')) {
            return $this->fail(405, $lang->pick('Méthode non autorisée.', 'Method not allowed.', 'Metodo non consentito.'));
        }

        $input = ($this->readJsonBody)(8192, 20);
        if (!is_array($input)) {
            return $this->fail(400, $lang->pick('Requête invalide.', 'Invalid request.', 'Richiesta non valida.'));
        }
        $expected = $this->session->get('pvs_chat_csrf');
        if (empty($expected) || !hash_equals((string) $expected, (string) ($input['csrf'] ?? ''))) {
            return $this->fail(403, $lang->pick('Session expirée. Rechargez la page pour continuer.', 'Session expired. Reload the page to continue.', 'Sessione scaduta. Ricarica la pagina per continuare.'));
        }

        // Anti-rafale souple : 35 messages par minute et par session, 50 par minute et par IP.
        $now = time();
        $history = $this->session->get('pvs_chat_asks', []);
        $burst = array_values(array_filter(is_array($history) ? $history : [], static fn (mixed $t): bool => is_int($t) && $t > $now - 60));
        if (count($burst) >= 35 || !$this->rateLimiter->allow('chatbot-ask', 50, 60)) {
            return $this->fail(429, $lang->pick(
                'Vous envoyez des messages très vite : patientez quelques secondes avant la prochaine question.',
                'You are sending messages very quickly: please wait a few seconds before asking your next question.',
                'Stai inviando messaggi molto rapidamente: attendi qualche secondo prima della prossima domanda.',
            ));
        }
        $this->session->set('pvs_chat_asks', [...$burst, $now]);

        $question = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', is_scalar($input['question'] ?? null) ? (string) $input['question'] : ''));
        if ($question === '') {
            return $this->fail(422, $lang->pick('Écrivez une question pour que je puisse vous répondre.', 'Please type a question so I can answer you.', 'Scrivi una domanda per permettermi di risponderti.'));
        }
        if (mb_strlen($question) > self::MAX_QUESTION_LENGTH) {
            $question = mb_substr($question, 0, self::MAX_QUESTION_LENGTH);
        }
        $service = trim(is_scalar($input['service'] ?? null) ? (string) $input['service'] : '');
        if ($service !== '' && !$this->knowledge->hasService($service)) {
            $service = '';
        }

        return $this->reply(200, $this->prefixLinks($this->knowledge->answer($question, $service !== '' ? $service : null)));
    }

    /**
     * Installation dans un sous-dossier (développement local) : préfixe les liens internes renvoyés.
     *
     * @param array{cards: list<array<string, mixed>>, suggestions: list<array<string, mixed>>}&array<string, mixed> $answer
     * @return array<string, mixed>
     */
    private function prefixLinks(array $answer): array
    {
        if ($this->basePath === '') {
            return $answer;
        }
        foreach ($answer['cards'] as $i => $card) {
            if (is_string($card['url'] ?? null) && str_starts_with($card['url'], '/')) {
                $answer['cards'][$i]['url'] = $this->basePath.$card['url'];
            }
        }
        foreach ($answer['suggestions'] as $i => $suggestion) {
            if (($suggestion['action'] ?? '') === 'link' && is_string($suggestion['value'] ?? null) && str_starts_with($suggestion['value'], '/')) {
                $answer['suggestions'][$i]['value'] = $this->basePath.$suggestion['value'];
            }
        }

        return $answer;
    }

    private function fail(int $status, string $message): Response
    {
        return $this->reply($status, ['ok' => false, 'message' => $message]);
    }

    /** @param array<string, mixed> $data */
    private function reply(int $status, array $data): Response
    {
        return new Response((string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $status, self::HEADERS);
    }
}
