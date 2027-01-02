<?php

declare(strict_types=1);

namespace App\Team\Repository;

use App\Team\Entity\TeamMember;
use App\Team\Entity\TeamMemberTranslation;

/**
 * Transforme les lignes SQL en entités TeamMember et TeamMemberTranslation typées.
 */
final class TeamMemberHydrator
{
    /**
     * @param array<string, mixed> $row
     */
    public function hydrateMember(array $row): TeamMember
    {
        return new TeamMember(
            id: (int) $row['id'],
            fullName: (string) $row['full_name'],
            slug: (string) $row['slug'],
            photoMediaId: $row['photo_media_id'] !== null ? (int) $row['photo_media_id'] : null,
            sortOrder: (int) ($row['sort_order'] ?? 0),
            isVisible: (int) ($row['is_visible'] ?? 1) === 1,
            everPublished: (int) ($row['ever_published'] ?? 0) === 1,
            version: (int) ($row['version'] ?? 1),
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    public function hydrateTranslation(array $row): TeamMemberTranslation
    {
        return new TeamMemberTranslation(
            teamMemberId: (int) $row['team_member_id'],
            locale: (string) $row['locale'],
            roleTitle: (string) ($row['role_title'] ?? ''),
            bio: (string) ($row['bio'] ?? ''),
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }
}
