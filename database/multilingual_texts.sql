-- Prime Vision Solutions : tables d'édition des textes du site & option multilingue
-- Note : ces tables sont également créées automatiquement par src/Cms/i18n.php dès que MySQL est actif.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS site_languages (
 code VARCHAR(10) NOT NULL PRIMARY KEY,
 label VARCHAR(80) NOT NULL,
 native_label VARCHAR(80) NOT NULL,
 flag_code VARCHAR(10) NOT NULL DEFAULT '',
 is_default TINYINT(1) NOT NULL DEFAULT 0,
 is_active TINYINT(1) NOT NULL DEFAULT 0,
 is_indexable TINYINT(1) NOT NULL DEFAULT 0,
 sort_order INT NOT NULL DEFAULT 10,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_texts (
 text_key VARCHAR(190) NOT NULL,
 lang_code VARCHAR(10) NOT NULL,
 text_value MEDIUMTEXT NOT NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (text_key, lang_code),
 INDEX idx_site_texts_lang (lang_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_article_translations (
 entity_type ENUM('article','page','realisation') NOT NULL DEFAULT 'article',
 slug VARCHAR(120) NOT NULL,
 lang_code VARCHAR(10) NOT NULL,
 payload LONGTEXT NOT NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (entity_type, slug, lang_code),
 INDEX idx_art_trans_lang (lang_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO site_languages (code, label, native_label, flag_code, is_default, is_active, sort_order) VALUES
('fr', 'Français', 'Français', 'fr', 1, 1, 1)
ON DUPLICATE KEY UPDATE label=VALUES(label), is_default=1, is_active=1;
