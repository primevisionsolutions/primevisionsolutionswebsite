<?php

declare(strict_types=1);

return [
    'CREATE TABLE IF NOT EXISTS redirect (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        from_path VARCHAR(255) NOT NULL,
        to_path VARCHAR(255) NOT NULL,
        status_code SMALLINT UNSIGNED NOT NULL DEFAULT 301,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uniq_redirect_from_path (from_path),
        INDEX idx_redirect_to_path (to_path)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS team_member (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(160) NOT NULL,
        photo_media_id INT UNSIGNED NULL,
        linkedin_url VARCHAR(255) NULL,
        sort_order INT UNSIGNED NOT NULL DEFAULT 0,
        is_visible TINYINT(1) NOT NULL DEFAULT 1,
        version INT UNSIGNED NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        INDEX idx_team_member_visible_order (is_visible, sort_order),
        CONSTRAINT fk_team_member_photo FOREIGN KEY (photo_media_id) REFERENCES media (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS team_member_translation (
        team_member_id INT UNSIGNED NOT NULL,
        locale CHAR(2) NOT NULL,
        role_title VARCHAR(160) NOT NULL,
        bio TEXT NOT NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        PRIMARY KEY (team_member_id, locale),
        CONSTRAINT fk_team_member_tr_member FOREIGN KEY (team_member_id) REFERENCES team_member (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS client_logo (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(160) NOT NULL,
        logo_media_id INT UNSIGNED NULL,
        website_url VARCHAR(255) NULL,
        sort_order INT UNSIGNED NOT NULL DEFAULT 0,
        is_visible TINYINT(1) NOT NULL DEFAULT 1,
        version INT UNSIGNED NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        INDEX idx_client_logo_visible_order (is_visible, sort_order),
        CONSTRAINT fk_client_logo_media FOREIGN KEY (logo_media_id) REFERENCES media (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS article (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(160) NOT NULL,
        topic VARCHAR(40) NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT \'draft\',
        published_at DATETIME NULL,
        cover_media_id INT UNSIGNED NULL,
        service_code VARCHAR(40) NULL,
        author_id INT UNSIGNED NULL,
        related_article_ids TEXT NULL,
        is_indexable TINYINT(1) NOT NULL DEFAULT 1,
        ever_published TINYINT(1) NOT NULL DEFAULT 0,
        reading_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 1,
        version INT UNSIGNED NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uniq_article_slug (slug),
        INDEX idx_article_status_published (status, published_at),
        INDEX idx_article_topic (topic),
        CONSTRAINT fk_article_cover FOREIGN KEY (cover_media_id) REFERENCES media (id) ON DELETE SET NULL,
        CONSTRAINT fk_article_author FOREIGN KEY (author_id) REFERENCES team_member (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS article_translation (
        article_id INT UNSIGNED NOT NULL,
        locale CHAR(2) NOT NULL,
        title VARCHAR(255) NOT NULL,
        summary TEXT NOT NULL,
        body_json MEDIUMTEXT NOT NULL,
        seo_title VARCHAR(255) NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        PRIMARY KEY (article_id, locale),
        CONSTRAINT fk_article_tr_article FOREIGN KEY (article_id) REFERENCES article (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS article_revision (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        article_id INT UNSIGNED NOT NULL,
        locale CHAR(2) NOT NULL,
        title VARCHAR(255) NOT NULL,
        summary TEXT NOT NULL,
        body_json MEDIUMTEXT NOT NULL,
        author_account_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL,
        INDEX idx_article_revision_article_created (article_id, created_at),
        CONSTRAINT fk_article_rev_article FOREIGN KEY (article_id) REFERENCES article (id) ON DELETE CASCADE,
        CONSTRAINT fk_article_rev_account FOREIGN KEY (author_account_id) REFERENCES account (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS project (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(160) NOT NULL,
        service_code VARCHAR(40) NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT \'draft\',
        published_at DATETIME NULL,
        cover_media_id INT UNSIGNED NULL,
        live_url VARCHAR(255) NULL,
        technologies_json TEXT NULL,
        related_article_ids TEXT NULL,
        is_featured TINYINT(1) NOT NULL DEFAULT 0,
        is_indexable TINYINT(1) NOT NULL DEFAULT 1,
        ever_published TINYINT(1) NOT NULL DEFAULT 0,
        version INT UNSIGNED NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uniq_project_slug (slug),
        INDEX idx_project_status_published (status, published_at),
        INDEX idx_project_service (service_code),
        CONSTRAINT fk_project_cover FOREIGN KEY (cover_media_id) REFERENCES media (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS project_translation (
        project_id INT UNSIGNED NOT NULL,
        locale CHAR(2) NOT NULL,
        title VARCHAR(255) NOT NULL,
        sector VARCHAR(160) NOT NULL,
        summary TEXT NOT NULL,
        challenge_html MEDIUMTEXT NOT NULL,
        solution_json TEXT NULL,
        results_json TEXT NULL,
        seo_title VARCHAR(255) NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        PRIMARY KEY (project_id, locale),
        CONSTRAINT fk_project_tr_project FOREIGN KEY (project_id) REFERENCES project (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS job_offer (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(160) NOT NULL,
        contract_type VARCHAR(40) NOT NULL,
        location VARCHAR(120) NOT NULL,
        remote_mode VARCHAR(40) NOT NULL,
        salary_range VARCHAR(120) NULL,
        status VARCHAR(20) NOT NULL DEFAULT \'draft\',
        published_at DATETIME NULL,
        is_indexable TINYINT(1) NOT NULL DEFAULT 1,
        ever_published TINYINT(1) NOT NULL DEFAULT 0,
        version INT UNSIGNED NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uniq_job_offer_slug (slug),
        INDEX idx_job_offer_status_published (status, published_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS job_offer_translation (
        job_offer_id INT UNSIGNED NOT NULL,
        locale CHAR(2) NOT NULL,
        title VARCHAR(255) NOT NULL,
        summary TEXT NOT NULL,
        missions_json TEXT NULL,
        profile_json TEXT NULL,
        benefits_json TEXT NULL,
        seo_title VARCHAR(255) NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        PRIMARY KEY (job_offer_id, locale),
        CONSTRAINT fk_job_offer_tr_offer FOREIGN KEY (job_offer_id) REFERENCES job_offer (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS custom_page (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(160) NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT \'draft\',
        published_at DATETIME NULL,
        is_indexable TINYINT(1) NOT NULL DEFAULT 1,
        ever_published TINYINT(1) NOT NULL DEFAULT 0,
        version INT UNSIGNED NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uniq_custom_page_slug (slug),
        INDEX idx_custom_page_status_published (status, published_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS custom_page_translation (
        custom_page_id INT UNSIGNED NOT NULL,
        locale CHAR(2) NOT NULL,
        title VARCHAR(255) NOT NULL,
        summary TEXT NOT NULL,
        body_html MEDIUMTEXT NOT NULL,
        seo_title VARCHAR(255) NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        PRIMARY KEY (custom_page_id, locale),
        CONSTRAINT fk_custom_page_tr_page FOREIGN KEY (custom_page_id) REFERENCES custom_page (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
];
