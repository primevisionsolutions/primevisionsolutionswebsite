<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Core\Security\AccountRole;
use App\Chatbot\Controller\Admin\ChatbotController as AdminScreenController;
use App\Chatbot\Controller\Site\ChatbotController;
use App\Chatbot\Controller\Site\ChatbotLeadController;
use App\Chatbot\Dto\AiProviderInput;
use App\Chatbot\Middleware\KnowledgeRefreshMiddleware;
use App\Chatbot\Repository\AiProviderRepository;
use App\Chatbot\Service\ApiKeyVault;
use App\Chatbot\Service\KnowledgeBuilder;
use App\Core\Http\HttpException;
use App\Core\Http\JsonPosterInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use App\Tests\Unit\Chatbot\FakeJsonPoster;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;
use RuntimeException;

/**
 * Vérifie les réponses du chatbot : écrites, tirées du site, bascule, limites, contact et conservation.
 */
final class ChatbotTest extends FunctionalTestCase
{
    private const string QUESTION = 'Proposez-vous la maintenance et les sauvegardes ?';

    private FakeJsonPoster $poster;

    protected function setUp(): void
    {
        $this->bootKernel();
        $this->clearRateLimits();
        $this->db->execute('DELETE FROM ai_provider');
        $this->db->execute('DELETE FROM chat_conversation');
        $this->poster = new FakeJsonPoster(body: self::completion('Oui, la maintenance comprend des sauvegardes.'));
        $property = new ReflectionProperty($this->container, 'instances');
        /** @var array<string, object> $instances */
        $instances = $property->getValue($this->container);
        $instances[JsonPosterInterface::class] = $this->poster;
        $property->setValue($this->container, $instances);
        $this->setting(SettingKey::ChatbotEnabled, true);
        $this->container->get(KnowledgeBuilder::class)->rebuild();
    }

    protected function tearDown(): void
    {
        $this->setting(SettingKey::ChatbotEnabled, false);
        $this->setting(SettingKey::ChatbotHourlySession, '15');
        $this->setting(SettingKey::ChatbotHourlyIp, '40');
        $this->db->execute('DELETE FROM ai_provider');
        $this->db->execute('DELETE FROM chat_conversation');
        $this->db->execute("DELETE FROM `lead` WHERE email = 'visiteur@example.invalid'");
        $this->clearRateLimits();
    }

    public function testDisabledChatbotAnswers404(): void
    {
        $this->setting(SettingKey::ChatbotEnabled, false);
        foreach ([[ChatbotController::class, 'ask'], [ChatbotLeadController::class, 'submit']] as [$class, $method]) {
            try {
                $this->container->get($class)->{$method}($this->json(['question' => 'Bonjour']));
                self::fail('Une route du chatbot désactivé doit répondre 404.');
            } catch (HttpException $exception) {
                self::assertSame(404, $exception->statusCode());
            }
        }
    }

    public function testWrittenAnswerUsesCataloguePricesWithoutAnyCall(): void
    {
        $this->addProvider();

        $reply = $this->ask(['suggestion' => 'boutique']);

        self::assertStringContainsString('trois formules', $reply['message']);
        self::assertSame("1\u{00A0}900\u{00A0}€ HT", $reply['cards'][0]['price']);
        self::assertSame('', $reply['links'][1]['url']);
        self::assertSame([], $this->poster->calls);
    }

    public function testTalkingToSomeoneOpensTheForm(): void
    {
        self::assertTrue($this->ask(['suggestion' => 'humain'])['form']);
    }

    public function testGreetingWithoutPassageStillCallsTheAi(): void
    {
        $this->addProvider();
        $this->poster->body = self::completion('Bonjour ! Que recherchez-vous ?');

        $reply = $this->ask(['question' => 'bonjour']);

        self::assertSame('Bonjour ! Que recherchez-vous ?', $reply['message']);
        self::assertCount(1, $this->poster->calls);
        self::assertStringContainsString('FICHE DES PRIX', $this->poster->calls[0]['payload']['messages'][0]['content']);
    }

