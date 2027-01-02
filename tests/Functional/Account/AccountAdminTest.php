<?php

declare(strict_types=1);

namespace App\Tests\Functional\Account;

use App\Account\Controller\Admin\AccountController;
use App\Account\Dto\AccountInput;
use App\Account\Entity\Account;
use App\Account\Security\TotpGenerator;
use App\Account\Service\AccountManager;
use App\Core\Http\HttpException;
use App\Core\Security\AccountRole;

final class AccountAdminTest extends AccountTestCase
{
    private Account $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->makeAccount();
        $this->current->set($this->admin);
    }

    private function controller(): AccountController
    {
        return $this->container->get(AccountController::class);
    }

    private function manager(): AccountManager
    {
        return $this->container->get(AccountManager::class);
    }

    /**
     * @param array<string, string> $overrides
     * @return array<string, string>
     */
    private function form(array $overrides = []): array
    {
        return $overrides + [
            'display_name' => 'Nouveau Membre',
            'email' => 'new_' . bin2hex(random_bytes(5)) . '@example.invalid',
            'role' => 'editor',
            'password' => self::PASSWORD,
            'password_confirm' => self::PASSWORD,
        ];
    }

    public function testListFiltersBySearchAndStatus(): void
    {
        $inactive = $this->makeAccount(AccountRole::Editor, active: false);

        $all = $this->controller()->index($this->request(query: ['q' => $inactive->email]));
        self::assertStringContainsString($inactive->email, $all->content());
        $active = $this->controller()->index($this->request(query: ['q' => $inactive->email, 'status' => 'active']));
        self::assertStringNotContainsString('/admin/comptes/' . $inactive->id . '"', $active->content());
        $off = $this->controller()->index($this->request(query: ['status' => 'inactive']));
        self::assertStringContainsString($inactive->email, $off->content());
    }

    public function testCreation(): void
    {
        self::assertSame(200, $this->controller()->showNew($this->request())->statusCode());

        $invalid = $this->form(['display_name' => 'A', 'email' => 'x', 'role' => 'roi', 'password' => 'court']);
        self::assertSame(422, $this->controller()->create($this->request($invalid))->statusCode());
        $mismatch = $this->form(['password_confirm' => 'Autre-chose-987']);
        self::assertSame(422, $this->controller()->create($this->request($mismatch))->statusCode());
        $taken = $this->form(['email' => $this->admin->email]);
        self::assertSame(422, $this->controller()->create($this->request($taken))->statusCode());

        $valid = $this->form();
        self::assertSame(302, $this->controller()->create($this->request($valid))->statusCode());
        $created = $this->accounts->findByEmail($valid['email']);
        self::assertNotNull($created);
        $this->track($created->id);

        $withoutPassword = $this->manager()->create(new AccountInput('Sans Passe', 'sans@example.invalid', AccountRole::Editor, null));
        self::assertSame('account.error.password_length', $withoutPassword['error'] ?? '');
    }

    public function testEditionAndUnknownAccount(): void
    {
        $other = $this->makeAccount(AccountRole::Editor);
        $page = $this->controller()->showEdit($this->request(query: ['supprimer' => '1']), ['id' => (string) $other->id]);
        self::assertStringContainsString($other->email, $page->content());

        try {
            $this->controller()->showEdit($this->request(), ['id' => '0']);
            self::fail('Un compte inconnu doit répondre 404.');
        } catch (HttpException $exception) {
            self::assertSame(404, $exception->statusCode());
        }

        $params = ['id' => (string) $other->id];
        $bad = $this->form(['email' => 'x']);
        self::assertSame(422, $this->controller()->update($this->request($bad), $params)->statusCode());
        $taken = $this->form(['email' => $this->admin->email]);
        self::assertSame(422, $this->controller()->update($this->request($taken), $params)->statusCode());

        $edit = $this->form(['email' => $other->email, 'display_name' => 'Renommé', 'password' => '', 'password_confirm' => '']);
        self::assertSame(302, $this->controller()->update($this->request($edit), $params)->statusCode());
        self::assertSame('Renommé', $this->reload($other->id)->displayName);
    }

    public function testChangingOwnPasswordKeepsTheSession(): void
    {
        $edit = $this->form([
            'email' => $this->admin->email,
            'role' => 'admin',
            'password' => 'Nouveau-mot-de-passe-9',
            'password_confirm' => 'Nouveau-mot-de-passe-9',
        ]);
        $this->controller()->update($this->request($edit), ['id' => (string) $this->admin->id]);
        self::assertTrue(password_verify('Nouveau-mot-de-passe-9', $this->reload($this->admin->id)->passwordHash));
        self::assertSame($this->admin->id, $this->current->id());
    }

    public function testToggleAndDelete(): void
    {
        $other = $this->makeAccount(AccountRole::Editor);
        $params = ['id' => (string) $other->id];
        $self = ['id' => (string) $this->admin->id];

        $this->controller()->update($this->request(['action' => 'toggle_active']), $params);
        self::assertFalse($this->reload($other->id)->isActive);
        self::assertSame('account.toast.disabled', $this->session->consumeFlash('admin_toast'));
        $this->controller()->update($this->request(['action' => 'toggle_active']), $params);
        self::assertSame('account.toast.enabled', $this->session->consumeFlash('admin_toast'));

        $this->controller()->update($this->request(['action' => 'toggle_active']), $self);
        self::assertSame('account.error.cannot_disable_self', $this->session->consumeFlash('admin_toast'));
        $this->controller()->update($this->request(['action' => 'delete']), $self);
        self::assertSame('account.error.cannot_delete_self', $this->session->consumeFlash('admin_toast'));

        $this->controller()->update($this->request(['action' => 'delete']), $params);
        self::assertNull($this->accounts->findById($other->id));
    }

    public function testTheLastAdministratorIsProtected(): void
    {
        $this->onlyAdmin($this->admin);
        $actor = $this->admin->id + 100000;

        self::assertSame(1, $this->accounts->countActiveAdmins());
        $demote = new AccountInput('X Y', $this->admin->email, AccountRole::Editor, null);
        self::assertSame('account.error.last_admin', $this->manager()->update($this->admin, $demote, $actor)['error'] ?? '');
        self::assertSame('account.error.last_admin', $this->manager()->setActive($this->admin, false, $actor)['error'] ?? '');
        self::assertSame('account.error.last_admin', $this->manager()->delete($this->admin, $actor)['error'] ?? '');
    }

    public function testTotpManagementByTheManager(): void
    {
        $account = $this->makeAccount(AccountRole::Editor);
        self::assertFalse($this->manager()->disableTotp($account, self::PASSWORD, $this->code()));
        self::assertFalse($this->manager()->enableTotp($account, self::SECRET, $this->wrongCode()));
        self::assertTrue($this->manager()->enableTotp($account, self::SECRET, $this->code(-1)));

        $enabled = $this->reload($account->id);
        self::assertFalse($this->manager()->disableTotp($enabled, 'faux', $this->code()));
        self::assertFalse($this->manager()->disableTotp($enabled, self::PASSWORD, $this->wrongCode()));
        self::assertTrue($this->manager()->disableTotp($enabled, self::PASSWORD, $this->code(1)));

        self::assertFalse($this->manager()->resetTotp($this->admin, $this->admin, self::PASSWORD));
        self::assertFalse($this->manager()->resetTotp($account, $this->admin, 'faux'));
        self::assertTrue($this->manager()->resetTotp($account, $this->admin, self::PASSWORD));
    }

    public function testTotpGeneratorEdges(): void
    {
        $totp = new TotpGenerator();
        self::assertSame(32, strlen($totp->generateSecret()));
        self::assertNotSame('', $totp->generateSecret(1));
        self::assertSame('ABCD EFGH', $totp->formatSecret('abcd-efgh'));
        self::assertStringStartsWith('otpauth://totp/', $totp->provisioningUri(self::SECRET, 'a@b.fr'));
        self::assertStringStartsWith('data:image/svg+xml', $totp->qrCodeDataUri('otpauth://totp/x'));
        self::assertNull($totp->verify(self::SECRET, '12'));
        self::assertNull($totp->verify('', '123456'));
        // Vecteur de la RFC 6238 à t = 59 s.
        self::assertSame(1, $totp->verify(self::SECRET, '287082', 59));

        $this->expectException(\InvalidArgumentException::class);
        $totp->generateSecret(0);
    }

    public function testEntityInitials(): void
    {
        self::assertSame('CE', $this->admin->initials());
        $this->accounts->update($this->admin->id, $this->admin->email, '', AccountRole::Admin, true);
        self::assertSame('AC', $this->reload($this->admin->id)->initials());
    }
}
