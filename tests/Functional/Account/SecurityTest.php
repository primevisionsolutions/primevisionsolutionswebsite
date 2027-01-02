<?php

declare(strict_types=1);

namespace App\Tests\Functional\Account;

use App\Account\Controller\Admin\SecurityController;
use App\Account\Entity\Account;
use App\Account\Security\LoginLimiter;
use App\Account\Service\TwoFactorManager;
use App\Core\Security\AccountRole;
use App\Shared\Security\SecretCipher;

final class SecurityTest extends AccountTestCase
{
    private Account $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->makeAccount();
        $this->current->set($this->admin);
    }

    private function controller(): SecurityController
    {
        return $this->container->get(SecurityController::class);
    }

    private function manager(): TwoFactorManager
    {
        return $this->container->get(TwoFactorManager::class);
    }

    /** Épuise la limite de tentatives de ce compte. */
    private function exhaust(Account $account): void
    {
        $limiter = $this->container->get(LoginLimiter::class);
        for ($i = 0; $i < 100 && $limiter->consume('127.0.0.1', $account->email); $i++) {
        }
    }

    public function testEveryActionRequiresAnAccount(): void
    {
        $this->current->clear();
        $controller = $this->controller();
        foreach (['index', 'changePassword', 'enableTotp', 'disableTotp'] as $action) {
            self::assertSame(302, $controller->{$action}($this->request(['x' => '1']))->statusCode(), $action);
        }
        self::assertSame(302, $controller->resetColleagueTotp($this->request(['x' => '1']), ['id' => '1'])->statusCode());
    }

    public function testPageShowsPanelsAndToasts(): void
    {
        $this->session->flash('admin_toast', 'admin.security.totp.toast.enabled');
        $response = $this->controller()->index($this->request(query: ['panneau' => 'act', 'reinitialiser' => '3']));
        self::assertSame(200, $response->statusCode());
        self::assertSame('no-store', $response->headers()['Cache-Control']);

        $this->session->flash('admin_toast_raw', 'Message brut de test');
        self::assertStringContainsString('Message brut de test', $this->controller()->index($this->request())->content());
    }

    public function testPasswordChange(): void
    {
        $change = fn (string $current, string $new, ?string $confirm = null): int => $this->controller()->changePassword(
            $this->request(['current_password' => $current, 'new_password' => $new, 'confirm_password' => $confirm ?? $new]),
        )->statusCode();

        self::assertSame(422, $change('', 'court', 'autre'));
        self::assertSame(422, $change(self::PASSWORD, str_repeat('a', 300)));
        self::assertSame(422, $change('faux-mot-de-passe', 'Un-nouveau-mot-de-passe'));
        self::assertSame(422, $change(self::PASSWORD, self::PASSWORD));
        self::assertSame(302, $change(self::PASSWORD, 'Un-nouveau-mot-de-passe'));
        self::assertSame($this->admin->id, $this->current->id());

        $this->exhaust($this->admin);
        self::assertSame(429, $change('Un-nouveau-mot-de-passe', 'Encore-un-autre-passe'));
    }

    public function testEnablingTwoFactor(): void
    {
        $enable = fn (string $code): int => $this->controller()->enableTotp($this->request(['code' => $code]))->statusCode();

        // Aucun secret préparé.
        self::assertSame(422, $enable($this->code()));

        $setup = $this->manager()->prepareSetup($this->admin);
        self::assertNotNull($setup);
        self::assertSame($setup['rawSecret'], $this->manager()->prepareSetup($this->admin)['rawSecret'] ?? '');
        $this->session->set('_totp_setup_secret', self::SECRET);

        self::assertSame(422, $enable($this->wrongCode()));
        self::assertSame(302, $enable($this->code()));
        self::assertTrue($this->reload($this->admin->id)->hasTotp());
        self::assertSame(409, $enable($this->code()));
    }

    public function testEnablingTwoFactorIsRateLimited(): void
    {
        $this->manager()->prepareSetup($this->admin);
        $this->exhaust($this->admin);
        self::assertSame(429, $this->controller()->enableTotp($this->request(['code' => '000000']))->statusCode());
        self::assertSame(302, $this->controller()->cancelTotpSetup($this->request(['x' => '1']))->statusCode());
        self::assertNull($this->session->get('_totp_setup_secret'));
    }

    public function testInvalidEncryptionKeyIsReported(): void
    {
        $this->override(SecretCipher::class, new SecretCipher('trop-court', 'TOTP_ENCRYPTION_KEY'));
        self::assertFalse($this->manager()->isEncryptionKeyValid());
        self::assertNull($this->manager()->prepareSetup($this->admin));

        $this->session->set('_totp_setup_secret', self::SECRET);
        $this->session->set('_totp_setup_account_id', $this->admin->id);
        $response = $this->controller()->enableTotp($this->request(['code' => $this->code()]));
        self::assertSame(422, $response->statusCode());

        $this->accounts->updateTotp($this->admin->id, 'illisible');
        $this->current->set($this->reload($this->admin->id));
        $disable = $this->request(['current_password' => self::PASSWORD, 'code' => $this->code()]);
        self::assertSame(422, $this->controller()->disableTotp($disable)->statusCode());
    }

    public function testDisablingTwoFactor(): void
    {
        $disable = fn (string $password, string $code): int => $this->controller()->disableTotp(
            $this->request(['current_password' => $password, 'code' => $code]),
        )->statusCode();

        self::assertSame(422, $disable(self::PASSWORD, $this->code()));

        $account = $this->makeAccount(totp: true);
        $this->current->set($account);
        self::assertSame(422, $disable('faux', $this->code()));
        self::assertSame(422, $disable(self::PASSWORD, $this->wrongCode()));
        self::assertSame(302, $disable(self::PASSWORD, $this->code()));
        self::assertFalse($this->reload($account->id)->hasTotp());

        $this->accounts->updateTotp($account->id, $this->container->get(SecretCipher::class)->encrypt(self::SECRET));
        $this->current->set($this->reload($account->id));
        $this->exhaust($account);
        self::assertSame(429, $disable(self::PASSWORD, $this->code()));
    }

    public function testResettingAColleague(): void
    {
        $colleague = $this->makeAccount(AccountRole::Editor, totp: true);
        $reset = fn (int $id, string $password = self::PASSWORD): int => $this->controller()->resetColleagueTotp(
            $this->request(['admin_password' => $password]),
            ['id' => (string) $id],
        )->statusCode();

        self::assertSame(403, $reset($this->admin->id));
        self::assertSame(404, $reset(999999));
        self::assertSame(422, $reset($colleague->id, 'faux'));
        self::assertSame(302, $reset($colleague->id));
        self::assertFalse($this->reload($colleague->id)->hasTotp());
        self::assertNotContains($this->admin->id, array_column($this->manager()->listColleagues($this->admin), 'id'));

        $other = $this->makeAccount(AccountRole::Editor, totp: true);
        $this->exhaust($this->admin);
        self::assertSame(429, $reset($other->id));

        $this->current->set($this->makeAccount(AccountRole::Editor));
        self::assertSame(403, $reset($other->id));
    }

    /** Une autre activation passe entre la lecture et l'écriture : l'écriture ne change rien. */
    public function testConcurrentActivation(): void
    {
        $this->manager()->prepareSetup($this->admin);
        $this->session->set('_totp_setup_secret', self::SECRET);
        $this->db->execute('CREATE TRIGGER account_freeze BEFORE UPDATE ON account FOR EACH ROW '
            . 'SET NEW.totp_secret = OLD.totp_secret, NEW.totp_last_step = OLD.totp_last_step, NEW.updated_at = OLD.updated_at');
        try {
            $result = $this->manager()->enable($this->admin, $this->code(), '127.0.0.1');
        } finally {
            $this->db->execute('DROP TRIGGER account_freeze');
        }

        self::assertSame(TwoFactorManager::RESULT_ALREADY_ENABLED, $result);
    }
}
