<?php
/**
 * House Rules - Database Connection & Abstraction Layer
 */

require_once __DIR__ . '/config.php';

class DB {
    private static ?PDO $instance = null;

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                throw new Exception("Database Connection Error: " . $e->getMessage());
            }
        }
        return self::$instance;
    }

    /**
     * Check if core tables exist
     */
    public static function isInstalled(): bool {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->query("SHOW TABLES LIKE '" . DB_PREFIX . "brands'");
            if (!$stmt->fetch()) {
                return false;
            }
            self::ensureMultiTenancySchema($pdo);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Idempotently upgrade legacy single-tenant brandy_* tables to multi-tenant workspace schema
     */
    public static function ensureMultiTenancySchema(?PDO $pdo = null): void {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            $pdo = $pdo ?: self::getConnection();
            $hasWorkspaces = (bool)$pdo->query("SHOW TABLES LIKE '" . DB_PREFIX . "workspaces'")->fetch();
            if ($hasWorkspaces) {
                return;
            }

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "workspaces` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `name` VARCHAR(150) NOT NULL,
                    `slug` VARCHAR(150) NOT NULL UNIQUE,
                    `invite_code` VARCHAR(32) NOT NULL UNIQUE,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "workspace_members` (
                    `workspace_id` INT UNSIGNED NOT NULL,
                    `user_id` INT UNSIGNED NOT NULL,
                    `role` ENUM('owner', 'admin', 'member') NOT NULL DEFAULT 'member',
                    `joined_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`workspace_id`, `user_id`),
                    INDEX `idx_ws_members_user` (`user_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                INSERT IGNORE INTO `" . DB_PREFIX . "workspaces` (`id`, `name`, `slug`, `invite_code`)
                VALUES (1, 'Default Workspace', 'default', 'HR-DEFAULT01')
            ");

            $pdo->exec("
                INSERT IGNORE INTO `" . DB_PREFIX . "workspace_members` (`workspace_id`, `user_id`, `role`)
                SELECT 1, `id`, IF(`role` = 'admin', 'owner', 'member') FROM `" . DB_PREFIX . "users`
            ");

            // Add workspace_id to brandy_brands if missing
            $colBrand = $pdo->query("SHOW COLUMNS FROM `" . DB_PREFIX . "brands` LIKE 'workspace_id'")->fetch();
            if (!$colBrand) {
                $pdo->exec("ALTER TABLE `" . DB_PREFIX . "brands` ADD COLUMN `workspace_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`");
                $pdo->exec("ALTER TABLE `" . DB_PREFIX . "brands` ADD INDEX `idx_brandy_brands_workspace` (`workspace_id`)");
            }

            // Add workspace_id to brandy_settings if missing
            $colSettings = $pdo->query("SHOW COLUMNS FROM `" . DB_PREFIX . "settings` LIKE 'workspace_id'")->fetch();
            if (!$colSettings) {
                $pdo->exec("ALTER TABLE `" . DB_PREFIX . "settings` ADD COLUMN `workspace_id` INT UNSIGNED NULL DEFAULT NULL AFTER `id`");
                try {
                    $pdo->exec("ALTER TABLE `" . DB_PREFIX . "settings` DROP INDEX `setting_key`");
                } catch (Exception $e) {}
                try {
                    $pdo->exec("ALTER TABLE `" . DB_PREFIX . "settings` ADD UNIQUE KEY `uq_workspace_setting` (`workspace_id`, `setting_key`)");
                } catch (Exception $e) {}
            }

            // Ensure magic_token columns exist on brandy_users
            $colMagic = $pdo->query("SHOW COLUMNS FROM `" . DB_PREFIX . "users` LIKE 'magic_token'")->fetch();
            if (!$colMagic) {
                $pdo->exec("ALTER TABLE `" . DB_PREFIX . "users` ADD COLUMN `magic_token` VARCHAR(64) NULL AFTER `api_key`, ADD COLUMN `magic_token_expires` DATETIME NULL AFTER `magic_token`");
            }
        } catch (Exception $e) {
            // Do not crash app on restricted DDL privileges; migration SQL is also in migrations/001_multitenancy.sql
        }
    }

    /**
     * Get a setting by key (workspace-scoped first, then global NULL fallback)
     */
    public static function getSetting(string $key, $default = null, ?int $workspaceId = null) {
        try {
            $pdo = self::getConnection();
            if ($workspaceId !== null) {
                $stmt = $pdo->prepare("SELECT setting_value FROM " . DB_PREFIX . "settings WHERE workspace_id = ? AND setting_key = ? LIMIT 1");
                $stmt->execute([$workspaceId, $key]);
                $row = $stmt->fetch();
                if ($row) {
                    return $row['setting_value'];
                }
            }
            $stmt = $pdo->prepare("SELECT setting_value FROM " . DB_PREFIX . "settings WHERE workspace_id IS NULL AND setting_key = ? LIMIT 1");
            $stmt->execute([$key]);
            $row = $stmt->fetch();
            return $row ? $row['setting_value'] : $default;
        } catch (Exception $e) {
            return $default;
        }
    }

    /**
     * Set a setting by key (workspace-scoped or global when workspaceId is null)
     */
    public static function setSetting(string $key, string $value, ?int $workspaceId = null): bool {
        try {
            $pdo = self::getConnection();
            if ($workspaceId !== null) {
                $stmt = $pdo->prepare("SELECT id FROM " . DB_PREFIX . "settings WHERE workspace_id = ? AND setting_key = ? LIMIT 1");
                $stmt->execute([$workspaceId, $key]);
                $existing = $stmt->fetch();
                if ($existing) {
                    $upd = $pdo->prepare("UPDATE " . DB_PREFIX . "settings SET setting_value = ?, updated_at = NOW() WHERE id = ?");
                    return $upd->execute([$value, $existing['id']]);
                }
                $ins = $pdo->prepare("INSERT INTO " . DB_PREFIX . "settings (workspace_id, setting_key, setting_value, updated_at) VALUES (?, ?, ?, NOW())");
                return $ins->execute([$workspaceId, $key, $value]);
            }

            $stmt = $pdo->prepare("SELECT id FROM " . DB_PREFIX . "settings WHERE workspace_id IS NULL AND setting_key = ? LIMIT 1");
            $stmt->execute([$key]);
            $existing = $stmt->fetch();
            if ($existing) {
                $upd = $pdo->prepare("UPDATE " . DB_PREFIX . "settings SET setting_value = ?, updated_at = NOW() WHERE id = ?");
                return $upd->execute([$value, $existing['id']]);
            }
            $ins = $pdo->prepare("INSERT INTO " . DB_PREFIX . "settings (workspace_id, setting_key, setting_value, updated_at) VALUES (NULL, ?, ?, NOW())");
            return $ins->execute([$key, $value]);
        } catch (Exception $e) {
            return false;
        }
    }
}