    public function testRecipeConversationControlsContextButtonsCardsAndTotals(): void
    {
        $this->addProvider();
        $this->poster->queue = [
            ['status' => 200, 'body' => self::completion('Bonjour ! En quoi puis-je vous aider ?')],
            ['status' => 200, 'body' => self::completion('Le chatbot IA démarre à 990 € HT.')],
            ['status' => 200, 'body' => self::completion('Un site vitrine démarre à 790 € HT et un chatbot IA à 990 € HT.')],
            ['status' => 200, 'body' => self::completion('Comptez 790 € HT pour le site Essentiel et 990 € HT pour le chatbot, soit 1 780 € HT, le devis fixe le prix.')],
            ['status' => 200, 'body' => self::completion('Avec plaisir ! N’hésitez pas si vous avez d’autres questions.')],
            ['status' => 200, 'body' => self::completion('Nous ne proposons pas de vidéos de mariage, vous pouvez contacter l’équipe pour tout projet web.')],
        ];

        $hello = $this->ask(['question' => 'bonjour']);
        $id = $hello['conversation'];
        self::assertSame([], $hello['cards']);
        self::assertSame([''], array_column($hello['links'], 'url'));

        $chatbot = $this->ask(['question' => 'comment ça coute un chatbot ia', 'conversation' => $id]);
        self::assertNotEmpty($chatbot['cards']);

        $combined = $this->ask(['question' => 'et un site internet vitrine avec un chatbot ia intégré', 'conversation' => $id]);
        self::assertStringContainsString('790 € HT', $combined['message']);

        $minimum = $this->ask(['question' => 'du coup le minimum sera quoi ?', 'conversation' => $id]);
        self::assertStringContainsString('1 780 € HT', $minimum['message']);
        self::assertSame([], $minimum['cards']);
        $system = $this->poster->calls[3]['payload']['messages'][0]['content'];
        self::assertStringContainsString('chatbot', mb_strtolower($system));
        self::assertStringNotContainsString('Aucun extrait pour cette question.', $system);

        $thanks = $this->ask(['question' => 'merci', 'conversation' => $id]);
        self::assertSame([], $thanks['cards']);
        self::assertSame([''], array_column($thanks['links'], 'url'));

        $wedding = $this->ask(['question' => 'faites-vous des vidéos de mariage ?', 'conversation' => $id]);
        self::assertSame([], $wedding['cards']);
        self::assertSame([''], array_column($wedding['links'], 'url'));
    }

    public function testTotalWithoutBreakdownIsRefused(): void
    {
        $this->addProvider();
        $this->poster->body = self::completion('Un site vitrine coûte 1 780 € HT.');

        $reply = $this->ask(['question' => self::QUESTION]);

        self::assertStringNotContainsString('1 780 €', $reply['message']);
        self::assertStringContainsString('Je ne trouve pas cela', $reply['message']);
    }

    public function testAnswerIsBuiltFromTheSiteAndKeptWithItsTokens(): void
    {
        $this->addProvider();

        $reply = $this->ask(['question' => self::QUESTION]);

        self::assertSame('Oui, la maintenance comprend des sauvegardes.', $reply['message']);
        $payload = $this->poster->calls[0]['payload'];
        self::assertSame(300, $payload['max_tokens']);
        $system = $payload['messages'][0]['content'];
        self::assertStringContainsString('FICHE DES PRIX', $system);
        self::assertStringContainsString('sauvegarde', mb_strtolower($system));
        self::assertStringNotContainsString('[prix:', $system);
        self::assertStringNotContainsString('Vauclair', $system);
        // Moins de 4 000 jetons envoyés : environ quatre caractères par jeton.
        self::assertLessThan(16000, mb_strlen((string) json_encode($payload, JSON_UNESCAPED_UNICODE)));
        $row = $this->db->fetchOne("SELECT tokens_sent, provider_id FROM chat_message WHERE role = 'assistant'");
        self::assertSame(900, (int) ($row['tokens_sent'] ?? 0));
        self::assertNotNull($row['provider_id'] ?? null);
    }

    public function testInventedPriceIsReplacedByTheContactProposal(): void
    {
        $this->addProvider();
        $this->poster->body = self::completion('La maintenance coûte 5 € par mois.');

        $reply = $this->ask(['question' => self::QUESTION]);

        self::assertStringNotContainsString('5 €', $reply['message']);
        self::assertStringContainsString('Je ne trouve pas cela', $reply['message']);
    }

    public function testMonthlyAndOneTimeSumIsRefused(): void
    {
        $this->addProvider();
        $this->poster->body = self::completion('Comptez 839 € HT.');

        $reply = $this->ask(['question' => self::QUESTION]);

        self::assertStringNotContainsString('839 €', $reply['message']);
        self::assertStringContainsString('Je ne trouve pas cela', $reply['message']);
    }

