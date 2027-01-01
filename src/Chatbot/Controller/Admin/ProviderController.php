<?php

declare(strict_types=1);

namespace App\Chatbot\Controller\Admin;

use App\Chatbot\Dto\AiProviderInput;
use App\Chatbot\Entity\AiProvider;
use App\Chatbot\Form\AiProviderForm;
use App\Chatbot\Service\ChatbotScreen;
use App\Chatbot\Service\ProviderManager;
use App\Chatbot\Service\ProviderTester;
use App\Core\Form\FormResult;
use App\Core\Http\HttpException;
use App\Core\Http\JsonResponse;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Session\Session;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;

/**
 * Traite les actions sur un fournisseur d'IA.
 */
final class ProviderController
{
    public function __construct(
        private readonly ProviderManager $providers,
        private readonly AiProviderForm $form,
        private readonly ProviderTester $tester,
        private readonly ChatbotScreen $screen,
        private readonly Session $session,
        private readonly RequestInput $input,
        private readonly AdminTranslations $translations,
    ) {
    }

    public function create(Request $request): Response
    {
        $result = $this->form->handle($request);
        $data = $result->data();
        if (!$data instanceof AiProviderInput) {
            return $this->reject($request, 0, $result);
        }
        $this->providers->create($data);

        return $this->done('admin.chatbot.notice.added', $data->name);
    }

    /** @param array<string, string> $params */
    public function update(Request $request, array $params): Response
    {
        $provider = $this->provider($params);
        $result = $this->form->handle($request, $provider);
        $data = $result->data();
        if (!$data instanceof AiProviderInput) {
            return $this->reject($request, $provider->id, $result);
        }
        $this->providers->update($provider, $data);

        return $this->done('admin.chatbot.notice.updated', $data->name);
    }

    /** @param array<string, string> $params */
    public function delete(Request $request, array $params): Response
    {
        $provider = $this->provider($params);
        if ($this->input->postString($request, 'confirm') !== '1') {
            return new RedirectResponse('/admin/chatbot?supprimer=' . $provider->id);
        }
        $this->providers->delete($provider);

        return $this->done('admin.chatbot.notice.deleted', $provider->name);
    }

    /** @param array<string, string> $params */
    public function toggle(Request $request, array $params): Response
    {
        $this->providers->toggle($this->provider($params));

        return new RedirectResponse('/admin/chatbot');
    }

    /** @param array<string, string> $params */
    public function move(Request $request, array $params): Response
    {
        $step = $this->input->postString($request, 'direction') === 'monter' ? -1 : 1;
        $this->providers->move($this->provider($params), $step);

        return new RedirectResponse('/admin/chatbot');
    }

    /** @param array<string, string> $params */
    public function test(Request $request, array $params): Response
    {
        $provider = $this->provider($params);
        $result = $this->tester->test($provider);
        $ok = $result->failure === null;
        $message = $result->failure === null
            ? $this->translations->get('admin.chatbot.test.ok', [
                'duration' => number_format($result->durationMs / 1000, 1, ',', ' '),
            ])
            : $this->translations->get($result->failure->messageKey());

        if (str_contains((string) $request->header('Accept'), 'application/json')) {
            return new JsonResponse(['ok' => $ok, 'message' => $message], 200, ['Cache-Control' => 'no-store']);
        }
        $this->session->flash('chatbot_test', ['id' => $provider->id, 'ok' => $ok, 'message' => $message]);

        return new RedirectResponse('/admin/chatbot');
    }

    /** @param array<string, string> $params */
    private function provider(array $params): AiProvider
    {
        $provider = $this->providers->find((int) ($params['id'] ?? 0));
        if ($provider === null) {
            throw new HttpException(404, 'Fournisseur introuvable.');
        }

        return $provider;
    }

    private function reject(Request $request, int $id, FormResult $result): Response
    {
        $old = $result->old();

        return $this->screen->render($request, [
            'id' => $id,
            'name' => (string) ($old['name'] ?? ''),
            'base_url' => (string) ($old['base_url'] ?? ''),
            'model' => (string) ($old['model'] ?? ''),
            'daily_limit' => (string) ($old['daily_limit'] ?? ''),
            'error' => $result->errors()['form'] ?? '',
        ], 0, 422);
    }

    private function done(string $noticeKey, string $name): Response
    {
        $this->session->flash('chatbot_notice', ['key' => $noticeKey, 'name' => $name]);

        return new RedirectResponse('/admin/chatbot');
    }
}
