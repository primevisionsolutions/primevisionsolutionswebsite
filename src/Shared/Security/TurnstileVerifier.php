<?php

declare(strict_types=1);

namespace App\Shared\Security;

use App\Core\Http\Request;
use App\Core\Http\SafeHttpClient;
use App\Core\Log\Logger;
use Throwable;

/**
 * Vérifie le jeton Cloudflare Turnstile. Sans clé, accepte uniquement en local avec avertissement journalisé.
 */
final class TurnstileVerifier implements HumanVerifierInterface
{
    private const string VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function __construct(
        private readonly string $secretKey,
        private readonly string $env,
        private readonly SafeHttpClient $httpClient,
        private readonly Logger $logger,
    ) {
    }

    public function verify(Request $request): bool
    {
        if ($this->secretKey === '') {
            if ($this->env === 'local') {
                $this->logger->warning('Clé secrète Turnstile absente en local : vérification ignorée.');

                return true;
            }

            $this->logger->error('Clé secrète Turnstile absente : soumission refusée.', ['env' => $this->env]);

            return false;
        }

        $token = $this->extractToken($request);
        if ($token === '') {
            return false;
        }

        try {
            $payload = [
                'secret' => $this->secretKey,
                'response' => $token,
            ];
            $ip = $request->ip();
            if ($ip !== '') {
                $payload['remoteip'] = $ip;
            }
            $response = $this->httpClient->postForm(self::VERIFY_URL, $payload);
            if ($response['status'] !== 200) {
                return false;
            }
            $decoded = json_decode($response['body'], true);

            return is_array($decoded) && ($decoded['success'] ?? false) === true;
        } catch (Throwable $exception) {
            $this->logger->error('Échec de vérification Turnstile.', ['class' => $exception::class]);

            return false;
        }
    }

    private function extractToken(Request $request): string
    {
        $postToken = $request->post('cf-turnstile-response');
        if (is_string($postToken) && trim($postToken) !== '') {
            return trim($postToken);
        }

        $json = $request->json();
        if (is_array($json) && is_string($json['cf-turnstile-response'] ?? null)) {
            return trim($json['cf-turnstile-response']);
        }

        return '';
    }
}
