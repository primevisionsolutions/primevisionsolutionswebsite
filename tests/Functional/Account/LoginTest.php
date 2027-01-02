<?php

declare(strict_types=1);

namespace App\Tests\Functional\Account;

use App\Account\Controller\Admin\LoginController;
use App\Account\Middleware\AccessMiddleware;
use App\Account\Security\Authenticator;
use App\Account\Security\CurrentAccount;
use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\AccountRole;
use App\Shared\Security\HumanVerifierInterface;

final class LoginTest extends AccountTestCase
{
    private function login(): LoginController
    {
        return $this->container->get(LoginController::class);
    }

    public function testFormIsShownWhenSignedOutAndRedirectsWhenSignedIn(): void
    {
        $this->session->flash('login_error', 'admin.login.invalid');
        $this->session->flash('login_email', 'memo@example.invalid');
        $response = $this->login()->showLogin($this->request());
        self::assertSame(200, $response->statusCode());
        self::assertStringContainsString('memo@example.invalid', $response->content());

        $this->current->set($this->makeAccount());
        self::assertSame('/admin', $this->login()->showLogin($this->request())->headers()['Location']);
    }

    public function testRefusedHumanVerificationStopsTheAttempt(): void
    {
        $this->override(HumanVerifierInterface::class, new class () implements HumanVerifierInterface {
            public function verify(Request $request): bool
            {
                return false;
            }
        });
        self::assertSame(400, $this->login()->submitLogin($this->request(['email' => 'a@b.fr']))->statusCode());
    }

    public function testPasswordOutcomes(): void
    {
        $account = $this->makeAccount();
        $inactive = $this->makeAccount(active: false);
        $controller = $this->login();

        foreach ([[$account->email, 'faux'], ['inconnu@example.invalid', self::PASSWORD], [$inactive->email, self::PASSWORD], ['', '']] as [$email, $password]) {
            $response = $controller->submitLogin($this->request(['email' => $email, 'password' => $password]));
            self::assertSame(401, $response->statusCode());
        }

        $ok = $controller->submitLogin($this->request(['email' => $account->email, 'password' => self::PASSWORD]));
        self::assertSame('/admin', $ok->headers()['Location']);
        self::assertSame($account->id, $this->current->id());
    }

    public function testRepeatedFailuresAreRateLimited(): void
    {
        $account = $this->makeAccount();
        $status = 0;
        for ($i = 0; $i < 40 && $status !== 429; $i++) {
            $status = $this->login()->submitLogin($this->request(['email' => $account->email, 'password' => 'faux']))->statusCode();
        }
        self::assertSame(429, $status);
    }

    public function testAccountLimitAloneAlsoBlocks(): void
    {
        $account = $this->makeAccount();
        $status = 0;
        for ($i = 0; $i < 60 && $status !== 429; $i++) {
            $request = $this->request(['email' => $account->email, 'password' => 'faux'], ip: '10.0.' . $i . '.1');
            $status = $this->login()->submitLogin($request)->statusCode();
        }
        self::assertSame(429, $status);
    }

