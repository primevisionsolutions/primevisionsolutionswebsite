<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Chatbot\Controller\Admin\ChatbotController;
use App\Chatbot\Controller\Admin\ConversationController;
use App\Chatbot\Controller\Admin\KnowledgeController;
use App\Chatbot\Controller\Admin\ProviderController;
use App\Chatbot\Repository\ChatConversationRepository;
use App\Core\Http\JsonPosterInterface;
use App\Core\Http\Request;
use App\Core\Security\AccountRole;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use App\Tests\Functional\AdminFunctionalTestCase;
use App\Tests\Unit\Chatbot\FakeJsonPoster;
use ReflectionProperty;

/**
 * Vérifie l'onglet « Chatbot » : droits, fournisseurs, clé jamais réaffichée et test de connexion.
 */
final class AdminChatbotTest extends AdminFunctionalTestCase
{
    private const string KEY = 'gsk_secret_value_7f3a';

    private FakeJsonPoster $poster;

    private string|bool $enabledBefore = false;

    protected function setUp(): void
    {
        $this->setUpAdmin();
        $this->db->execute('DELETE FROM ai_provider');
        $this->poster = new FakeJsonPoster();
        $this->replace(JsonPosterInterface::class, $this->poster);
        $this->enabledBefore = $this->container->get(SettingsInterface::class)->get(SettingKey::ChatbotEnabled);
    }

    protected function tearDown(): void
    {
        $this->container->get(SettingsInterface::class)->set(SettingKey::ChatbotEnabled, $this->enabledBefore);
        $this->db->execute('DELETE FROM ai_provider');
        $this->tearDownAdmin();
    }

    public function testChatbotIsDisabledByDefaultAndNoProviderExists(): void
    {
        self::assertFalse(SettingKey::ChatbotEnabled->defaultValue());

        $page = $this->page();

        self::assertStringContainsString('Aucun fournisseur', $page);
    }

    public function testRoutesAreReservedToAdministrators(): void
    {
        $this->assertUnauthenticatedRedirects('GET', '/admin/chatbot');
        $this->assertCsrfRejected('/admin/chatbot/fournisseurs');
        foreach (['admin_chatbot_index', 'admin_chatbot_switch', 'admin_chatbot_provider_create',
            'admin_chatbot_provider_update', 'admin_chatbot_provider_delete', 'admin_chatbot_provider_toggle',
            'admin_chatbot_provider_move', 'admin_chatbot_provider_test'] as $route) {
            $this->assertRouteRole($route, AccountRole::Admin);
        }
    }

    public function testCreatedProviderIsInactiveEncryptedAndNeverShowsItsKey(): void
    {
        $response = $this->create(['name' => 'Groq', 'daily_limit' => '100']);

        self::assertSame(302, $response->statusCode());
        $row = $this->row('Groq');
        self::assertSame(0, (int) $row['is_active']);
        self::assertSame('7f3a', $row['api_key_hint']);
        self::assertSame(100, (int) $row['daily_limit']);
        self::assertStringNotContainsString('secret_value', (string) $row['api_key_cipher']);
        $page = $this->page(['fournisseur' => (string) $row['id']]);
        self::assertStringContainsString('••••7f3a', $page);
        self::assertStringNotContainsString(self::KEY, $page);
        self::assertStringNotContainsString((string) $row['api_key_cipher'], $page);
    }

    public function testInvalidInputIsRefusedWithTheMockupMessages(): void
    {
        $cases = [
            [['name' => ''], 'Indiquez un nom et un modèle.'],
            [['base_url' => 'http://93.184.216.34/v1'], 'L’adresse doit commencer par https://.'],
            [['base_url' => 'https://127.0.0.1/v1'], 'elle doit être publique et joignable.'],
            [['api_key' => ''], 'Collez la clé d’API.'],
            [['api_key' => "cle avec espaces\r\nX-Injecte: 1"], 'Collez la clé d’API.'],
            [['daily_limit' => '0'], 'La limite par jour doit être un nombre entier de 1 à 100 000.'],
            [['model' => str_repeat('m', 191)], 'Le nom ou le modèle est trop long.'],
        ];
        foreach ($cases as [$override, $message]) {
            $response = $this->create($override);

            self::assertSame(422, $response->statusCode(), $message);
            self::assertStringContainsString($message, $response->content());
        }
        self::assertSame(0, (int) ($this->db->fetchOne('SELECT COUNT(*) AS n FROM ai_provider')['n'] ?? -1));
    }

