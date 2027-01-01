<?php

declare(strict_types=1);

namespace App\Career\Form;

use App\Career\Dto\ApplicationInput;
use App\Career\Service\CvInspector;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Form\FormInterface;
use App\Core\Form\FormResult;
use App\Core\Http\Request;

/**
 * Lit et valide les champs et le fichier CV d'une candidature publique.
 */
final class ApplicationForm implements FormInterface
{
    private const int NAME_MAX = 100;
    private const int EMAIL_MAX = 254;
    private const int MESSAGE_MAX = 2500;
    private const string PHONE_PATTERN = '/^[0-9 +().\-]{6,25}$/';

    public function __construct(
        private readonly CvInspector $cvInspector,
        private readonly ContentReaderInterface $content,
    ) {
    }

    /**
     * @return array{civilite: string, prenom: string, nom: string, email: string, telephone: string, message: string, consentement: bool}
     */
    public static function emptyValues(): array
    {
        return [
            'civilite' => '',
            'prenom' => '',
            'nom' => '',
            'email' => '',
            'telephone' => '',
            'message' => '',
            'consentement' => false,
        ];
    }

    public function handle(Request $request): FormResult
    {
        $values = $this->read($request);
        $errors = $this->validateText($values);
        $cvResult = $this->cvInspector->inspect($request->file('cv'));
        if (!$cvResult['ok']) {
            $errors['cv'] = $this->error($cvResult['errorKey']);
        }

        if ($errors !== []) {
            return FormResult::invalid($errors, $values);
        }

        /** @var array{ok: true, originalName: string, extension: string, mime: string, size: int, tmpPath: string} $cvResult */
        return FormResult::valid(new ApplicationInput(
            civility: $values['civilite'] !== '' ? $values['civilite'] : null,
            firstName: $values['prenom'],
            lastName: $values['nom'],
            email: $values['email'],
            phone: $values['telephone'],
            message: $values['message'] !== '' ? $values['message'] : null,
            cvTmpPath: $cvResult['tmpPath'],
            cvOriginalName: $cvResult['originalName'],
            cvExtension: $cvResult['extension'],
            cvMime: $cvResult['mime'],
            cvSize: $cvResult['size'],
        ));
    }

    /**
     * @return array{civilite: string, prenom: string, nom: string, email: string, telephone: string, message: string, consentement: bool}
     */
    public function read(Request $request): array
    {
        $civility = $this->cleanLine($request->post('civilite'));

        return [
            'civilite' => in_array($civility, ['mme', 'm'], true) ? $civility : '',
            'prenom' => $this->cleanLine($request->post('prenom')),
            'nom' => $this->cleanLine($request->post('nom')),
            'email' => $this->cleanLine($request->post('email')),
            'telephone' => $this->cleanLine($request->post('telephone')),
            'message' => $this->cleanMultiline($request->post('message')),
            'consentement' => $this->cleanLine($request->post('consentement')) !== '',
        ];
    }

    /**
     * @param array{civilite: string, prenom: string, nom: string, email: string, telephone: string, message: string, consentement: bool} $values
     * @return array<string, string>
     */
    private function validateText(array $values): array
    {
        $errors = [];
        if ($values['prenom'] === '' || mb_strlen($values['prenom'], 'UTF-8') > self::NAME_MAX) {
            $errors['prenom'] = $this->error('prenom');
        }
        if ($values['nom'] === '' || mb_strlen($values['nom'], 'UTF-8') > self::NAME_MAX) {
            $errors['nom'] = $this->error('nom');
        }
        if (mb_strlen($values['email'], 'UTF-8') > self::EMAIL_MAX || filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = $this->error('email');
        }
        if (preg_match(self::PHONE_PATTERN, $values['telephone']) !== 1) {
            $errors['telephone'] = $this->error('telephone');
        }
        if (mb_strlen($values['message'], 'UTF-8') > self::MESSAGE_MAX) {
            $errors['message'] = $this->error('message');
        }
        if (!$values['consentement']) {
            $errors['consentement'] = $this->error('consentement');
        }

        return $errors;
    }

    private function error(string $key): string
    {
        return $this->content->text('formulaires.candidature.' . $key);
    }

    private function cleanLine(mixed $raw): string
    {
        if (!is_scalar($raw)) {
            return '';
        }

        return trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) $raw));
    }

    private function cleanMultiline(mixed $raw): string
    {
        if (!is_scalar($raw)) {
            return '';
        }
        $normalized = str_replace(["\r\n", "\r"], "\n", (string) $raw);

        return trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $normalized));
    }
}
