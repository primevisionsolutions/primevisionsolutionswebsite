<?php

declare(strict_types=1);

namespace App\Tests\Functional\Career;

use App\Account\Contract\CurrentAccountInterface;
use App\Career\Contract\CvStorageInterface;
use App\Career\Controller\Site\JobOfferController;
use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Shared\Security\HumanVerifierInterface;
use ReflectionProperty;

final class ApplyTest extends CareerTestCase
{
    private function controller(): JobOfferController
    {
        return $this->container->get(JobOfferController::class);
    }

    private function override(string $id, object $instance): void
    {
        $property = new ReflectionProperty($this->container, 'instances');
        /** @var array<string, object> $instances */
        $instances = $property->getValue($this->container);
        $instances[$id] = $instance;
        $property->setValue($this->container, $instances);
    }

    private function signOut(): void
    {
        $this->override(CurrentAccountInterface::class, new class () implements CurrentAccountInterface {
            public function id(): ?int
            {
                return null;
            }

            public function account(): ?\App\Account\Entity\Account
            {
                return null;
            }
        });
    }

    private function statusOf(callable $call): int
    {
        try {
            return $call()->statusCode();
        } catch (HttpException $exception) {
            return $exception->statusCode();
        }
    }

    public function testShowingOffers(): void
    {
        $online = $this->makeOffer();
        $page = $this->controller()->show($this->request(), ['slug' => $online]);
        self::assertSame(200, $page->statusCode());
        self::assertStringContainsString('JobPosting', $page->content());

        $closed = $this->makeOffer('closed');
        self::assertSame('/carrieres', $this->controller()->show($this->request(), ['slug' => $closed])->headers()['Location']);

        $draft = $this->makeOffer('draft');
        $preview = $this->controller()->show($this->request(), ['slug' => $draft]);
        self::assertStringContainsString('no-store', $preview->headers()['Cache-Control']);

        $empty = $this->makeOffer(translated: false);
        self::assertSame(404, $this->statusOf(fn () => $this->controller()->show($this->request(), ['slug' => $empty])));
        self::assertSame(404, $this->statusOf(fn () => $this->controller()->show($this->request(), ['slug' => 't-inconnue'])));
    }

    public function testDraftsAreHiddenFromVisitors(): void
    {
        $this->signOut();
        $draft = $this->makeOffer('draft');

        self::assertSame(404, $this->statusOf(fn () => $this->controller()->show($this->request(), ['slug' => $draft])));
    }

    public function testApplyingToUnavailableOffers(): void
    {
        $post = $this->request('POST', $this->applicationPost());
        self::assertSame(404, $this->statusOf(fn () => $this->controller()->apply($post, ['slug' => 't-inconnue'])));
        self::assertSame(303, $this->statusOf(fn () => $this->controller()->apply($post, ['slug' => $this->makeOffer('closed')])));
        self::assertSame(404, $this->statusOf(fn () => $this->controller()->apply($post, ['slug' => $this->makeOffer('draft')])));
    }

    public function testSuccessfulApplicationSendsBothMailsAndShowsTheReference(): void
    {
        $slug = $this->makeOffer();
        $post = $this->applicationPost();
        $response = $this->controller()->apply($this->request('POST', $post, cv: $this->cv()), ['slug' => $slug]);

        self::assertSame(303, $response->statusCode());
        self::assertCount(2, $this->sentMails);
        $row = $this->db->fetchOne('SELECT * FROM job_application WHERE email = :e', ['e' => $post['email']]);
        self::assertSame(1, (int) ($row['admin_mail_sent'] ?? 0));
        self::assertNotNull($this->container->get(CvStorageInterface::class)->resolvePath((string) $row['cv_stored_name']));

        $confirmed = $this->controller()->show($this->request(query: ['envoye' => '1']), ['slug' => $slug]);
        self::assertStringContainsString((string) $row['reference'], $confirmed->content());
    }

    public function testRefusals(): void
    {
        $slug = $this->makeOffer();
        $apply = fn (Request $r): int => $this->statusOf(fn () => $this->controller()->apply($r, ['slug' => $slug]));

        self::assertSame(303, $apply($this->request('POST', ['website' => 'robot'] + $this->applicationPost())));
        $this->clearRateLimits();

        $bad = [
            'prenom' => '', 'nom' => str_repeat('n', 101), 'email' => 'x', 'telephone' => 'abc',
            'message' => str_repeat('m', 2600), 'consentement' => '', 'civilite' => ['tableau'],
        ];
        self::assertSame(422, $apply($this->request('POST', $bad)));
        self::assertSame(422, $apply($this->request('POST', ['message' => ['x']] + $bad)));

        $status = 0;
        for ($i = 0; $i < 40 && $status !== 429; $i++) {
            $status = $apply($this->request('POST', $this->applicationPost()));
        }
        self::assertSame(429, $status);
        $this->clearRateLimits();
    }

    public function testHumanVerificationIsRequired(): void
    {
        $this->override(HumanVerifierInterface::class, new class () implements HumanVerifierInterface {
            public function verify(Request $request): bool
            {
                return false;
            }
        });
        $slug = $this->makeOffer();

        self::assertSame(422, $this->controller()->apply($this->request('POST', $this->applicationPost()), ['slug' => $slug])->statusCode());
    }

    public function testStorageFailureIsReported(): void
    {
        $slug = $this->makeOffer();
        \App\Tests\Support\Fakes::set('App\\Career\\Service\\move_uploaded_file', static fn (): bool => false);
        $response = $this->controller()->apply($this->request('POST', $this->applicationPost(), cv: $this->cv()), ['slug' => $slug]);

        self::assertSame(500, $response->statusCode());
        self::assertSame([], $this->sentMails);
    }
}
