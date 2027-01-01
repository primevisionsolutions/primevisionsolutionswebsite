<?php

declare(strict_types=1);

return [
    'ALTER TABLE chat_passage ADD COLUMN visible_from DATETIME NULL AFTER body',
    'ALTER TABLE ai_provider
        ADD COLUMN cooldown_until DATETIME NULL AFTER daily_limit,
        ADD COLUMN last_failure VARCHAR(30) NULL AFTER cooldown_until,
        ADD COLUMN failed_at DATETIME NULL AFTER last_failure',
];
