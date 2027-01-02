<?php

declare(strict_types=1);

return [
    'ALTER TABLE job_offer_translation
        ADD COLUMN skills VARCHAR(450) NOT NULL DEFAULT \'\' AFTER experience',
    'UPDATE job_offer_translation t
        INNER JOIN job_offer o ON o.id = t.job_offer_id
        SET t.skills = o.skills
        WHERE t.locale = \'fr\' AND TRIM(t.skills) = \'\'',
];
