<?php

declare(strict_types=1);

namespace App\Chatbot\Controller\Admin;

use App\Chatbot\Repository\ChatConversationRepository;
use App\Chatbot\Service\ConversationKeeper;
use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View\ViewFactory;

/**
 * Lecture des conversations des visiteurs, sur le modèle liste et détail du dashboard.
 */
final class ConversationController
{
    public function __construct(
        private readonly ChatConversationRepository $repository,
        private readonly ViewFactory $views,
    ) {
    }

    public function index(Request $request): Response
    {
        return $this->render($request, 0);
    }

    /** @param array<string, string> $params */
    public function show(Request $request, array $params): Response
    {
        return $this->render($request, (int) ($params['id'] ?? 0));
    }

    private function render(Request $request, int $selected): Response
    {
        $this->repository->deleteOlderThan(ConversationKeeper::RETENTION_DAYS);
        $messages = $selected > 0 ? $this->repository->findMessages($selected) : [];
        if ($selected > 0 && $messages === []) {
            throw new HttpException(404, 'Conversation introuvable.');
        }

        return Response::html($this->views->create($request)->render('admin/chatbot/conversations', [
            'conversations' => $this->repository->findRecent(),
            'selected' => $selected,
            'messages' => $messages,
            'activeRoute' => 'admin_chatbot_index',
        ]));
    }
}
