<?php

declare(strict_types=1);

namespace App\ClientLogo\Controller\Admin;

use App\Account\Contract\CurrentAccountInterface;
use App\ClientLogo\Dto\ClientLogoInput;
use App\ClientLogo\Entity\ClientLogo;
use App\Core\Security\AccountRole;
use App\Media\Contract\MediaStorageInterface;
use App\Shared\Text\AdminTranslations;

/**
 * Construit le modèle de vue de l'éditeur simplifié d'un logo client.
 */
final class ClientLogoViewBuilder
{
    public function __construct(
        private readonly MediaStorageInterface $media,
        private readonly CurrentAccountInterface $currentAccount,
        private readonly AdminTranslations $translations,
    ) {
    }

    /**
     * @param list<string> $errors
     * @return array<string, mixed>
     */
    public function buildNew(ClientLogoInput $input, array $errors, string $toast = ''): array
    {
        return $this->assemble(true, null, $input, false, $errors, $toast);
    }

    /**
     * @param list<string> $errors
     * @return array<string, mixed>
     */
    public function buildEdit(ClientLogo $logo, ClientLogoInput $input, bool $confirmDelete, array $errors, string $toast = ''): array
    {
        return $this->assemble(false, $logo, $input, $confirmDelete, $errors, $toast);
    }

    public function inputFromLogo(ClientLogo $logo): ClientLogoInput
    {
        return new ClientLogoInput(
            action: 'save', version: $logo->version, name: $logo->name,
            logoMediaId: $logo->logoMediaId, websiteUrl: $logo->websiteUrl ?? '',
            sortOrder: $logo->sortOrder, sortOrderInput: (string) $logo->sortOrder,
            isVisible: $logo->isVisible,
        );
    }

    public function emptyInput(): ClientLogoInput
    {
        return new ClientLogoInput(
            action: 'save', version: 1, name: '', logoMediaId: null,
            websiteUrl: '', sortOrder: 0, sortOrderInput: '0', isVisible: false,
        );
    }

    /**
     * @param list<string> $errors
     * @return array<string, mixed>
     */
    private function assemble(
        bool $isNew,
        ?ClientLogo $logo,
        ClientLogoInput $input,
        bool $confirmDelete,
        array $errors,
        string $toast,
    ): array {
        $media = $input->logoMediaId !== null ? $this->media->find($input->logoMediaId) : null;
        $isVisible = $logo !== null ? $logo->isVisible : $input->isVisible;
        $heading = $isNew ? $this->translations->get('admin.logos.new_title') : ($logo !== null ? $logo->name : $this->translations->get('admin.logos.new_title'));

        return [
            'title' => $heading, 'activeRoute' => 'admin_client_logos_index',
            'backLabelKey' => 'admin.logos.back', 'backUrl' => '/admin/logos',
            'isNew' => $isNew, 'showLanguages' => false,
            'locale' => 'fr', 'locales' => ['fr'], 'translatedLocales' => [],
            'version' => $input->version, 'errors' => $errors, 'toast' => $toast,
            'formId' => 'logo-editor-form',
            'actionUrl' => $isNew ? '/admin/logos/nouveau' : '/admin/logos/' . $logo?->id,
            'csrfName' => $isNew ? 'admin_client_logos_create' : 'admin_client_logos_update',
            'deleteCsrfName' => 'admin_client_logos_delete',
            'isVisible' => $isVisible, 'statusLabelKey' => $isVisible ? 'admin.logos.status.visible' : 'admin.logos.status.hidden',
            'statusTone' => $isVisible ? 'active' : 'default',
            'publishLabelKey' => $isVisible ? 'admin.publish.update' : 'admin.logos.action.publish',
            'hideLabelKey' => 'admin.logos.action.hide',
            'canDelete' => !$isNew && $this->currentAccount->account()?->role === AccountRole::Admin,
            'confirmDelete' => $confirmDelete, 'confirmDeleteKey' => 'admin.logos.confirm_delete',
            'fieldsPartial' => 'admin/publish/_logo_fields',
            'fieldsData' => [
                'input' => $input,
                'logoUrl' => $media !== null ? '/media/' . ltrim($media->path, '/') : '',
            ],
        ];
    }
}
