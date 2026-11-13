-- =============================================================================
-- Migration versionnée et idempotente : 20261113_seo_etape3_indexation
-- Objectif (Partie C) : Concentrer l'indexation Google sur les pages françaises
--   1. Ajout conditionnel de `site_languages.is_indexable` (TINYINT(1) DEFAULT 0)
--      sans jamais écraser un réglage existant dans /admin/languages.php
--   2. Backfill non destructif de `career_offers.updated_at` sur les offres issues
--      du catalogue initial non modifiées depuis leur création automatique
-- Exécution CLI recommandée (compatible MySQL, SQLite et JSON) :
--   php scripts/migrate-seo-etape3-indexation.php
-- =============================================================================

CREATE TABLE IF NOT EXISTS schema_migrations (
  version VARCHAR(64) PRIMARY KEY,
  description VARCHAR(255) NOT NULL,
  applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @has_idx_col := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'site_languages'
    AND COLUMN_NAME = 'is_indexable'
);
SET @sql_add_idx := IF(
  @has_idx_col = 0,
  'ALTER TABLE site_languages ADD COLUMN is_indexable TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active',
  'SELECT 1'
);
PREPARE stmt_idx FROM @sql_add_idx;
EXECUTE stmt_idx;
DEALLOCATE PREPARE stmt_idx;

UPDATE site_languages
SET is_indexable = 1
WHERE (is_default = 1 OR code = 'fr') AND is_indexable = 0;

UPDATE career_offers
SET updated_at = CONCAT(published_at, ' 09:00:00')
WHERE published_at IS NOT NULL
  AND ABS(TIMESTAMPDIFF(SECOND, created_at, updated_at)) <= 2
  AND DATE(updated_at) > published_at;

INSERT IGNORE INTO schema_migrations (version, description)
VALUES ('20261113_seo_etape3_indexation', 'Indexation par langue (is_indexable=0 par défaut sur langues secondaires), vraies dates lastmod et suppression Accept-Language');
