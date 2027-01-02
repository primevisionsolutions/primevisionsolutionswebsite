<?php

declare(strict_types=1);

return [
    'ALTER TABLE team_member
        DROP INDEX idx_team_member_slug,
        ADD UNIQUE KEY uniq_team_member_slug (slug),
        ADD COLUMN ever_published TINYINT(1) NOT NULL DEFAULT 0 AFTER is_visible',
];
