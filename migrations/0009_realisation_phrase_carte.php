<?php

declare(strict_types=1);

return [
    'ALTER TABLE project_translation
        ADD COLUMN card_text VARCHAR(160) NOT NULL DEFAULT \'\' AFTER summary',
];
