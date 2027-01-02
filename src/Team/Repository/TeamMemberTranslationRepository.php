<?php

declare(strict_types=1);

namespace App\Team\Repository;

use App\Core\Database\Database;
use App\Team\Entity\TeamMemberTranslation;

/**
 * Accède aux traductions multilingues (rôle, biographie) des membres de l'équipe.
 */
final class TeamMemberTranslationRepository
{
    public function __construct(
        private readonly Database $database,
        private readonly TeamMemberHydrator $hydrator,
    ) {
    }

    public function findTranslation(int $teamMemberId, string $locale): ?TeamMemberTranslation
    {
        $row = $this->database->fetchOne(
            'SELECT team_member_id, locale, role_title, bio, created_at, updated_at
             FROM team_member_translation
             WHERE team_member_id = :team_member_id AND locale = :locale
             LIMIT 1',
            ['team_member_id' => $teamMemberId, 'locale' => $locale],
        );

        return $row !== null ? $this->hydrator->hydrateTranslation($row) : null;
    }

    /**
     * @return list<string>
     */
    public function findTranslatedLocales(int $teamMemberId): array
    {
        $rows = $this->database->fetchAll(
            "SELECT locale FROM team_member_translation
             WHERE team_member_id = :team_member_id AND TRIM(role_title) <> ''",
            ['team_member_id' => $teamMemberId],
        );

        return array_map(static fn (array $r): string => (string) $r['locale'], $rows);
    }

    public function upsertTranslation(int $teamMemberId, string $locale, string $roleTitle, string $bio): void
    {
        $this->database->execute(
            'INSERT INTO team_member_translation (
                team_member_id, locale, role_title, bio, created_at, updated_at
             ) VALUES (
                :team_member_id, :locale, :role_title, :bio, UTC_TIMESTAMP(), UTC_TIMESTAMP()
             )
             ON DUPLICATE KEY UPDATE
                role_title = VALUES(role_title),
                bio = VALUES(bio),
                updated_at = UTC_TIMESTAMP()',
            [
                'team_member_id' => $teamMemberId,
                'locale' => $locale,
                'role_title' => $roleTitle,
                'bio' => $bio,
            ],
        );
    }
}
