-- =============================================================================
-- Migration versionnée et idempotente : 20261113_bandeau_reassurance
-- Objectif : Restauration du « Bandeau de réassurance » sur la page d'accueil
--   1. Suivi dans schema_migrations
--   2. Initialisation idempotente des textes FR, EN et IT (home.reassure.text)
--      dans site_texts sans jamais écraser une valeur déjà modifiée dans /admin/
-- Pour initialiser aussi le setting JSON `show_reassurance = true` (uniquement
-- s'il est absent de cms_records.settings) avec sauvegarde préalable :
--   php scripts/migrate-reassurance-bandeau.php
-- =============================================================================

CREATE TABLE IF NOT EXISTS schema_migrations (
  version VARCHAR(64) PRIMARY KEY,
  description VARCHAR(255) NOT NULL,
  applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_texts (
  text_key VARCHAR(190) NOT NULL,
  lang_code VARCHAR(10) NOT NULL,
  text_value TEXT NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (text_key, lang_code),
  INDEX idx_site_texts_lang (lang_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO site_texts (text_key, lang_code, text_value) VALUES
('home.reassure.text', 'fr', 'Technologies : Symfony · Angular · Flutter · React Native · Power BI — Société française, SIRET 130 493 273 — Bureaux : 25 rue de Ponthieu, 75008 Paris'),
('home.reassure.text', 'en', 'Technologies: Symfony · Angular · Flutter · React Native · Power BI — French-registered company, SIRET 130 493 273 — Offices: 25 rue de Ponthieu, 75008 Paris'),
('home.reassure.text', 'it', 'Tecnologie: Symfony · Angular · Flutter · React Native · Power BI — Società registrata in Francia, SIRET 130 493 273 — Uffici: 25 rue de Ponthieu, 75008 Paris');

INSERT IGNORE INTO schema_migrations (version, description)
VALUES ('20261113_bandeau_reassurance', 'Bandeau de réassurance page d’accueil : setting show_reassurance activé par défaut et textes FR/EN/IT');