    public function testEmptyKeyKeepsTheCurrentOneUnlessTheHostChanges(): void
    {
        $this->create(['name' => 'Groq']);
        $row = $this->row('Groq');
        $id = (string) $row['id'];
        $controller = $this->container->get(ProviderController::class);

        $kept = $controller->update($this->post_('/x', $this->input(['name' => 'Groq 2', 'api_key' => ''])), ['id' => $id]);

        self::assertSame(302, $kept->statusCode());
        self::assertSame($row['api_key_cipher'], $this->row('Groq 2')['api_key_cipher']);

        $moved = $controller->update(
            $this->post_('/x', $this->input(['base_url' => 'https://93.184.216.35/v1', 'api_key' => ''])),
            ['id' => $id],
        );

        self::assertSame(422, $moved->statusCode());
        self::assertStringContainsString('collez de nouveau la clé', $moved->content());
    }

    public function testActivateMoveAndDeleteWithConfirmation(): void
    {
        $this->create(['name' => 'A']);
        $this->create(['name' => 'B']);
        $controller = $this->container->get(ProviderController::class);
        $a = (string) $this->row('A')['id'];
        $b = (string) $this->row('B')['id'];

        $controller->toggle($this->post_('/x', []), ['id' => $a]);
        $controller->move($this->post_('/x', ['direction' => 'monter']), ['id' => $b]);

        self::assertSame(1, (int) $this->row('A')['is_active']);
        self::assertSame(['B', 'A'], array_column(
            $this->db->fetchAll('SELECT name FROM ai_provider ORDER BY position, id'),
            'name',
        ));

        $asked = $controller->delete($this->post_('/x', []), ['id' => $a]);
        self::assertSame('/admin/chatbot?supprimer=' . $a, $asked->headers()['Location'] ?? null);
        self::assertNotNull($this->row('A'));

        $controller->delete($this->post_('/x', ['confirm' => '1']), ['id' => $a]);
        self::assertNull($this->db->fetchOne('SELECT id FROM ai_provider WHERE id = :id', ['id' => (int) $a]));
    }

    public function testTestButtonSendsARealRequestAndReportsTheResult(): void
    {
        $this->create(['name' => 'Groq']);
        $id = (string) $this->row('Groq')['id'];
        $controller = $this->container->get(ProviderController::class);
        $json = new Request('POST', '/x', headers: ['accept' => 'application/json']);

        $ok = $controller->test($json, ['id' => $id]);
        $this->poster->status = 401;
        $ko = $controller->test($json, ['id' => $id]);

        self::assertStringContainsString('Connexion réussie : réponse reçue en', $ok->content());
        self::assertStringContainsString('"ok":false', $ko->content());
        self::assertStringContainsString('accès refusé par le fournisseur', $ko->content());
        self::assertSame('Bearer ' . self::KEY, $this->poster->calls[0]['headers']['Authorization']);
        self::assertStringNotContainsString(self::KEY, $ok->content() . $ko->content());
    }

