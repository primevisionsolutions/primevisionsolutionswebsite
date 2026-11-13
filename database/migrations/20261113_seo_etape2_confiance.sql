-- =============================================================================
-- Migration versionnée : 20261113_seo_etape2_confiance
-- Objectif : Corrections de confiance SEO / EEAT (étape 2)
--   1. Table de suivi des migrations (schema_migrations)
--   2. Extension de site_article_translations.entity_type pour supporter 'realisation'
--      (traductions FR/EN/IT des réalisations : titres, meta_title, meta_description, img_alts)
-- Les mutations de données JSON en base (cms_records, site_texts, site_article_translations)
-- avec sauvegarde préalable réversible sont exécutées via :
--   php scripts/migrate-seo-etape2-confiance.php --execute
-- =============================================================================

CREATE TABLE IF NOT EXISTS schema_migrations (
  version VARCHAR(64) PRIMARY KEY,
  description VARCHAR(255) NOT NULL,
  applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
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

ALTER TABLE site_article_translations
  MODIFY COLUMN entity_type ENUM('article','page','realisation') NOT NULL DEFAULT 'article';

INSERT IGNORE INTO schema_migrations (version, description)
VALUES ('20261113_seo_etape2_confiance', 'Corrections de confiance SEO/EEAT : toggles accueil, statut prototype, nettoyage Markdown, meta SEO et alt multilingues');
