<?php

declare(strict_types=1);

namespace App\Team\Controller\Admin;

use App\Account\Contract\CurrentAccountInterface;
use App\Core\Security\AccountRole;
use App\Media\Contract\MediaStorageInterface;
use App\Shared\Text\AdminTranslations;
use App\Team\Dto\TeamMemberInput;
use App\Team\Entity\TeamMember;
use App\Team\Form\TeamMemberForm;
use App\Team\Repository\TeamMemberTranslationRepository;

/**
 * Construit le modèle de vue de l'éditeur simplifié d'une fiche de l'équipe.
 */
final class TeamMemberViewBuilder
{
    public function __construct(
        private readonly TeamMemberTranslationRepository $memberTranslations,
        private readonly MediaStorageInterface $media,
        private readonly CurrentAccountInterface $currentAccount,
        private readonly AdminTranslations $translations,
    ) {
    }

    /**
     * @param list<string> $errors
     * @return array<string, mixed>
     */
    public function buildNew(TeamMemberInput $input, array $errors, string $toast = ''): array
    {
        return $this->assemble(true, null, $input, [], false, $errors, $toast);
    }

    /**
     * @param list<string> $errors
     * @return array<string, mixed>
     */
    public function buildEdit(TeamMember $member, TeamMemberInput $input, bool $confirmDelete, array $errors, string $toast = ''): array
    {
        return $this->assemble(false, $member, $input, $this->memberTranslations->findTranslatedLocales($member->id), $confirmDelete, $errors, $toast);
    }

    public function inputFromMember(TeamMember $member, string $locale): TeamMemberInput
    {
        $tr = $this->memberTranslations->findTranslation($member->id, $locale);
        $photoAlt = $member->photoMediaId !== null ? ($this->media->findAlt($member->photoMediaId, $locale) ?? '') : '';

        return new TeamMemberInput(
            locale: $locale, action: 'save', version: $member->version,
            fullName: $member->fullName, slug: $member->slug,
            photoMediaId: $member->photoMediaId, photoAlt: $photoAlt,
            sortOrder: $member->sortOrder, sortOrderInput: (string) $member->sortOrder,
            isVisible: $member->isVisible, roleTitle: $tr !== null ? $tr->roleTitle : '', bio: $tr !== null ? $tr->bio : '',
        );
    }

    public function emptyInput(): TeamMemberInput
    {
        return new TeamMemberInput(
            locale: 'fr', action: 'save', version: 1, fullName: '', slug: '',
            photoMediaId: null, photoAlt: '', sortOrder: 0, sortOrderInput: '0',
            isVisible: false, roleTitle: '', bio: '',
        );
    }

    /**
     * @param list<string> $translatedLocales
     * @param list<string> $errors
     * @return array<string, mixed>
     */
    private function assemble(
        bool $isNew,
        ?TeamMember $member,
        TeamMemberInput $input,
        array $translatedLocales,
        bool $confirmDelete,
        array $errors,
        string $toast,
    ): array {
        $photoMedia = $input->photoMediaId !== null ? $this->media->find($input->photoMediaId) : null;
        $isVisible = $member !== null ? $member->isVisible : $input->isVisible;
        $heading = $isNew ? $this->translations->get('admin.team.new_title') : ($member !== null ? $member->fullName : $this->translations->get('admin.team.new_title'));

        return [
            'title' => $heading, 'activeRoute' => 'admin_team_index',
            'backLabelKey' => 'admin.team.back', 'backUrl' => '/admin/equipe',
            'isNew' => $isNew, 'showLanguages' => !$isNew,
            'locale' => $input->locale, 'locales' => TeamMemberForm::LOCALES,
            'translatedLocales' => $translatedLocales, 'version' => $input->version,
            'errors' => $errors, 'toast' => $toast, 'formId' => 'team-editor-form',
            'actionUrl' => $isNew ? '/admin/equipe/nouveau' : '/admin/equipe/' . $member?->id,
            'csrfName' => $isNew ? 'admin_team_create' : 'admin_team_update',
            'deleteCsrfName' => 'admin_team_delete',
            'isVisible' => $isVisible, 'statusLabelKey' => $isVisible ? 'admin.team.status.visible' : 'admin.team.status.hidden',
            'statusTone' => $isVisible ? 'active' : 'default',
            'publishLabelKey' => $isVisible ? 'admin.publish.update' : 'admin.team.action.publish',
            'hideLabelKey' => 'admin.team.action.hide',
            'canDelete' => !$isNew && $this->currentAccount->account()?->role === AccountRole::Admin,
            'confirmDelete' => $confirmDelete, 'confirmDeleteKey' => 'admin.team.confirm_delete',
            'fieldsPartial' => 'admin/publish/_team_fields',
            'fieldsData' => [
                'input' => $input, 'locale' => $input->locale,
                'photoUrl' => $photoMedia !== null ? '/media/' . ltrim($photoMedia->path, '/') : '',
            ],
        ];
    }
}
