-- Newsletter : à importer si vous préférez créer la table à la main (sinon elle se crée automatiquement).
CREATE TABLE IF NOT EXISTS newsletter_subscribers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 email VARCHAR(254) NOT NULL UNIQUE,
 token CHAR(48) NOT NULL UNIQUE,
 status ENUM('pending','confirmed','unsubscribed') NOT NULL DEFAULT 'pending',
 source VARCHAR(40) NOT NULL DEFAULT 'site',
 consent_at DATETIME NULL,
 confirmed_at DATETIME NULL,
 unsubscribed_at DATETIME NULL,
 last_sent_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_nl_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