    public function testGaugeShowsTheQuestionsOfTheDayAgainstTheLimit(): void
    {
        $this->create(['name' => 'Groq', 'daily_limit' => '2']);
        $this->create(['name' => 'Libre']);
        $id = (int) $this->row('Groq')['id'];
        $this->db->execute(
            'INSERT INTO chat_conversation (public_id, session_hash, created_at, updated_at)
             VALUES (:p, :s, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            ['p' => bin2hex(random_bytes(16)), 's' => str_repeat('a', 64)],
        );
        $conversation = $this->db->lastInsertId();
        foreach (['visitor' => 'UTC_TIMESTAMP()', 'assistant' => 'UTC_TIMESTAMP()'] as $role => $now) {
            $this->db->execute(
                'INSERT INTO chat_message (conversation_id, role, body, provider_id, created_at, updated_at)
                 VALUES (:c, :r, \'x\', :p, ' . $now . ', ' . $now . ')',
                ['c' => $conversation, 'r' => $role, 'p' => $id],
            );
        }

        $page = $this->page();
        $this->db->execute('DELETE FROM chat_conversation WHERE id = :id', ['id' => $conversation]);

        self::assertStringContainsString('1 question sur 2 aujourd’hui', $page);
        self::assertStringContainsString('data-bot-fill="50"', $page);
        self::assertStringContainsString('0 question aujourd’hui', $page);
    }

    public function testGlobalSwitchIsSaved(): void
    {
        $controller = $this->container->get(ChatbotController::class);

        $controller->toggle($this->post_('/x', ['enabled' => '1']));

        self::assertTrue((bool) $this->container->get(SettingsInterface::class)->get(SettingKey::ChatbotEnabled));
    }

    public function testKnowledgeLimitsAndConversationsAreManagedFromTheTab(): void
    {
        $knowledge = $this->container->get(KnowledgeController::class);
        $knowledge->rebuild($this->post_('/x', []));
        $knowledge->limits($this->post_('/x', ['per_session' => '7', 'per_ip' => '9']));
        $knowledge->limits($this->post_('/x', ['per_session' => '0', 'per_ip' => '9']));
        $settings = $this->container->get(SettingsInterface::class);
        $saved = [$settings->get(SettingKey::ChatbotHourlySession), $settings->get(SettingKey::ChatbotHourlyIp)];
        $settings->set(SettingKey::ChatbotHourlySession, '15');
        $settings->set(SettingKey::ChatbotHourlyIp, '40');

        self::assertSame(['7', '9'], $saved);
        self::assertStringContainsString('passages, reconstruits le', $this->page());

        $repository = $this->container->get(ChatConversationRepository::class);
        $id = $repository->create(bin2hex(random_bytes(16)), str_repeat('a', 64), 'fr');
        $repository->addMessage($id, 'visitor', 'Question <script>alert(1)</script>');
        $screen = $this->container->get(ConversationController::class)
            ->show($this->makeRequest('GET', '/x'), ['id' => (string) $id])->content();
        $this->db->execute('DELETE FROM chat_conversation WHERE id = :id', ['id' => $id]);

        self::assertStringContainsString('Question &lt;script&gt;', $screen);
        self::assertStringNotContainsString('<script>alert', $screen);
        foreach (['admin_chatbot_rebuild', 'admin_chatbot_limits', 'admin_chatbot_conversations', 'admin_chatbot_conversation'] as $route) {
            $this->assertRouteRole($route, AccountRole::Admin);
        }
        $this->assertUnauthenticatedRedirects('GET', '/admin/chatbot/conversations');
    }

    /** @param array<string, string> $query */
    private function page(array $query = []): string
    {
        return $this->container->get(ChatbotController::class)
            ->index($this->makeRequest('GET', '/admin/chatbot', $query))->content();
    }

    /**
     * @param array<string, string> $override
     */
    private function create(array $override): \App\Core\Http\Response
    {
        return $this->container->get(ProviderController::class)
            ->create($this->post_('/admin/chatbot/fournisseurs', $this->input($override)));
    }

    /**
     * @param array<string, string> $override
     * @return array<string, string>
     */
    private function input(array $override): array
    {
        return array_merge([
            'name' => 'Fournisseur',
            'base_url' => 'https://93.184.216.34/openai/v1',
            'model' => 'modele-a',
            'api_key' => self::KEY,
            'daily_limit' => '',
        ], $override);
    }

    /** @param array<string, string> $post */
    private function post_(string $path, array $post): Request
    {
        return $this->makeRequest('POST', $path, [], $post);
    }

    /** @return array<string, mixed>|null */
    private function row(string $name): ?array
    {
        return $this->db->fetchOne('SELECT * FROM ai_provider WHERE name = :name', ['name' => $name]);
    }

    private function replace(string $id, object $instance): void
    {
        $property = new ReflectionProperty($this->container, 'instances');
        /** @var array<string, object> $instances */
        $instances = $property->getValue($this->container);
        $instances[$id] = $instance;
        $property->setValue($this->container, $instances);
    }
}
