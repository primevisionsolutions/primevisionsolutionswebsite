<?php

declare(strict_types=1);

return [
    'CREATE TABLE IF NOT EXISTS locale (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(10) NOT NULL,
        label VARCHAR(80) NOT NULL,
        is_default TINYINT(1) NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 0,
        is_indexable TINYINT(1) NOT NULL DEFAULT 0,
        position INT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uniq_locale_code (code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS setting (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(120) NOT NULL,
        value JSON NOT NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uniq_setting_key (setting_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS media (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        path VARCHAR(255) NOT NULL,
        mime VARCHAR(60) NOT NULL,
        width INT UNSIGNED NOT NULL,
        height INT UNSIGNED NOT NULL,
        size INT UNSIGNED NOT NULL,
        sha256 CHAR(64) NOT NULL,
        created_by INT UNSIGNED NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uniq_media_path (path)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS media_translation (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        media_id INT UNSIGNED NOT NULL,
        locale VARCHAR(10) NOT NULL,
        alt VARCHAR(255) NOT NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uniq_media_translation (media_id, locale),
        CONSTRAINT fk_media_translation_media FOREIGN KEY (media_id) REFERENCES media (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS content_value (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        content_key VARCHAR(190) NOT NULL,
        locale VARCHAR(10) NOT NULL,
        value JSON NOT NULL,
        updated_by INT UNSIGNED NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uniq_content_key_locale (content_key, locale)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS service (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(40) NOT NULL,
        slug VARCHAR(120) NOT NULL,
        position INT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uniq_service_code (code),
        UNIQUE KEY uniq_service_slug (slug)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS service_plan (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        service_id INT UNSIGNED NOT NULL,
        code VARCHAR(80) NOT NULL,
        price INT UNSIGNED NOT NULL,
        is_monthly TINYINT(1) NOT NULL DEFAULT 0,
        is_highlighted TINYINT(1) NOT NULL DEFAULT 0,
        position INT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uniq_service_plan_code (service_id, code),
        CONSTRAINT fk_service_plan_service FOREIGN KEY (service_id) REFERENCES service (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS service_plan_translation (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        plan_id INT UNSIGNED NOT NULL,
        locale VARCHAR(10) NOT NULL,
        name VARCHAR(120) NOT NULL,
        tagline VARCHAR(190) NOT NULL,
        delay VARCHAR(80) NOT NULL,
        features JSON NOT NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uniq_service_plan_translation (plan_id, locale),
        CONSTRAINT fk_service_plan_translation_plan FOREIGN KEY (plan_id) REFERENCES service_plan (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS activity_log (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        account_id INT UNSIGNED NULL,
        action VARCHAR(120) NOT NULL,
        target VARCHAR(190) NOT NULL,
        context JSON NOT NULL,
        created_at DATETIME NOT NULL,
        INDEX idx_activity_log_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
];
