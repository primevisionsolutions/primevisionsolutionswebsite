<?php

declare(strict_types=1);

namespace App\Tests\Functional\Chatbot;

use App\Catalog\Service\ServicePages;
use App\Chatbot\Command\IndexKnowledgeCommand;
use App\Chatbot\Contract\KnowledgeSourceInterface;
use App\Chatbot\Controller\Admin\ChatbotController as ScreenController;
use App\Chatbot\Controller\Admin\ConversationController;
use App\Chatbot\Controller\Admin\ProviderController;
use App\Chatbot\Controller\Site\ChatbotController;
use App\Chatbot\Controller\Site\ChatbotLeadController;
use App\Chatbot\Dto\AiProviderInput;
use App\Chatbot\Dto\KnowledgeDocument;
use App\Chatbot\Dto\ProviderCard;
use App\Chatbot\Enum\ProviderFailure;
use App\Chatbot\Form\AiProviderForm;
use App\Chatbot\Form\ChatLeadForm;
use App\Chatbot\Middleware\KnowledgeRefreshMiddleware;
use App\Chatbot\Repository\AiProviderRepository;
use App\Chatbot\Repository\ChatPassageRepository;
use App\Chatbot\Service\KnowledgeBuilder;
use App\Chatbot\Service\PassageSearch;
use App\Chatbot\Service\PromptBuilder;
use App\Chatbot\Service\ProviderManager;
use App\Chatbot\Service\ProviderRelay;
use App\Chatbot\Service\ProviderTester;
use App\Chatbot\Service\ReplyBuilder;
use App\Chatbot\Service\WrittenAnswers;
use App\Core\Console\ConsoleOutput;
use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Response;
use App\Core\Log\Logger;
use App\Localization\Contract\LocaleProviderInterface;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use App\Tests\Functional\AdminFunctionalTestCase;
use App\Tests\Support\Fakes;
use RuntimeException;

/**
 * Éprouve les refus et les cas limites du chatbot, sans jamais appeler un vrai fournisseur.
 */
final class ChatbotEdgesTest extends AdminFunctionalTestCase
{
    protected function setUp(): void
    {
        $this->setUpAdmin();
        $this->clearRateLimits();
        $this->db->execute('DELETE FROM ai_provider');
        $this->db->execute('DELETE FROM chat_conversation');
    }

    protected function tearDown(): void
    {
        Fakes::reset();
        $this->container->get(SettingsInterface::class)->set(SettingKey::ChatbotEnabled, false);
        $this->db->execute('DELETE FROM ai_provider');
        $this->db->execute('DELETE FROM chat_conversation');
        $this->clearRateLimits();
        $this->tearDownAdmin();
    }

    /** Ajoute un fournisseur dont la clé chiffrée est illisible : aucun appel ne peut partir. */
    private function brokenProvider(string $name, ?int $dailyLimit = null): int
    {
        $repository = $this->container->get(AiProviderRepository::class);
        $id = $repository->insert(new AiProviderInput($name, 'https://93.184.216.34/v1', 'modele', 'cle', $dailyLimit), 'illisible', 'cle');
        $repository->setActive($id, true);

        return $id;
    }

    public function testUnreadableKeysAndTimeBudget(): void
    {
        $this->brokenProvider('Premier', 10);
        $this->brokenProvider('Second');
        $relay = $this->container->get(ProviderRelay::class);
        self::assertNull($relay->ask([['role' => 'user', 'content' => 'Bonjour']]));

        $provider = $this->container->get(AiProviderRepository::class)->findAll()[0];
        self::assertSame(ProviderFailure::KeyUnavailable, $this->container->get(ProviderTester::class)->test($provider)->failure);
        self::assertSame(0, (new ProviderCard($provider, 0))->usagePercent() + ($provider->dailyLimit === null ? 1 : 0));
        self::assertSame(50, (new ProviderCard($provider, 5))->usagePercent());
        $unlimited = $this->container->get(AiProviderRepository::class)->findAll()[1];
        self::assertSame(0, (new ProviderCard($unlimited, 5))->usagePercent());

        // Le temps accordé est écoulé avant le second fournisseur.
        $this->db->execute('UPDATE ai_provider SET cooldown_until = NULL');
        $calls = 0;
        Fakes::set('App\\Chatbot\\Service\\time', static function () use (&$calls): int {
            return $calls++ === 0 ? 0 : 100000;
        });
        self::assertNull($relay->ask([]));

        foreach (ProviderFailure::cases() as $failure) {
            self::assertStringStartsWith('admin.chatbot.', $failure->messageKey());
        }
    }

