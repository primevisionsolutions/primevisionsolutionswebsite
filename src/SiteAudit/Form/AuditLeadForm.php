<?php

declare(strict_types=1);

namespace App\SiteAudit\Form;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Form\FormInterface;
use App\Core\Form\FormResult;
use App\Core\Http\Request;
use App\SiteAudit\Dto\AuditLeadInput;
use App\SiteAudit\Http\AuditFetchException;
use App\SiteAudit\Http\UrlNormalizer;

/**
 * Lit et valide le formulaire de demande de relecture d'audit sans ouvrir de connexion réseau.
 */
final class AuditLeadForm implements FormInterface
{
    public const int PRIORITY_MAX = 1200;
    public const int COMPANY_MAX = 190;
    private const string PHONE_PATTERN = '/^[0-9 +().\-]{6,25}$/';

    public function __construct(
        private readonly ContentReaderInterface $content,
        private readonly UrlNormalizer $normalizer,
    ) {
    }

    public function handle(Request $request): FormResult
    {
        $values = $this->read($request);
        $errors = $this->validate($values);
        if ($errors !== []) {
            return FormResult::invalid($errors, $values);
        }

        return FormResult::valid(new AuditLeadInput(
            url: $values['url'],
            name: $values['nom'],
            email: $values['email'],
            company: $values['entreprise'],
            phone: $values['tel'],
            priority: $values['objectif'],
            reportJson: $values['report_json'],
            reportSignature: $values['report_signature'],
        ));
    }

    /**
     * @return array{url: string, nom: string, email: string, entreprise: string, tel: string, objectif: string, consentement: bool, report_json: string, report_signature: string}
     */
    public function read(Request $request): array
    {
        return [
            'url' => $this->cleanLine($request->post('url')),
            'nom' => $this->cleanLine($request->post('nom')),
            'email' => $this->cleanLine($request->post('email')),
            'entreprise' => mb_substr($this->cleanLine($request->post('entreprise')), 0, self::COMPANY_MAX, 'UTF-8'),
            'tel' => $this->cleanLine($request->post('telephone')),
            'objectif' => $this->cleanMultiline($request->post('objectif')),
            'consentement' => $this->cleanLine($request->post('consentement')) !== '',
            'report_json' => is_string($request->post('report_json')) ? (string) $request->post('report_json') : '',
            'report_signature' => is_string($request->post('report_signature')) ? trim((string) $request->post('report_signature')) : '',
        ];
    }

    /**
     * @param array{url: string, nom: string, email: string, entreprise: string, tel: string, objectif: string, consentement: bool, report_json: string, report_signature: string} $values
     * @return array<string, string>
     */
    private function validate(array $values): array
    {
        $errors = [];

        if ($values['url'] === '') {
            $errors['url'] = $this->content->text('audit.erreurs.url_invalide');
        } else {
            try {
                $this->normalizer->normalize($values['url']);
            } catch (AuditFetchException) {
                $errors['url'] = $this->content->text('audit.erreurs.url_invalide');
            }
        }

        if ($values['nom'] === '' || mb_strlen($values['nom'], 'UTF-8') > 190) {
            $errors['nom'] = $this->content->text('formulaires.demande_contact.nom');
        }
        if (mb_strlen($values['email'], 'UTF-8') > 254 || filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = $this->content->text('formulaires.demande_contact.email');
        }
        if ($values['tel'] !== '' && preg_match(self::PHONE_PATTERN, $values['tel']) !== 1) {
            $errors['telephone'] = $this->content->text('formulaires.demande_contact.tel');
        }
        if (mb_strlen($values['objectif'], 'UTF-8') > self::PRIORITY_MAX) {
            $errors['objectif'] = $this->content->text('audit.demande.erreur_priorite');
        }
        if (!$values['consentement']) {
            $errors['consentement'] = $this->content->text('formulaires.demande_contact.consentement');
        }

        return $errors;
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
