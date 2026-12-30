<?php

declare(strict_types=1);

return [
    'ALTER TABLE project
        DROP COLUMN duration,
        DROP COLUMN live_url,
        DROP COLUMN is_featured',

    'ALTER TABLE project_translation
        DROP COLUMN challenge_html,
        DROP COLUMN results_json,
        ADD COLUMN duration VARCHAR(80) NULL AFTER sector',

    'ALTER TABLE job_offer
        DROP COLUMN contract_type,
        DROP COLUMN location,
        DROP COLUMN remote_mode,
        DROP COLUMN salary_range,
        DROP COLUMN department,
        DROP COLUMN work_hours,
        DROP COLUMN experience',

    'ALTER TABLE job_offer_translation
        ADD COLUMN department VARCHAR(90) NOT NULL DEFAULT \'\' AFTER title,
        ADD COLUMN contract_type VARCHAR(60) NOT NULL DEFAULT \'\' AFTER department,
        ADD COLUMN location VARCHAR(120) NOT NULL DEFAULT \'\' AFTER contract_type,
        ADD COLUMN remote_policy VARCHAR(100) NOT NULL DEFAULT \'\' AFTER location,
        ADD COLUMN work_hours VARCHAR(60) NOT NULL DEFAULT \'\' AFTER remote_policy,
        ADD COLUMN salary VARCHAR(140) NOT NULL DEFAULT \'\' AFTER work_hours,
        ADD COLUMN experience VARCHAR(90) NOT NULL DEFAULT \'\' AFTER salary',
];
