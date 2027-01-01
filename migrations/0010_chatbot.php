<?php

declare(strict_types=1);

return [
    'CREATE TABLE IF NOT EXISTS ai_provider (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(80) NOT NULL,
        base_url VARCHAR(300) NOT NULL,
        model VARCHAR(190) NOT NULL,
        api_key_cipher TEXT NOT NULL,
        api_key_hint VARCHAR(4) NOT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 0,
        position INT UNSIGNED NOT NULL DEFAULT 0,
        daily_limit INT UNSIGNED NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        INDEX idx_ai_provider_position (position, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS chat_conversation (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        public_id CHAR(32) NOT NULL,
        session_hash CHAR(64) NOT NULL,
        locale VARCHAR(10) NOT NULL DEFAULT \'fr\',
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uniq_chat_conversation_public (public_id),
        INDEX idx_chat_conversation_updated (updated_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS chat_message (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        conversation_id INT UNSIGNED NOT NULL,
        role VARCHAR(20) NOT NULL,
        body TEXT NOT NULL,
        provider_id INT UNSIGNED NULL,
        tokens_sent INT UNSIGNED NULL,
        tokens_received INT UNSIGNED NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        INDEX idx_chat_message_conversation (conversation_id, id),
        INDEX idx_chat_message_provider_day (provider_id, created_at),
        CONSTRAINT fk_chat_message_conversation FOREIGN KEY (conversation_id)
            REFERENCES chat_conversation (id) ON DELETE CASCADE,
        CONSTRAINT fk_chat_message_provider FOREIGN KEY (provider_id)
            REFERENCES ai_provider (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS chat_passage (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        locale VARCHAR(10) NOT NULL,
        source_type VARCHAR(30) NOT NULL,
        source_key VARCHAR(190) NOT NULL,
        title VARCHAR(190) NOT NULL,
        url VARCHAR(300) NOT NULL,
        body TEXT NOT NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        INDEX idx_chat_passage_source (locale, source_type, source_key),
        FULLTEXT KEY ft_chat_passage (title, body)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
];
