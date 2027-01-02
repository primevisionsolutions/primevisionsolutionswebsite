<?php

declare(strict_types=1);

namespace App\Lead\Form;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Form\FormInterface;
use App\Core\Form\FormResult;
use App\Core\Http\Request;
use App\Lead\Contract\LeadInput;
use App\Lead\Contract\LeadSource;
use App\Localization\Contract\LocaleProviderInterface;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Lit et valide le formulaire de demande présent en bas des pages publiques.
 */
final class PageLeadForm implements FormInterface
{
    /** @var list<string> */
    private const array SERVICE_CODES = ['web', 'shop', 'app', 'mobile', 'ai', 'data', 'ux', 'maint'];

    public function __construct(
        private readonly ContentReaderInterface $content,
        private readonly LocaleProviderInterface $locales,
    ) {
    }

    public function handle(Request $request): FormResult
    {
        $old = [
            'nom' => $this->cleanLine($request->post('nom')),
            'email' => $this->cleanLine($request->post('email')),
            'projet' => $this->cleanMultiline($request->post('projet')),
            'service' => $this->cleanLine($request->post('service')),
            'consent' => $this->isChecked($request->post('consent')),
        ];

        $errors = $this->validate($old);
        if ($errors !== []) {
            return FormResult::invalid($errors, $old);
        }

        $serviceCode = in_array($old['service'], self::SERVICE_CODES, true) ? $old['service'] : null;

        return FormResult::valid(new LeadInput(
            source: LeadSource::Page,
            name: $old['nom'],
            email: $old['email'],
            phone: null,
            company: null,
            message: $old['projet'],
            serviceCode: $serviceCode,
            details: [],
            consentAt: new DateTimeImmutable('now', new DateTimeZone('UTC')),
            locale: $this->locales->current(),
        ));
    }

    /**
     * @param array{nom: string, email: string, projet: string, service: string, consent: bool} $old
     * @return array<string, string>
     */
    private function validate(array $old): array
    {
        $errors = [];

        if ($old['nom'] === '' || mb_strlen($old['nom'], 'UTF-8') > 190) {
            $errors['nom'] = $this->content->text('formulaires.erreurs.nom');
        }
        if (mb_strlen($old['email'], 'UTF-8') > 254 || filter_var($old['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = $this->content->text('formulaires.erreurs.email');
        }

        $projectLength = mb_strlen($old['projet'], 'UTF-8');
        if ($projectLength < 10) {
            $errors['projet'] = $this->content->text('formulaires.erreurs.projet_court');
        } elseif ($projectLength > 3000) {
            $errors['projet'] = $this->content->text('formulaires.erreurs.projet_long');
        }

        if (!$old['consent']) {
            $errors['consent'] = $this->content->text('formulaires.erreurs.consentement');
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

    private function isChecked(mixed $raw): bool
    {
        if (!is_scalar($raw)) {
            return false;
        }

        return in_array(strtolower(trim((string) $raw)), ['1', 'on', 'true', 'yes'], true);
    }
}
