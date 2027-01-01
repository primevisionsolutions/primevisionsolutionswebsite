<?php

declare(strict_types=1);

namespace App\Lead\Form;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Form\FormInterface;
use App\Core\Form\FormResult;
use App\Core\Http\Request;
use App\Lead\Dto\ContactRequest;
use App\Lead\Enum\BudgetRange;
use App\Lead\Enum\Deadline;
use App\Lead\Enum\ProjectType;

/**
 * Lit et valide le formulaire en trois étapes de la page Contact.
 */
final class ContactRequestForm implements FormInterface
{
    /** Services proposés, dans l'ordre d'affichage de la première étape. */
    public const array SERVICE_CODES = ['web', 'shop', 'app', 'mobile', 'ux', 'ai', 'data', 'maint', self::UNDECIDED_SERVICE];

    public const string UNDECIDED_SERVICE = 'autre';
    public const int MESSAGE_MIN = 10;
    public const int MESSAGE_MAX = 3000;
    public const int OFFER_MAX = 60;
    public const int COMPANY_MAX = 190;

    private const string PHONE_PATTERN = '/^[0-9 +().\-]{6,25}$/';
    private const string SITE_PATTERN = '#^https?://[^\s/]+\.[^\s/]{2,}(/\S*)?$#i';

    public function __construct(
        private readonly ContentReaderInterface $content,
    ) {
    }

    /**
     * Valeurs d'un formulaire vierge.
     *
     * @return array<string, string|bool>
     */
    public static function emptyValues(): array
    {
        return [
            'service' => '',
            'offre' => '',
            'message' => '',
            'type' => ProjectType::Unspecified->value,
            'budget' => BudgetRange::Unspecified->value,
            'delai' => Deadline::Flexible->value,
            'site' => '',
            'nom' => '',
            'entreprise' => '',
            'email' => '',
            'tel' => '',
            'consentement' => false,
        ];
    }

    public function handle(Request $request): FormResult
    {
        $values = $this->read($request);
        $site = $this->withScheme($values['site']);
        $errors = $this->validate($values, $site);
        if ($errors !== []) {
            return FormResult::invalid($errors, $values);
        }

        return FormResult::valid(new ContactRequest(
            serviceCode: $values['service'],
            offer: $values['offre'],
            message: $values['message'],
            type: ProjectType::fromInput($values['type']),
            budget: BudgetRange::fromInput($values['budget']),
            deadline: Deadline::fromInput($values['delai']),
            site: $site,
            name: $values['nom'],
            company: $values['entreprise'],
            email: $values['email'],
            phone: $values['tel'],
        ));
    }

    /**
     * Nettoie les saisies sans les valider, pour les réafficher telles que le visiteur les a écrites.
     *
     * @return array{service: string, offre: string, message: string, type: string, budget: string, delai: string, site: string, nom: string, entreprise: string, email: string, tel: string, consentement: bool}
     */
    public function read(Request $request): array
    {
        $service = self::cleanLine($request->post('service'));

        return [
            'service' => in_array($service, self::SERVICE_CODES, true) ? $service : '',
            'offre' => self::cleanOffer($request->post('offre')),
            'message' => self::cleanMultiline($request->post('message')),
            'type' => ProjectType::fromInput(self::cleanLine($request->post('type')))->value,
            'budget' => BudgetRange::fromInput(self::cleanLine($request->post('budget')))->value,
            'delai' => Deadline::fromInput(self::cleanLine($request->post('delai')))->value,
            'site' => self::cleanLine($request->post('site')),
            'nom' => self::cleanLine($request->post('nom')),
            'entreprise' => mb_substr(self::cleanLine($request->post('entreprise')), 0, self::COMPANY_MAX, 'UTF-8'),
            'email' => self::cleanLine($request->post('email')),
            'tel' => self::cleanLine($request->post('tel')),
            'consentement' => self::cleanLine($request->post('consentement')) !== '',
        ];
    }

    public static function cleanLine(mixed $raw): string
    {
        if (!is_scalar($raw)) {
            return '';
        }

        return trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) $raw));
    }

    public static function cleanMultiline(mixed $raw): string
    {
        if (!is_scalar($raw)) {
            return '';
        }
        $normalized = str_replace(["\r\n", "\r"], "\n", (string) $raw);

        return trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $normalized));
    }

    public static function cleanOffer(mixed $raw): string
    {
        return mb_substr(trim(strip_tags(self::cleanLine($raw))), 0, self::OFFER_MAX, 'UTF-8');
    }

    /**
     * Les erreurs suivent l'ordre des étapes : la première indique l'étape à rouvrir.
     *
     * @param array{service: string, offre: string, message: string, type: string, budget: string, delai: string, site: string, nom: string, entreprise: string, email: string, tel: string, consentement: bool} $values
     * @return array<string, string>
     */
    private function validate(array $values, string $site): array
    {
        $errors = [];
        $messageLength = mb_strlen($values['message'], 'UTF-8');

        if ($values['service'] === '') {
            $errors['service'] = $this->error('service');
        }
        if ($messageLength < self::MESSAGE_MIN) {
            $errors['message'] = $this->error('message');
        } elseif ($messageLength > self::MESSAGE_MAX) {
            $errors['message'] = $this->content->text('formulaires.erreurs.projet_long');
        }
        if ($site !== '' && (mb_strlen($site, 'UTF-8') > 200 || preg_match(self::SITE_PATTERN, $site) !== 1)) {
            $errors['site'] = $this->error('site');
        }
        if ($values['nom'] === '' || mb_strlen($values['nom'], 'UTF-8') > 190) {
            $errors['nom'] = $this->error('nom');
        }
        if (mb_strlen($values['email'], 'UTF-8') > 254 || filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = $this->error('email');
        }
        if ($values['tel'] !== '' && preg_match(self::PHONE_PATTERN, $values['tel']) !== 1) {
            $errors['tel'] = $this->error('tel');
        }
        if (!$values['consentement']) {
            $errors['consentement'] = $this->error('consentement');
        }

        return $errors;
    }

    private function error(string $field): string
    {
        return $this->content->text('formulaires.demande_contact.' . $field);
    }

    private function withScheme(string $site): string
    {
        if ($site === '' || preg_match('#^https?://#i', $site) === 1) {
            return $site;
        }

        return 'https://' . $site;
    }
}
