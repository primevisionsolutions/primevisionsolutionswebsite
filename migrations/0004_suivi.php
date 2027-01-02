<?php

declare(strict_types=1);

return [
    'CREATE TABLE IF NOT EXISTS `lead` (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        reference VARCHAR(32) NOT NULL,
        source VARCHAR(40) NOT NULL,
        service_code VARCHAR(40) NULL,
        name VARCHAR(190) NOT NULL,
        email VARCHAR(254) NOT NULL,
        phone VARCHAR(40) NULL,
        company VARCHAR(190) NULL,
        message TEXT NOT NULL,
        details JSON NOT NULL,
        status VARCHAR(30) NOT NULL DEFAULT \'new\',
        internal_notes TEXT NULL,
        mail_sent TINYINT(1) NOT NULL DEFAULT 0,
        consent_at DATETIME NOT NULL,
        locale VARCHAR(10) NOT NULL DEFAULT \'fr\',
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uniq_lead_reference (reference),
        INDEX idx_lead_status_created (status, created_at),
        INDEX idx_lead_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS job_application (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        reference VARCHAR(32) NOT NULL,
        offer_id INT UNSIGNED NULL,
        offer_title VARCHAR(190) NOT NULL,
        offer_ref VARCHAR(80) NULL,
        civility VARCHAR(20) NULL,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        email VARCHAR(254) NOT NULL,
        phone VARCHAR(40) NOT NULL,
        message TEXT NULL,
        cv_stored_name VARCHAR(120) NOT NULL,
        cv_original_name VARCHAR(255) NOT NULL,
        cv_mime VARCHAR(120) NOT NULL,
        cv_size INT UNSIGNED NOT NULL,
        status VARCHAR(30) NOT NULL DEFAULT \'new\',
        internal_notes TEXT NULL,
        admin_mail_sent TINYINT(1) NOT NULL DEFAULT 0,
        candidate_mail_sent TINYINT(1) NOT NULL DEFAULT 0,
        consent_at DATETIME NOT NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uniq_job_application_reference (reference),
        INDEX idx_job_application_status_created (status, created_at),
        INDEX idx_job_application_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS newsletter_subscriber (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(254) NOT NULL,
        token_hash CHAR(64) NULL,
        status VARCHAR(30) NOT NULL DEFAULT \'pending\',
        source VARCHAR(80) NOT NULL DEFAULT \'pied-de-page\',
        consent_at DATETIME NULL,
        confirmed_at DATETIME NULL,
        unsubscribed_at DATETIME NULL,
        last_sent_at DATETIME NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uniq_newsletter_email (email),
        INDEX idx_newsletter_status_created (status, created_at),
        INDEX idx_newsletter_last_sent (status, last_sent_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
];