    public function testProviderScreens(): void
    {
        $id = $this->brokenProvider('Premier');
        $params = ['id' => (string) $id];
        $providers = $this->container->get(ProviderController::class);

        $json = new Request('POST', '/admin/chatbot', [], [], [], ['host' => 'localhost', 'accept' => 'application/json'], [], '', '127.0.0.1', false);
        self::assertStringContainsString('"ok":false', $providers->test($json, $params)->content());
        self::assertInstanceOf(RedirectResponse::class, $providers->test($this->makeRequest('POST', '/admin/chatbot'), $params));

        try {
            $providers->toggle($this->makeRequest('POST', '/admin/chatbot'), ['id' => '999999999']);
            self::fail('Un fournisseur inconnu doit être refusé.');
        } catch (HttpException $exception) {
            self::assertSame(404, $exception->statusCode());
        }

        $manager = $this->container->get(ProviderManager::class);
        $first = $manager->find($id);
        self::assertNotNull($first);
        $manager->move($first, -1);
        $manager->move($first, 1);

        $screen = $this->container->get(ScreenController::class);
        foreach (['nouveau', (string) $id, '999999999'] as $panel) {
            $this->assertHtmlOk($screen->index($this->makeRequest('GET', '/admin/chatbot', ['fournisseur' => $panel])));
        }

        $form = $this->container->get(AiProviderForm::class);
        $long = $form->handle($this->makeRequest('POST', '/admin/chatbot', [], [
            'name' => 'a', 'model' => 'b', 'base_url' => 'https://' . str_repeat('a', 400) . '.example', 'api_key' => 'c',
        ]));
        self::assertFalse($long->isValid());

        $conversations = $this->container->get(ConversationController::class);
        $this->assertHtmlOk($conversations->index($this->makeRequest('GET', '/admin/chatbot/conversations')));
        $this->expectException(HttpException::class);
        $conversations->show($this->makeRequest('GET', '/admin/chatbot/conversations/999999999'), ['id' => '999999999']);
    }

    public function testMemoryAndAnswers(): void
    {
        $command = $this->container->get(IndexKnowledgeCommand::class);
        self::assertNotSame('', $command->description());
        self::assertNotSame('', $command->name());
        ob_start();
        self::assertSame(0, $command->run([], new ConsoleOutput()));
        ob_end_clean();

        $passages = $this->container->get(ChatPassageRepository::class);
        $locales = $this->container->get(LocaleProviderInterface::class);
        $source = new class () implements KnowledgeSourceInterface {
            public function documents(string $locale): iterable
            {
                yield new KnowledgeDocument('page', 'essai', 'Essai', '/essai', "un\n\n" . str_repeat('a ', 2000) . "\ndeux");
            }
        };
        self::assertGreaterThan(1, (new KnowledgeBuilder([$source], $passages, $locales))->rebuild());

        // Une mémoire impossible à reconstruire n'empêche pas l'enregistrement.
        $broken = new class () implements KnowledgeSourceInterface {
            public function documents(string $locale): iterable
            {
                throw new RuntimeException('panne');
            }
        };
        $this->container->get(SettingsInterface::class)->set(SettingKey::ChatbotEnabled, true);
        $logs = sys_get_temp_dir() . '/pv-chatbot-' . bin2hex(random_bytes(4));
        $middleware = new KnowledgeRefreshMiddleware(
            $this->container->get(SettingsInterface::class),
            new KnowledgeBuilder([$broken], $passages, $locales),
            new Logger($logs),
        );
        $request = $this->makeRequest('POST', '/admin/textes/contact')
            ->withAttribute('_route_role', 'admin')
            ->withAttribute('_route', 'admin_texts_update');
        $response = $middleware->process(
            $request,
            static fn (): Response => new RedirectResponse('/admin/textes/contact'),
        );
        self::assertSame(302, $response->statusCode());
        array_map(unlink(...), glob($logs . '/*') ?: []);
        is_dir($logs) && rmdir($logs);
        $this->container->get(KnowledgeBuilder::class)->rebuild();

        self::assertSame([], $this->container->get(PassageSearch::class)->find('fr', []));
        $messages = $this->container->get(PromptBuilder::class)->build('fr', '', [], [
            ['role' => 'visitor', 'body' => 'Bonjour'],
            ['role' => 'assistant', 'body' => 'Bonjour'],
        ], 'Et ensuite ?');
        self::assertSame(['system', 'user', 'assistant', 'user'], array_column($messages, 'role'));

        $replies = $this->container->get(ReplyBuilder::class);
        foreach (['/creation-site-web', '/boutique-en-ligne', '/maintenance', '/absente'] as $url) {
            $replies->answer('Réponse', 'fr', [['url' => $url]], true);
        }
        $shop = $this->container->get(ServicePages::class)->findByCode('shop')['slug'] ?? '';
        $replies->answer('Réponse', 'fr', [['url' => '/' . $shop]], false);
        $written = $this->container->get(WrittenAnswers::class);
        self::assertNotNull($written->match(null, $written->question('boutique', 'fr'), 'fr'));
    }

    public function testVisitorRefusals(): void
    {
        $this->container->get(SettingsInterface::class)->set(SettingKey::ChatbotEnabled, true);
        $json = static fn (array $body): Request => new Request('POST', '/chatbot-ask', headers: ['content-type' => 'application/json', 'accept' => 'application/json'], body: (string) json_encode($body), remoteAddr: '127.0.0.1');
        self::assertSame(422, $this->container->get(ChatbotController::class)->ask($json([]))->statusCode());
        self::assertSame(200, $this->container->get(ChatbotLeadController::class)->submit($json(['website' => 'robot']))->statusCode());
        self::assertFalse($this->container->get(ChatLeadForm::class)->handle($json([]))->isValid());

        // Une relance sans mot porteur reprend ceux de la question précédente.
        $ask = fn (array $body): array => (array) json_decode($this->container->get(ChatbotController::class)->ask($json($body))->content(), true);
        $first = $ask(['question' => 'Proposez-vous la maintenance ?']);
        self::assertNotEmpty($ask(['question' => 'Et alors ?', 'conversation' => $first['conversation'] ?? null]));
    }
}