    #[DataProvider('failures')]
    public function testEveryFailureMovesToTheNextProvider(?int $status, string $body, int $curlError): void
    {
        $this->addProvider('Premier');
        $this->addProvider('Second');
        $this->poster->queue = [$status === null
            ? new RuntimeException('réseau', $curlError)
            : ['status' => $status, 'body' => $body]];

        $reply = $this->ask(['question' => self::QUESTION]);

        self::assertSame('Oui, la maintenance comprend des sauvegardes.', $reply['message']);
        self::assertCount(2, $this->poster->calls);
        self::assertNotNull($this->db->fetchOne("SELECT id FROM ai_provider WHERE name = 'Premier' AND last_failure IS NOT NULL"));
    }

    /** @return iterable<string, array{?int, string, int}> */
    public static function failures(): iterable
    {
        yield '429' => [429, '', 0];
        yield '402' => [402, '', 0];
        yield '503' => [503, '', 0];
        yield 'délai dépassé' => [null, '', CURLE_OPERATION_TIMEDOUT];
        yield 'réponse vide' => [200, '{"choices":[{"message":{"content":""}}]}', 0];
    }

    public function testRateLimitedProviderIsSetAsideForRetryAfter(): void
    {
        $this->addProvider('Premier');
        $this->addProvider('Second');
        $this->poster->queue = [['status' => 429, 'body' => '', 'retryAfter' => 600]];

        $this->ask(['question' => self::QUESTION]);
        $this->ask(['question' => self::QUESTION]);

        self::assertCount(3, $this->poster->calls);
        $row = $this->db->fetchOne("SELECT TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(), cooldown_until) AS s FROM ai_provider WHERE name = 'Premier'");
        self::assertGreaterThan(500, (int) ($row['s'] ?? 0));
        $screen = $this->container->get(AdminScreenController::class)->index(new Request('GET', '/admin/chatbot'))->content();
        self::assertStringContainsString('quota atteint.', $screen);
    }

    public function testSavingInTheDashboardRebuildsTheMemory(): void
    {
        $middleware = $this->container->get(KnowledgeRefreshMiddleware::class);
        foreach (['admin_content_save' => true, 'admin_chatbot_limits' => false] as $route => $rebuilt) {
            $this->db->execute('DELETE FROM chat_passage');
            $request = (new Request('POST', '/x'))
                ->withAttribute('_route', $route)
                ->withAttribute('_route_role', AccountRole::Admin);

            $middleware->process($request, static fn (): Response => Response::html('ok'));

            self::assertSame($rebuilt, $this->db->fetchOne('SELECT id FROM chat_passage LIMIT 1') !== null, $route);
        }
        $this->container->get(KnowledgeBuilder::class)->rebuild();
    }

    public function testDailyLimitReachedSkipsTheProvider(): void
    {
        $this->addProvider('Limité', 1);

        $this->ask(['question' => self::QUESTION]);
        $reply = $this->ask(['question' => self::QUESTION]);

        self::assertCount(1, $this->poster->calls);
        self::assertTrue($reply['form']);
    }

    public function testFormIsProposedWhenEveryProviderIsUnavailable(): void
    {
        $this->addProvider();
        $this->poster->status = 500;
        $this->poster->body = '';

        $reply = $this->ask(['question' => self::QUESTION]);

        self::assertTrue($reply['form']);
        self::assertStringContainsString('Je ne peux pas répondre', $reply['message']);
    }

    public function testQuestionsAreLimitedPerSessionAndPerIp(): void
    {
        foreach ([[SettingKey::ChatbotHourlySession, SettingKey::ChatbotHourlyIp], [SettingKey::ChatbotHourlyIp, SettingKey::ChatbotHourlySession]] as [$tight, $loose]) {
            $this->clearRateLimits();
            $this->setting($tight, '2');
            $this->setting($loose, '100');
            $statuses = [];
            for ($i = 0; $i < 3; $i++) {
                $statuses[] = $this->container->get(ChatbotController::class)->ask($this->json(['question' => self::QUESTION]))->statusCode();
            }

            self::assertSame([200, 200, 429], $statuses, $tight->value);
        }
    }

    public function testQuestionOfMoreThan500CharactersIsRefused(): void
    {
        $response = $this->container->get(ChatbotController::class)->ask($this->json(['question' => str_repeat('a', 501)]));

        self::assertSame(422, $response->statusCode());
    }

    public function testVisitorCanOnlyContinueTheirOwnConversation(): void
    {
        $first = $this->ask(['suggestion' => 'prix'])['conversation'];
        self::assertSame($first, $this->ask(['suggestion' => 'suivi', 'conversation' => $first])['conversation']);

        $this->db->execute('UPDATE chat_conversation SET session_hash = :h', ['h' => str_repeat('b', 64)]);

        self::assertNotSame($first, $this->ask(['suggestion' => 'suivi', 'conversation' => $first])['conversation']);
    }

