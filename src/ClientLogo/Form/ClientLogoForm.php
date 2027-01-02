<?php

declare(strict_types=1);

namespace App\ClientLogo\Form;

use App\ClientLogo\Dto\ClientLogoInput;
use App\ClientLogo\Entity\ClientLogo;
use App\Core\Http\Request;
use App\Shared\Http\RequestInput;

/**
 * Lit le formulaire d'un logo client et délègue la validation à ClientLogoValidator.
 */
final class ClientLogoForm
{
    public function __construct(
        private readonly RequestInput $requestInput,
        private readonly ClientLogoValidator $validator,
    ) {
    }

    public function fromRequest(Request $request, ?ClientLogo $existing = null): ClientLogoInput
    {
        $versionRaw = trim($this->requestInput->postString($request, 'version'));
        $version = ctype_digit($versionRaw) ? max(1, (int) $versionRaw) : ($existing !== null ? $existing->version : 1);
        $actionRaw = $this->requestInput->postString($request, 'action');
        $action = in_array($actionRaw, ['save', 'publish', 'hide', 'delete'], true) ? $actionRaw : 'save';
        $isVisible = match ($action) {
            'publish' => true, 'hide' => false,
            default => $existing !== null ? $existing->isVisible : false,
        };
        $logoRaw = trim($this->requestInput->postString($request, 'cover_media_id'));
        $orderInput = trim($this->requestInput->postString($request, 'sort_order'));

        return new ClientLogoInput(
            action: $action,
            version: $version,
            name: trim($this->requestInput->postString($request, 'name')),
            logoMediaId: ctype_digit($logoRaw) && (int) $logoRaw > 0 ? (int) $logoRaw : null,
            websiteUrl: trim($this->requestInput->postString($request, 'website_url')),
            sortOrder: ctype_digit($orderInput) ? (int) $orderInput : 0,
            sortOrderInput: $orderInput,
            isVisible: $isVisible,
        );
    }

    /**
     * @return list<string>
     */
    public function validate(ClientLogoInput $input, bool $logoExists): array
    {
        return $this->validator->validate($input, $logoExists);
    }
}
