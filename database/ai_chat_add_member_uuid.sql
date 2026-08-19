-- Bind AI conversations to authenticated members.
-- Existing development conversations remain unowned and will not be exposed.

ALTER TABLE `z_ai_conversations`
    ADD COLUMN `member_uuid` bigint unsigned NULL AFTER `id`,
    ADD KEY `idx_ai_conversations_member_updated` (`member_uuid`, `updated_at`);
