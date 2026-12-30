<?php

declare(strict_types=1);

return [
    'ALTER TABLE project
        ADD COLUMN kind VARCHAR(20) NOT NULL DEFAULT \'prototype\' AFTER slug,
        ADD COLUMN year SMALLINT UNSIGNED NULL AFTER service_code,
        ADD COLUMN duration VARCHAR(80) NULL AFTER year,
        ADD COLUMN position INT UNSIGNED NOT NULL DEFAULT 0 AFTER duration,
        ADD COLUMN demo_key VARCHAR(60) NULL AFTER live_url,
        ADD COLUMN gallery_json TEXT NULL AFTER cover_media_id,
        ADD COLUMN related_project_ids TEXT NULL AFTER related_article_ids,
        ADD INDEX idx_project_position (position)',

    'ALTER TABLE project_translation
        ADD COLUMN name VARCHAR(160) NOT NULL DEFAULT \'\' AFTER locale,
        ADD COLUMN context_html MEDIUMTEXT NULL AFTER summary,
        ADD COLUMN approach_html MEDIUMTEXT NULL AFTER context_html,
        ADD COLUMN approach_points_json TEXT NULL AFTER approach_html,
        ADD COLUMN contents_json TEXT NULL AFTER results_json,
        ADD COLUMN disclaimer VARCHAR(500) NULL AFTER contents_json',

    'ALTER TABLE job_offer
        ADD COLUMN reference VARCHAR(40) NOT NULL DEFAULT \'\' AFTER slug,
        ADD COLUMN department VARCHAR(90) NOT NULL DEFAULT \'\' AFTER reference,
        ADD COLUMN work_hours VARCHAR(60) NOT NULL DEFAULT \'\' AFTER remote_mode,
        ADD COLUMN experience VARCHAR(90) NOT NULL DEFAULT \'\' AFTER work_hours,
        ADD COLUMN skills VARCHAR(450) NOT NULL DEFAULT \'\' AFTER experience,
        ADD COLUMN is_featured TINYINT(1) NOT NULL DEFAULT 0 AFTER salary_range',

    'ALTER TABLE job_offer_translation
        ADD COLUMN description_html MEDIUMTEXT NULL AFTER summary',

    'ALTER TABLE team_member
        ADD COLUMN slug VARCHAR(160) NOT NULL DEFAULT \'\' AFTER full_name,
        ADD INDEX idx_team_member_slug (slug)',
];
