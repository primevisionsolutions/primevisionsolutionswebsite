<?php

declare(strict_types=1);

namespace App\Estimate\Form;

use App\Content\Contract\ContentReaderInterface;
use App\Content\Contract\TokenReplacerInterface;
use App\Core\Form\FormInterface;
use App\Core\Form\FormResult;
use App\Core\Http\Request;
use App\Estimate\Dto\EstimateInput;
use App\Estimate\Dto\EstimateLeadInput;
use App\Estimate\Service\EstimateSettings;

/**
 * Lit et valide le formulaire de demande de devis ainsi que les choix du simulateur.
 */
final class EstimateLeadForm implements FormInterface
{
    public const int NOTE_MAX = 1200;
    public const int COMPANY_MAX = 190;
    private const string PHONE_PATTERN = '/^[0-9 +().\-]{6,25}$/';

    public function __construct(
        private readonly ContentReaderInterface $content,
        private readonly TokenReplacerInterface $tokens,
    ) {
    }

    public function handle(Request $request): FormResult
    {
        $values = $this->read($request);
        $errors = $this->validate($values);
        if ($errors !== []) {
            return FormResult::invalid($errors, $values);
        }

        $estimate = self::readEstimateInput($request);
        if ($estimate === null) {
            return FormResult::invalid(['service' => $this->tokens->replace($this->content->text('formulaires.erreurs.echec_envoi'))], $values);
        }

        return FormResult::valid(new EstimateLeadInput(
            estimate: $estimate,
            name: $values['nom'],
            email: $values['email'],
            company: $values['entreprise'],
            phone: $values['tel'],
            note: $values['note'],
        ));
    }

    /**
     * Lit les choix bruts du simulateur depuis POST. Retourne null si le service est inconnu.
     */
    public static function readEstimateInput(Request $request): ?EstimateInput
    {
        $rawService = $request->post('service');
        $service = is_string($rawService) ? trim($rawService) : '';
        if (!in_array($service, EstimateSettings::SERVICE_CODES, true)) {
            return null;
        }

        $rawTier = $request->post('palier');
        $tier = is_scalar($rawTier) && preg_match('/^\d+$/', trim((string) $rawTier)) === 1 ? (int) trim((string) $rawTier) : 0;

        $rawElements = $request->post('elements');
        $elements = is_scalar($rawElements) && preg_match('/^\d+$/', trim((string) $rawElements)) === 1 ? (int) trim((string) $rawElements) : 1;

        $rawOptions = $request->post('options');
        $options = [];
        if (is_array($rawOptions)) {
            foreach ($rawOptions as $opt) {
                if (is_string($opt) && $opt !== '' && isset(EstimateSettings::OPTIONS_META[$opt])) {
                    $options[] = $opt;
                }
            }
        }

        $rawPlan = $request->post('forfait');
        $plan = is_string($rawPlan) && in_array(trim($rawPlan), EstimateSettings::PLAN_CODES, true)
            ? trim($rawPlan)
            : 'none';

        $priority = self::isTruthy($request->post('prioritaire'));
        $rawDisplay = $request->post('affichage');
        $ttc = is_string($rawDisplay) && strtolower(trim($rawDisplay)) === 'ttc';

        return new EstimateInput(
            service: $service,
            tier: $tier,
            elements: $elements,
            options: array_values(array_unique($options)),
            plan: $plan,
            priority: $priority,
            ttc: $ttc,
        );
    }

    /**
     * @return array{nom: string, email: string, entreprise: string, tel: string, note: string, consentement: bool}
     */
    public function read(Request $request): array
    {
        return [
            'nom' => $this->cleanLine($request->post('nom')),
            'email' => $this->cleanLine($request->post('email')),
            'entreprise' => mb_substr($this->cleanLine($request->post('entreprise')), 0, self::COMPANY_MAX, 'UTF-8'),
            'tel' => $this->cleanLine($request->post('telephone')),
            'note' => $this->cleanMultiline($request->post('note')),
            'consentement' => $this->cleanLine($request->post('consentement')) !== '',
        ];
    }

    /**
     * @param array{nom: string, email: string, entreprise: string, tel: string, note: string, consentement: bool} $values
     * @return array<string, string>
     */
    private function validate(array $values): array
    {
        $errors = [];

        if ($values['nom'] === '' || mb_strlen($values['nom'], 'UTF-8') > 190) {
            $errors['nom'] = $this->content->text('formulaires.demande_contact.nom');
        }
        if (mb_strlen($values['email'], 'UTF-8') > 254 || filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = $this->content->text('formulaires.demande_contact.email');
        }
        if ($values['tel'] !== '' && preg_match(self::PHONE_PATTERN, $values['tel']) !== 1) {
            $errors['telephone'] = $this->content->text('formulaires.demande_contact.tel');
        }
        if (mb_strlen($values['note'], 'UTF-8') > self::NOTE_MAX) {
            $errors['note'] = $this->content->text('simulateur.demande.erreur_note');
        }
        if (!$values['consentement']) {
            $errors['consentement'] = $this->content->text('formulaires.demande_contact.consentement');
        }

        return $errors;
    }

    private static function isTruthy(mixed $raw): bool
    {
        if (!is_scalar($raw)) {
            return false;
        }
        $val = strtolower(trim((string) $raw));

        return $val === '1' || $val === 'true' || $val === 'on';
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