    public function testOutdatedPasswordHashIsRefreshedAtLogin(): void
    {
        $account = $this->makeAccount();
        $weak = password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]);
        $this->accounts->updatePassword($account->id, $weak);

        $this->login()->submitLogin($this->request(['email' => $account->email, 'password' => self::PASSWORD]));

        self::assertNotSame($weak, $this->reload($account->id)->passwordHash);
    }

    public function testTwoFactorLogin(): void
    {
        $account = $this->makeAccount(totp: true);
        $controller = $this->login();
        $authenticator = $this->container->get(Authenticator::class);

        self::assertNull($authenticator->pendingAccount());
        self::assertSame('/admin/connexion', $controller->showCode($this->request())->headers()['Location']);
        self::assertSame('/admin/connexion', $controller->submitCode($this->request(['code' => '000000']))->headers()['Location']);

        $step = $controller->submitLogin($this->request(['email' => $account->email, 'password' => self::PASSWORD]));
        self::assertSame('/admin/connexion/code', $step->headers()['Location']);
        self::assertSame($account->id, $authenticator->pendingAccount()?->id);
        self::assertSame(200, $controller->showCode($this->request())->statusCode());
        self::assertSame(401, $controller->submitCode($this->request(['code' => $this->wrongCode()]))->statusCode());

        $done = $controller->submitCode($this->request(['code' => $this->code()]));
        self::assertSame('/admin', $done->headers()['Location']);
        self::assertSame($account->id, $this->current->id());
    }

    public function testPendingCodeExpiresAndCanBeCancelled(): void
    {
        $account = $this->makeAccount(totp: true);
        $controller = $this->login();
        $credentials = ['email' => $account->email, 'password' => self::PASSWORD];

        $controller->submitLogin($this->request($credentials));
        $this->session->set(Authenticator::SESSION_PENDING_AT, time() - 4000);
        self::assertSame('/admin/connexion', $controller->showCode($this->request())->headers()['Location']);
        self::assertSame('admin.login.code_expired', $this->session->consumeFlash('login_error'));

        $controller->submitLogin($this->request($credentials));
        $this->session->set(Authenticator::SESSION_PENDING_AT, time() - 4000);
        $controller->submitCode($this->request(['code' => $this->code()]));
        self::assertSame('admin.login.code_expired', $this->session->consumeFlash('login_error'));

        $controller->submitLogin($this->request($credentials));
        $controller->submitCode($this->request(['action' => 'cancel']));
        self::assertNull($this->session->get(Authenticator::SESSION_PENDING_ID));

        $controller->submitLogin($this->request($credentials));
        $this->accounts->updateTotp($account->id, null);
        self::assertSame(Authenticator::RESULT_MISSING, $this->container->get(Authenticator::class)->pendingStatus());
    }

    public function testCodeAttemptsAreRateLimited(): void
    {
        $account = $this->makeAccount(totp: true);
        $controller = $this->login();
        $controller->submitLogin($this->request(['email' => $account->email, 'password' => self::PASSWORD]));
        $status = 0;
        for ($i = 0; $i < 40 && $status !== 429; $i++) {
            $status = $controller->submitCode($this->request(['code' => $this->wrongCode()]))->statusCode();
        }
        self::assertSame(429, $status);
    }

    public function testLogoutClearsTheSession(): void
    {
        $this->current->set($this->makeAccount());
        self::assertSame('/admin/connexion', $this->login()->logout($this->request(['x' => '1']))->headers()['Location']);
        self::assertNull($this->current->account());
    }

    public function testCurrentAccountRejectsStaleSessions(): void
    {
        $account = $this->makeAccount();
        $fresh = fn (): CurrentAccount => new CurrentAccount($this->session, $this->accounts, 'test');

        self::assertNull((new CurrentAccount($this->session, $this->accounts))->account(), 'Aucun compte en console.');
        self::assertNull($fresh()->account());

        $this->current->set($account);
        $other = $fresh();
        self::assertSame($account->id, $other->account()?->id);
        self::assertSame($account->id, $other->account()?->id);

        $this->session->set(CurrentAccount::SESSION_LAST_ACTIVITY, time() - 9000);
        self::assertNull($fresh()->account());

        $this->current->set($account);
        $this->accounts->updatePassword($account->id, password_hash('Autre-mot-de-passe-1', PASSWORD_DEFAULT));
        self::assertNull($fresh()->account());

        $this->current->set($this->reload($account->id));
        $this->accounts->delete($account->id);
        self::assertNull($fresh()->account());
    }

    public function testAccessMiddlewareAppliesRoles(): void
    {
        $middleware = $this->container->get(AccessMiddleware::class);
        $next = static fn (Request $r): Response => Response::html('ok');
        $admin = $this->request()->withAttribute('_route_role', AccountRole::Admin);

        self::assertSame('ok', $middleware->process($this->request(), $next)->content());
        self::assertSame(302, $middleware->process($admin, $next)->statusCode());

        $this->current->set($this->makeAccount(AccountRole::Admin));
        self::assertSame('ok', $middleware->process($admin, $next)->content());

        $this->current->set($this->makeAccount(AccountRole::Editor));
        $this->expectException(HttpException::class);
        $middleware->process($admin, $next);
    }
}