    public function testConversationsOlderThan90DaysAreErased(): void
    {
        $this->ask(['suggestion' => 'prix']);
        $this->db->execute('UPDATE chat_conversation SET updated_at = UTC_TIMESTAMP() - INTERVAL 91 DAY');

        $this->ask(['suggestion' => 'prix']);

        self::assertSame(1, (int) ($this->db->fetchOne('SELECT COUNT(*) AS n FROM chat_conversation')['n'] ?? 0));
        self::assertSame(2, (int) ($this->db->fetchOne('SELECT COUNT(*) AS n FROM chat_message')['n'] ?? 0));
    }

    public function testContactRequestIsRecordedAndLimited(): void
    {
        $lead = $this->container->get(ChatbotLeadController::class);
        $input = ['name' => 'Visiteur', 'email' => 'visiteur@example.invalid', 'message' => 'Un site', 'consent' => true];

        self::assertStringContainsString('Cochez la case', $this->decode($lead->submit($this->json(['consent' => false] + $input))->content())['message']);
        self::assertTrue($this->decode($lead->submit($this->json($input))->content())['ok']);
        self::assertSame('chatbot', $this->db->fetchOne("SELECT source FROM `lead` WHERE email = 'visiteur@example.invalid'")['source'] ?? '');
        $lead->submit($this->json($input));
        $lead->submit($this->json($input));
        self::assertSame(429, $lead->submit($this->json($input))->statusCode());
    }

    public function testScheduledArticleStaysHiddenUntilItsDate(): void
    {
        $article = $this->db->fetchOne("SELECT id, slug, published_at FROM article WHERE status = 'published' ORDER BY id LIMIT 1");
        self::assertNotNull($article);
        $this->db->execute('UPDATE article SET published_at = UTC_TIMESTAMP() + INTERVAL 2 DAY WHERE id = :id', ['id' => $article['id']]);
        $this->container->get(KnowledgeBuilder::class)->rebuild();

        $row = $this->db->fetchOne(
            "SELECT COUNT(*) AS n FROM chat_passage WHERE source_type = 'article' AND source_key = :slug AND visible_from > UTC_TIMESTAMP()",
            ['slug' => $article['slug']],
        );
        $this->db->execute('UPDATE article SET published_at = :date WHERE id = :id', ['date' => $article['published_at'], 'id' => $article['id']]);

        self::assertGreaterThan(0, (int) ($row['n'] ?? 0));
    }

    public function testDemonstrationTextsOfThePagesAreNeverRead(): void
    {
        $bodies = implode("\n", array_column($this->db->fetchAll('SELECT body FROM chat_passage'), 'body'));

        foreach (['Solane', 'Linden', 'Fleurs de Lune', 'Menuiserie Aubin', 'Maison Colbert', 'Fournil Ravel', '118 €'] as $demo) {
            self::assertStringNotContainsString($demo, $bodies);
        }
        self::assertStringContainsString('Huit métiers, un même bureau', $bodies);
    }

    public function testRoutesRejectARequestWithoutCsrfToken(): void
    {
        self::assertSame(403, $this->post('/chatbot-ask', body: '{"question":"prix"}')->statusCode());
    }

    private function addProvider(string $name = 'Groq', ?int $dailyLimit = null): void
    {
        $repository = $this->container->get(AiProviderRepository::class);
        $vault = $this->container->get(ApiKeyVault::class);
        $id = $repository->insert(
            new AiProviderInput($name, 'https://93.184.216.34/v1', 'modele', 'cle-de-test', $dailyLimit),
            $vault->seal('cle-de-test'),
            'test',
        );
        $repository->setActive($id, true);
    }

    private function setting(SettingKey $key, string|bool $value): void
    {
        $this->container->get(SettingsInterface::class)->set($key, $value);
    }

    /** @param array<string, mixed> $body */
    private function json(array $body): Request
    {
        return new Request(
            'POST',
            '/chatbot-ask',
            headers: ['content-type' => 'application/json', 'accept' => 'application/json'],
            body: (string) json_encode($body),
            remoteAddr: '127.0.0.1',
        );
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    private function ask(array $body): array
    {
        return $this->decode($this->container->get(ChatbotController::class)->ask($this->json($body))->content());
    }

    /** @return array<string, mixed> */
    private function decode(string $json): array
    {
        /** @var array<string, mixed> $data */
        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        return $data;
    }

    private static function completion(string $text): string
    {
        return (string) json_encode([
            'choices' => [['message' => ['content' => $text]]],
            'usage' => ['prompt_tokens' => 900, 'completion_tokens' => 40],
        ]);
    }
}
