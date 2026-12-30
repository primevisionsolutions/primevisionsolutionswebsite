<?php

declare(strict_types=1);

namespace App\Account\Controller\Admin;

use App\Account\Dto\AccountInput;
use App\Account\Entity\Account;
use App\Account\Form\AccountForm;
use App\Account\Repository\AccountRepository;
use App\Account\Security\CurrentAccount;
use App\Account\Service\AccountManager;
use App\Core\Http\HttpException;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\AccountRole;
use App\Core\Session\Session;
use App\Core\View\ViewFactory;

/**
 * Gère la liste et la fiche d'édition des comptes d'administration (/admin/comptes).
 */
final class AccountController
{
    public function __construct(
        private readonly AccountRepository $accountRepository,
        private readonly AccountForm $accountForm,
        private readonly AccountManager $accountManager,
        private readonly CurrentAccount $currentAccount,
        private readonly ViewFactory $views,
        private readonly Session $session,
    ) {
    }

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $statusFilter = (string) $request->query('status', '');
        $activeOnly = match ($statusFilter) {
            'active' => true,
            'inactive' => false,
            default => null,
        };

        $accounts = $this->accountRepository->findAll($search !== '' ? $search : null, $activeOnly);
        $html = $this->views->create($request)->render('admin/account/index', [
            'accounts' => $accounts,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'toast' => $this->session->consumeFlash('admin_toast'),
            'currentAccountId' => $this->currentAccount->id(),
        ]);

        return Response::html($html);
    }

    public function showNew(Request $request): Response
    {
        return $this->renderEdit($request, null, [
            'display_name' => '',
            'email' => '',
            'role' => AccountRole::Editor->value,
        ], []);
    }

    public function create(Request $request): Response
    {
        $result = $this->accountForm->handle($request, true);
        if (!$result->isValid()) {
            return $this->renderEdit($request, null, $result->old(), $result->errors(), 422);
        }

        /** @var AccountInput $input */
        $input = $result->data();
        $outcome = $this->accountManager->create($input);
        if (!$outcome['ok']) {
            return $this->renderEdit($request, null, [
                'display_name' => $input->displayName,
                'email' => $input->email,
                'role' => $input->role->value,
            ], ['email' => $outcome['error'] ?? 'account.error.generic'], 422);
        }

        $this->session->flash('admin_toast', 'account.toast.created');

        return new RedirectResponse('/admin/comptes');
    }

    /**
     * @param array<string, string> $params
     */
    public function showEdit(Request $request, array $params): Response
    {
        $account = $this->requireAccount((int) ($params['id'] ?? 0));
        $confirmDelete = $account->id !== $this->currentAccount->id()
            && (string) $request->query('supprimer', '') === '1';

        return $this->renderEdit($request, $account, [
            'display_name' => $account->displayName,
            'email' => $account->email,
            'role' => $account->role->value,
        ], [], 200, $confirmDelete);
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        $target = $this->requireAccount((int) ($params['id'] ?? 0));
        $actorId = $this->currentAccount->id() ?? 0;
        $action = (string) $request->post('action', 'save');

        if ($action === 'toggle_active') {
            return $this->handleToggleActive($target, $actorId);
        }
        if ($action === 'delete') {
            return $this->handleDelete($target, $actorId);
        }

        $result = $this->accountForm->handle($request, false);
        if (!$result->isValid()) {
            return $this->renderEdit($request, $target, $result->old(), $result->errors(), 422);
        }

        /** @var AccountInput $input */
        $input = $result->data();
        $outcome = $this->accountManager->update($target, $input, $actorId);
        if (!$outcome['ok']) {
            return $this->renderEdit($request, $target, [
                'display_name' => $input->displayName,
                'email' => $input->email,
                'role' => $input->role->value,
            ], ['form' => $outcome['error'] ?? 'account.error.generic'], 422);
        }

        if ($target->id === $actorId && $input->password !== null && $input->password !== '') {
            $refreshed = $this->accountRepository->findById($target->id);
            if ($refreshed !== null) {
                $this->session->regenerate();
                $this->currentAccount->set($refreshed);
            }
        }

        $this->session->flash('admin_toast', 'account.toast.updated');

        return new RedirectResponse('/admin/comptes/' . $target->id);
    }

    private function handleToggleActive(Account $target, int $actorId): Response
    {
        $outcome = $this->accountManager->setActive($target, !$target->isActive, $actorId);
        if (!$outcome['ok']) {
            $this->session->flash('admin_toast', $outcome['error'] ?? 'account.error.generic');
        } else {
            $this->session->flash('admin_toast', $target->isActive ? 'account.toast.disabled' : 'account.toast.enabled');
        }

        return new RedirectResponse('/admin/comptes/' . $target->id);
    }

    private function handleDelete(Account $target, int $actorId): Response
    {
        $outcome = $this->accountManager->delete($target, $actorId);
        if (!$outcome['ok']) {
            $this->session->flash('admin_toast', $outcome['error'] ?? 'account.error.generic');

            return new RedirectResponse('/admin/comptes/' . $target->id);
        }

        $this->session->flash('admin_toast', 'account.toast.deleted');

        return new RedirectResponse('/admin/comptes');
    }

    private function requireAccount(int $id): Account
    {
        $account = $id > 0 ? $this->accountRepository->findById($id) : null;
        if ($account === null) {
            throw new HttpException(404, 'Compte introuvable.');
        }

        return $account;
    }

    /**
     * @param array<string, mixed> $values
     * @param array<string, string> $errors
     */
    private function renderEdit(
        Request $request,
        ?Account $account,
        array $values,
        array $errors,
        int $status = 200,
        bool $confirmDelete = false,
    ): Response {
        $html = $this->views->create($request)->render('admin/account/edit', [
            'account' => $account,
            'values' => $values,
            'errors' => $errors,
            'toast' => $this->session->consumeFlash('admin_toast'),
            'isSelf' => $account !== null && $account->id === $this->currentAccount->id(),
            'confirmDelete' => $confirmDelete,
        ]);

        return Response::html($html, $status);
    }
}
