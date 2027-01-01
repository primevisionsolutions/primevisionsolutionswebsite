<?php

declare(strict_types=1);

namespace App\Chatbot\Form;

use App\Chatbot\Dto\AiProviderInput;
use App\Chatbot\Entity\AiProvider;
use App\Chatbot\Service\ApiKeyVault;
use App\Chatbot\Service\ProviderUrlPolicy;
use App\Core\Form\FormResult;
use App\Core\Http\Request;
use App\Shared\Http\RequestInput;
use App\Shared\Security\UnsafeAddressException;

/**
 * Valide le panneau « fournisseur ». L'erreur, unique, est une clé de traduction sous « form ».
 */
final class AiProviderForm
{
    private const int MAX_NAME = 80;
    private const int MAX_MODEL = 190;
    private const int MAX_URL = 300;
    private const int MAX_DAILY_LIMIT = 100000;

    /** Caractères ASCII visibles seulement : la clé part dans un en-tête HTTP. */
    private const string KEY_PATTERN = '/\A[\x21-\x7E]{8,400}\z/';

    public function __construct(
        private readonly RequestInput $input,
        private readonly ProviderUrlPolicy $urlPolicy,
        private readonly ApiKeyVault $vault,
    ) {
    }

    public function handle(Request $request, ?AiProvider $existing = null): FormResult
    {
        $name = trim($this->input->postString($request, 'name'));
        $baseUrl = rtrim(trim($this->input->postString($request, 'base_url')), '/');
        $model = trim($this->input->postString($request, 'model'));
        $apiKey = trim($this->input->postString($request, 'api_key'));
        $limit = trim($this->input->postString($request, 'daily_limit'));

        $error = $this->nameError($name, $model)
            ?? $this->urlError($baseUrl)
            ?? $this->keyError($apiKey, $baseUrl, $existing)
            ?? $this->limitError($limit);
        if ($error !== null) {
            return FormResult::invalid(
                ['form' => $error],
                ['name' => $name, 'base_url' => $baseUrl, 'model' => $model, 'daily_limit' => $limit],
            );
        }

        return FormResult::valid(new AiProviderInput(
            $name,
            $baseUrl,
            $model,
            $apiKey,
            $limit === '' ? null : (int) $limit,
        ));
    }

    private function nameError(string $name, string $model): ?string
    {
        if ($name === '' || $model === '') {
            return 'admin.chatbot.error.name_model';
        }
        if (mb_strlen($name, 'UTF-8') > self::MAX_NAME || mb_strlen($model, 'UTF-8') > self::MAX_MODEL) {
            return 'admin.chatbot.error.too_long';
        }

        return null;
    }

    private function urlError(string $baseUrl): ?string
    {
        if (!str_starts_with($baseUrl, 'https://')) {
            return 'admin.chatbot.error.https';
        }
        if (strlen($baseUrl) > self::MAX_URL) {
            return 'admin.chatbot.error.unsafe_url';
        }
        try {
            $this->urlPolicy->pinnedAddress($baseUrl);
        } catch (UnsafeAddressException) {
            return 'admin.chatbot.error.unsafe_url';
        }

        return null;
    }

    private function keyError(string $apiKey, string $baseUrl, ?AiProvider $existing): ?string
    {
        if ($apiKey === '') {
            if ($existing === null) {
                return 'admin.chatbot.error.key_required';
            }

            // La clé actuelle ne doit pas partir vers un autre serveur que le sien.
            return $this->server($baseUrl) === $this->server($existing->baseUrl)
                ? null
                : 'admin.chatbot.error.key_new_host';
        }
        if (preg_match(self::KEY_PATTERN, $apiKey) !== 1) {
            return 'admin.chatbot.error.key_required';
        }

        return $this->vault->isAvailable() ? null : 'admin.chatbot.error.key_unavailable';
    }

    private function server(string $url): string
    {
        return strtolower((string) parse_url($url, PHP_URL_HOST)) . ':' . (parse_url($url, PHP_URL_PORT) ?? 443);
    }

    private function limitError(string $limit): ?string
    {
        if ($limit === '') {
            return null;
        }
        $valid = ctype_digit($limit) && (int) $limit >= 1 && (int) $limit <= self::MAX_DAILY_LIMIT;

        return $valid ? null : 'admin.chatbot.error.daily_limit';
    }
}
