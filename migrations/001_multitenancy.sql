-- ==========================================================
-- House Rules (prefix: brandy_) - Multi-Tenancy Migration
-- Idempotent live migration for existing deployments
-- ==========================================================

SET NAMES utf8mb4;

-- 1. Create brandy_workspaces
CREATE TABLE IF NOT EXISTS `brandy_workspaces` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(150) NOT NULL UNIQUE,
  `invite_code` VARCHAR(32) NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Create brandy_workspace_members
CREATE TABLE IF NOT EXISTS `brandy_workspace_members` (
  `workspace_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `role` ENUM('owner', 'admin', 'member') NOT NULL DEFAULT 'member',
  `joined_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`workspace_id`, `user_id`),
  INDEX `idx_ws_members_user` (`user_id`),
  CONSTRAINT `fk_brandy_ws_members_ws` FOREIGN KEY (`workspace_id`) REFERENCES `brandy_workspaces` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_brandy_ws_members_user` FOREIGN KEY (`user_id`) REFERENCES `brandy_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Seed Default Workspace (id=1) if missing
INSERT IGNORE INTO `brandy_workspaces` (`id`, `name`, `slug`, `invite_code`)
VALUES (1, 'Default Workspace', 'default', 'HR-DEFAULT01');

-- 4. Backfill existing users into Default Workspace
INSERT IGNORE INTO `brandy_workspace_members` (`workspace_id`, `user_id`, `role`)
SELECT 1, `id`, IF(`role` = 'admin', 'owner', 'member') FROM `brandy_users`;

-- 5. Add workspace_id to brandy_brands (run if column does not exist)
ALTER TABLE `brandy_brands`
  ADD COLUMN IF NOT EXISTS `workspace_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`,
  ADD INDEX IF NOT EXISTS `idx_brandy_brands_workspace` (`workspace_id`);

-- 6. Add workspace_id to brandy_settings (nullable: NULL = global defaults)
ALTER TABLE `brandy_settings`
  ADD COLUMN IF NOT EXISTS `workspace_id` INT UNSIGNED NULL DEFAULT NULL AFTER `id`;

-- 7. Ensure magic_token columns exist on brandy_users
ALTER TABLE `brandy_users`
  ADD COLUMN IF NOT EXISTS `magic_token` VARCHAR(64) NULL AFTER `api_key`,
  ADD COLUMN IF NOT EXISTS `magic_token_expires` DATETIME NULL AFTER `magic_token`;
