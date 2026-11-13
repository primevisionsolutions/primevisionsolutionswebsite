-- =========================================================================
-- Prime Vision Solutions — Tables Carrières, Offres d'emploi & Candidatures
-- Compatible MySQL 8.0+ / MariaDB 10.4+ (IONOS / Laragon)
-- Note : ces tables sont également créées automatiquement au premier accès par src/Cms/careers.php
-- =========================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `career_offers` (
  `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug`              VARCHAR(120)    NOT NULL,
  `reference`         VARCHAR(40)     NOT NULL DEFAULT '',
  `title`             VARCHAR(180)    NOT NULL,
  `department`        VARCHAR(90)     NOT NULL DEFAULT 'Ingénierie & Tech',
  `contract_type`     VARCHAR(60)     NOT NULL DEFAULT 'CDI',
  `location`          VARCHAR(120)    NOT NULL DEFAULT 'Paris (75008)',
  `remote_policy`     VARCHAR(100)    NOT NULL DEFAULT 'Télétravail possible',
  `work_hours`        VARCHAR(60)     NOT NULL DEFAULT '35h / semaine',
  `salary`            VARCHAR(140)    NOT NULL DEFAULT 'Selon l’expérience',
  `experience`        VARCHAR(90)     NOT NULL DEFAULT '',
  `skills`            VARCHAR(450)    NOT NULL DEFAULT '',
  `summary`           VARCHAR(360)    NOT NULL DEFAULT '',
  `description`       MEDIUMTEXT      NOT NULL,
  `missions_json`     TEXT            NOT NULL,
  `profile_json`      TEXT            NOT NULL,
  `benefits_json`     TEXT            NOT NULL,
  `translations_json` LONGTEXT        DEFAULT NULL,
  `is_featured`       TINYINT(1)      NOT NULL DEFAULT 0,
  `status`            ENUM('published','draft','closed') NOT NULL DEFAULT 'published',
  `published_at`      DATE            NOT NULL,
  `created_at`        TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_career_offers_slug` (`slug`),
  KEY `idx_career_offers_status_pub` (`status`, `published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `career_applications` (
  `id`                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference`           VARCHAR(40)     NOT NULL,
  `offer_id`            BIGINT UNSIGNED DEFAULT NULL,
  `offer_slug`          VARCHAR(120)    NOT NULL,
  `offer_title`         VARCHAR(180)    NOT NULL,
  `offer_ref`           VARCHAR(40)     NOT NULL DEFAULT '',
  `civility`            VARCHAR(12)     NOT NULL DEFAULT '',
  `last_name`           VARCHAR(100)    NOT NULL,
  `first_name`          VARCHAR(100)    NOT NULL,
  `email`               VARCHAR(254)    NOT NULL,
  `phone`               VARCHAR(50)     NOT NULL,
  `message`             TEXT            DEFAULT NULL,
  `cv_original_name`    VARCHAR(255)    NOT NULL,
  `cv_stored_name`      VARCHAR(255)    NOT NULL,
  `cv_mime`             VARCHAR(120)    NOT NULL,
  `cv_size`             INT UNSIGNED    NOT NULL DEFAULT 0,
  `lang_code`           VARCHAR(10)     NOT NULL DEFAULT 'fr',
  `status`              ENUM('new','shortlisted','interview','offer','hired','rejected','spam') NOT NULL DEFAULT 'new',
  `internal_notes`      TEXT            DEFAULT NULL,
  `admin_mail_sent`     TINYINT(1)      NOT NULL DEFAULT 0,
  `candidate_mail_sent` TINYINT(1)      NOT NULL DEFAULT 0,
  `consent_at`          DATETIME        DEFAULT NULL,
  `created_at`          TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_career_app_ref` (`reference`),
  KEY `idx_career_app_offer` (`offer_slug`, `created_at`),
  KEY `idx_career_app_status` (`status`, `created_at`),
  KEY `idx_career_app_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
