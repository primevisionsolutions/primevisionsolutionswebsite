<?php

declare(strict_types=1);

namespace App\Leads\Form;

use App\Http\Response;
use App\Leads\LeadContext;
use App\Support\Text;

/**
 * Coordonnées communes aux formulaires « simulateur », « ateliers » et « audit » : saisie et validation.
 */
final class ContactFields
{
    private function __construct(
        public readonly string $name,
        public readonly string $company,
        public readonly string $email,
        public readonly string $phone,
        public readonly string $note,
        public readonly bool $consent,
    ) {
    }

    /** @param array<string, mixed> $input */
    public static function fromInput(array $input): self
    {
        return new self(
            Text::line($input['name'] ?? ''),
            Text::line($input['company'] ?? ''),
            trim(is_scalar($input['email'] ?? null) ? (string) $input['email'] : ''),
            Text::line($input['phone'] ?? ''),
            Text::multiline($input['note'] ?? '', 1200),
            !empty($input['consent']),
        );
    }

    /**
     * Valide les coordonnées. Les messages propres à chaque formulaire sont fournis par l'appelant.
     *
     * @param array<string, array{0:string, 1:string, 2:string}> $messages champ => [fr, en, it]
     *                                                                     (name, email, phone, company?, consent)
     */
    public function validate(LeadContext $ctx, array $messages, bool $checkCompany): ?Response
    {
        if ($this->name === '' || mb_strlen($this->name, 'UTF-8') > 190) {
            return $ctx->invalid('name', ...$messages['name']);
        }
        if (!Text::isEmail($this->email)) {
            return $ctx->invalid('email', ...$messages['email']);
        }
        if ($this->phone !== '' && !Text::isPhone($this->phone)) {
            return $ctx->invalid('phone', ...$messages['phone']);
        }
        if ($checkCompany && mb_strlen($this->company, 'UTF-8') > 190) {
            return $ctx->invalid('company', ...$messages['company']);
        }
        if (!$this->consent) {
            return $ctx->invalid('consent', ...$messages['consent']);
        }

        return null;
    }

    public function phoneOrNull(): ?string
    {
        return $this->phone !== '' ? $this->phone : null;
    }

    public function companyOrNull(): ?string
    {
        return $this->company !== '' ? $this->company : null;
    }
}
