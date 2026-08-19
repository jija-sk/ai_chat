-- AI chat persistence tables.
-- The project database prefix is z_, so these names match the configured database.

CREATE TABLE IF NOT EXISTS `z_ai_conversations` (
    `id` varchar(64) NOT NULL,
    `title` varchar(120) NOT NULL DEFAULT '新对话',
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_ai_conversations_updated_at` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `z_ai_messages` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `conversation_id` varchar(64) NOT NULL,
    `role` varchar(16) NOT NULL,
    `content` longtext NOT NULL,
    `created_at` datetime NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_ai_messages_conversation_id` (`conversation_id`),
    KEY `idx_ai_messages_created_at` (`conversation_id`, `created_at`),
    CONSTRAINT `fk_ai_messages_conversation`
        FOREIGN KEY (`conversation_id`) REFERENCES `z_ai_conversations` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
