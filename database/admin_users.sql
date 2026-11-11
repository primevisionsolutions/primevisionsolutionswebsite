-- Comptes utilisateurs de l'administration : créé et mis à jour automatiquement par PHP au premier accès,
-- ou importable manuellement via phpMyAdmin si souhaité.
CREATE TABLE IF NOT EXISTS admin_users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 first_name VARCHAR(100) NOT NULL DEFAULT '',
 last_name VARCHAR(100) NOT NULL DEFAULT '',
 name VARCHAR(190) NOT NULL DEFAULT '',
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 totp_secret VARCHAR(64) NULL DEFAULT NULL,
 totp_last_step BIGINT NULL DEFAULT NULL,
 role ENUM('super_admin','editor') NOT NULL DEFAULT 'super_admin',
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 last_login_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
