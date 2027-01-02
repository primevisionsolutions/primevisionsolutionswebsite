<?php

declare(strict_types=1);

namespace App\Chatbot\Form;

use App\Chatbot\Dto\ContactInput;
use App\Core\Form\FormResult;
use App\Core\Http\Request;

/**
 * Valide la demande de contact envoyée depuis la fenêtre du chatbot.
 */
final class ChatLeadForm
{
    /** @return FormResult les erreurs sont les codes « champs » ou « consentement » */
    public function handle(Request $request): FormResult
    {
        $json = $request->json() ?? [];
        $read = static function (string $field) use ($request, $json): string {
            $value = $json[$field] ?? $request->post($field);

            return is_string($value) ? trim($value) : '';
        };
        $data = ['name' => $read('name'), 'email' => $read('email'), 'message' => $read('message')];

        $complete = $data['name'] !== '' && mb_strlen($data['name']) <= 190
            && mb_strlen($data['email']) <= 254 && filter_var($data['email'], FILTER_VALIDATE_EMAIL) !== false
            && $data['message'] !== '' && mb_strlen($data['message']) <= 3000;
        if (!$complete) {
            return FormResult::invalid(['form' => 'champs'], $data);
        }
        $consent = $json['consent'] ?? $request->post('consent');
        if (!in_array($consent, [true, 1, '1', 'on'], true)) {
            return FormResult::invalid(['form' => 'consentement'], $data);
        }

        return FormResult::valid(new ContactInput($data['name'], $data['email'], $data['message']));
    }
}
