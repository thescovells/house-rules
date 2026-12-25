-- ==========================================================
-- House Rules - AI-First Brand Guidelines System Database Schema
-- Database: MySQL 8.0+ / MariaDB 10.4+ (InnoDB, utf8mb4)
-- Table Prefix: brandy_ (preserved for live table compatibility)
-- ==========================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 0. Users & API Keys Table
CREATE TABLE IF NOT EXISTS `brandy_users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `name` VARCHAR(255) NULL,
  `role` ENUM('admin', 'member') NOT NULL DEFAULT 'member',
  `api_key` VARCHAR(64) NOT NULL UNIQUE,
  `magic_token` VARCHAR(64) NULL,
  `magic_token_expires` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `last_login_at` TIMESTAMP NULL,
  INDEX `idx_users_email` (`email`),
  INDEX `idx_users_apikey` (`api_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 0b. Workspaces (Multi-Tenant Isolation Root)
CREATE TABLE IF NOT EXISTS `brandy_workspaces` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(150) NOT NULL UNIQUE,
  `invite_code` VARCHAR(32) NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 0c. Workspace Memberships
CREATE TABLE IF NOT EXISTS `brandy_workspace_members` (
  `workspace_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `role` ENUM('owner', 'admin', 'member') NOT NULL DEFAULT 'member',
  `joined_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`workspace_id`, `user_id`),
  INDEX `idx_ws_members_user` (`user_id`),
  FOREIGN KEY (`workspace_id`) REFERENCES `brandy_workspaces` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `brandy_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1. Brands Table (Scoped by workspace_id)
CREATE TABLE IF NOT EXISTS `brandy_brands` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `workspace_id` INT UNSIGNED NOT NULL DEFAULT 1,
  `uuid` VARCHAR(36) NOT NULL UNIQUE,
  `name` VARCHAR(255) NOT NULL,
  `type` ENUM('agency', 'client') NOT NULL DEFAULT 'client',
  `tagline` VARCHAR(255) NULL,
  `system_prompt_primer` TEXT NULL COMMENT 'The core identity injected at the top of an LLM system prompt',
  `competitor_watchouts` TEXT NULL COMMENT 'Global red flags competitors own and must be avoided',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`workspace_id`) REFERENCES `brandy_workspaces` (`id`) ON DELETE CASCADE,
  INDEX `idx_brandy_brands_workspace` (`workspace_id`),
  INDEX `idx_brandy_brands_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Visual Identity: Brand Colors
CREATE TABLE IF NOT EXISTS `brandy_brand_colors` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `brand_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `hex` VARCHAR(7) NOT NULL,
  `rgb` VARCHAR(25) NULL,
  `is_primary_brand_color` TINYINT(1) NOT NULL DEFAULT 0,
  `usage_domain` ENUM('external', 'internal_only', 'any') NOT NULL DEFAULT 'any',
  `ratio_guidelines_markdown` TEXT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`brand_id`) REFERENCES `brandy_brands` (`id`) ON DELETE CASCADE,
  INDEX `idx_brand_colors_brand` (`brand_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Visual Identity: Color Pairings
CREATE TABLE IF NOT EXISTS `brandy_color_pairings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `brand_id` INT UNSIGNED NOT NULL,
  `background_color_id` INT UNSIGNED NOT NULL,
  `allowed_headline_colors` JSON NULL,
  `allowed_body_colors` JSON NULL,
  `pairing_notes` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`brand_id`) REFERENCES `brandy_brands` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`background_color_id`) REFERENCES `brandy_brand_colors` (`id`) ON DELETE CASCADE,
  INDEX `idx_pairings_brand` (`brand_id`),
  INDEX `idx_pairings_bg` (`background_color_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Visual Identity: Brand Logos
CREATE TABLE IF NOT EXISTS `brandy_brand_logos` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `brand_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL DEFAULT 'Primary Logo',
  `orientation` ENUM('landscape', 'portrait', 'square', 'symbol_only') NOT NULL DEFAULT 'landscape',
  `mode` ENUM('light', 'dark', 'any') NOT NULL DEFAULT 'any',
  `url_embeddable_svg` VARCHAR(500) NULL,
  `url_download_png` VARCHAR(500) NULL,
  `clear_space_rules` TEXT NULL,
  `min_size_digital_px` INT UNSIGNED NOT NULL DEFAULT 24,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`brand_id`) REFERENCES `brandy_brands` (`id`) ON DELETE CASCADE,
  INDEX `idx_logos_brand` (`brand_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Visual Identity: Brand Typography
CREATE TABLE IF NOT EXISTS `brandy_brand_typography` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `brand_id` INT UNSIGNED NOT NULL,
  `role` ENUM('primary', 'secondary', 'fallback', 'accent') NOT NULL DEFAULT 'primary',
  `font_family` VARCHAR(255) NOT NULL,
  `weights` VARCHAR(100) NULL DEFAULT '400, 700',
  `url_embed` VARCHAR(500) NULL,
  `url_download` VARCHAR(500) NULL,
  `usage_markdown` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`brand_id`) REFERENCES `brandy_brands` (`id`) ON DELETE CASCADE,
  INDEX `idx_typo_brand` (`brand_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Strategic Assets: Jenni Romaniuk Distinctive Asset Grid
CREATE TABLE IF NOT EXISTS `brandy_distinctive_assets` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `brand_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `type` ENUM('audio', 'visual', 'tagline', 'shape', 'character') NOT NULL DEFAULT 'visual',
  `fame_score` TINYINT UNSIGNED NOT NULL DEFAULT 50,
  `uniqueness_score` TINYINT UNSIGNED NOT NULL DEFAULT 50,
  `strategy_tag` ENUM('ignore', 'invest', 'maintain', 'capitalize') NOT NULL DEFAULT 'invest',
  `url_embed` VARCHAR(500) NULL,
  `url_download` VARCHAR(500) NULL,
  `usage_rules` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`brand_id`) REFERENCES `brandy_brands` (`id`) ON DELETE CASCADE,
  INDEX `idx_distinctive_brand` (`brand_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Guidelines: Copy & Tone of Voice
CREATE TABLE IF NOT EXISTS `brandy_guidelines_copy` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `brand_id` INT UNSIGNED NOT NULL UNIQUE,
  `tov_pillars` JSON NULL,
  `tov_do_markdown` TEXT NULL,
  `tov_dont_markdown` TEXT NULL,
  `sample_copy_markdown` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`brand_id`) REFERENCES `brandy_brands` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Guidelines: Visual & Imagery
CREATE TABLE IF NOT EXISTS `brandy_guidelines_visual` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `brand_id` INT UNSIGNED NOT NULL UNIQUE,
  `imagery_description` TEXT NULL,
  `imagery_exemplars_do` JSON NULL,
  `imagery_exemplars_dont` JSON NULL,
  `illustration_description` TEXT NULL,
  `illustration_exemplars_do` JSON NULL,
  `illustration_exemplars_dont` JSON NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`brand_id`) REFERENCES `brandy_brands` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Resources: Icon Sets & Icons
CREATE TABLE IF NOT EXISTS `brandy_icon_sets` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `brand_id` INT UNSIGNED NOT NULL,
  `set_name` VARCHAR(255) NOT NULL,
  `url_download` VARCHAR(500) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`brand_id`) REFERENCES `brandy_brands` (`id`) ON DELETE CASCADE,
  INDEX `idx_icon_sets_brand` (`brand_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `brandy_icons` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `icon_set_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `url_embed_svg` VARCHAR(500) NULL,
  `semantic_meaning` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`icon_set_id`) REFERENCES `brandy_icon_sets` (`id`) ON DELETE CASCADE,
  INDEX `idx_icons_set` (`icon_set_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Resources: Templates
CREATE TABLE IF NOT EXISTS `brandy_templates` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `brand_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `type` ENUM('ppt', 'canva', 'figma', 'html', 'notion') NOT NULL DEFAULT 'figma',
  `url_download` VARCHAR(500) NOT NULL,
  `description` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`brand_id`) REFERENCES `brandy_brands` (`id`) ON DELETE CASCADE,
  INDEX `idx_templates_brand` (`brand_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Resources: Best-in-Class Exemplars
CREATE TABLE IF NOT EXISTS `brandy_best_in_class_exemplars` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `brand_id` INT UNSIGNED NOT NULL,
  `campaign_name` VARCHAR(255) NOT NULL,
  `format` ENUM('web', 'video', 'social', 'display', 'print_ooh') NOT NULL DEFAULT 'web',
  `url` VARCHAR(500) NULL,
  `image_preview` VARCHAR(500) NULL,
  `why_it_works` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`brand_id`) REFERENCES `brandy_brands` (`id`) ON DELETE CASCADE,
  INDEX `idx_exemplars_brand` (`brand_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Agentic Ingestion Jobs & Staging Area
CREATE TABLE IF NOT EXISTS `brandy_ingestion_jobs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `brand_id` INT UNSIGNED NOT NULL,
  `filename` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(500) NOT NULL,
  `file_type` VARCHAR(50) NOT NULL,
  `status` ENUM('pending', 'processing', 'completed', 'failed') NOT NULL DEFAULT 'pending',
  `extracted_json` LONGTEXT NULL,
  `error_message` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`brand_id`) REFERENCES `brandy_brands` (`id`) ON DELETE CASCADE,
  INDEX `idx_ingest_brand` (`brand_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `brandy_staging_items` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `job_id` INT UNSIGNED NOT NULL,
  `brand_id` INT UNSIGNED NOT NULL,
  `category` VARCHAR(50) NOT NULL,
  `extracted_data` JSON NOT NULL,
  `confidence_score` TINYINT UNSIGNED NOT NULL DEFAULT 85,
  `status` ENUM('pending', 'approved', 'rejected', 'committed') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`job_id`) REFERENCES `brandy_ingestion_jobs` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`brand_id`) REFERENCES `brandy_brands` (`id`) ON DELETE CASCADE,
  INDEX `idx_staging_job` (`job_id`),
  INDEX `idx_staging_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Workspace & Global Settings (workspace_id NULL = global default)
CREATE TABLE IF NOT EXISTS `brandy_settings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `workspace_id` INT UNSIGNED NULL DEFAULT NULL,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_workspace_setting` (`workspace_id`, `setting_key`),
  FOREIGN KEY (`workspace_id`) REFERENCES `brandy_workspaces` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- SEED DATA: Default Workspace & Showcase Brand (Aether Systems)
-- ==========================================================

INSERT IGNORE INTO `brandy_workspaces` (`id`, `name`, `slug`, `invite_code`)
VALUES (1, 'Default Workspace', 'default', 'HR-DEFAULT01');

INSERT INTO `brandy_brands` (`id`, `workspace_id`, `uuid`, `name`, `type`, `tagline`, `system_prompt_primer`, `competitor_watchouts`)
VALUES (
  1,
  1,
  'a1b2c3d4-e5f6-7890-abcd-ef1234567890',
  'Aether Systems',
  'client',
  'Autonomous Infrastructure for the Intelligent Edge',
  'You are generating copy and visual assets for Aether Systems, an enterprise AI infrastructure company. Our voice is authoritative, direct, and engineered for clarity. We speak with technical precision without unnecessary buzzwords or hype. Always prioritize substance over fluff.',
  '### Competitor Red Lines\n- **Never use vibrant purple (#7B2CBF) as a primary brand background**; this is owned by competitor NexusAI.\n- **Banned messaging:** Do NOT use words like "Revolutionize", "Paradigm shift", or "Disruptive" — these are heavily associated with legacy marketing from Vertex Cloud.\n- **Imagery Red Line:** Never depict glowing neural brains, floating holographic cubes, or handshakes with robots. All visuals must reflect realistic, robust engineering.'
) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `brandy_brand_colors` (`id`, `brand_id`, `name`, `hex`, `rgb`, `is_primary_brand_color`, `usage_domain`, `ratio_guidelines_markdown`, `sort_order`)
VALUES
(1, 1, 'Obsidian Deep', '#0F172A', '15, 23, 42', 1, 'any', 'Primary dark background and dominant UI canvas color. Minimum 40% presence in high-contrast layouts.', 1),
(2, 1, 'Cyan Pulse', '#06B6D4', '6, 182, 212', 1, 'external', 'Primary accent and interactive focus color. Used for primary CTAs and critical data highlights. Do not exceed 20% surface area.', 2),
(3, 1, 'Pure Mist', '#F8FAFC', '248, 250, 252', 0, 'any', 'Headline copy on dark canvas, or primary background for light mode documentation.', 3),
(4, 1, 'Steel Gray', '#64748B', '100, 116, 139', 0, 'any', 'Secondary body copy, subtle borders, and inactive UI states.', 4),
(5, 1, 'Amber Alert', '#F59E0B', '245, 158, 11', 0, 'internal_only', 'Internal monitoring, system warnings, and diagnostic telemetry only. Do not use in public ad creatives.', 5)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `brandy_color_pairings` (`id`, `brand_id`, `background_color_id`, `allowed_headline_colors`, `allowed_body_colors`, `pairing_notes`)
VALUES
(1, 1, 1, '[3, 2]', '[3, 4]', 'On Obsidian Deep (#0F172A), headlines must be Pure Mist (#F8FAFC) or Cyan Pulse (#06B6D4). Body copy must be Pure Mist or Steel Gray for WCAG AAA contrast.'),
(2, 1, 3, '[1]', '[1, 4]', 'On Pure Mist (#F8FAFC) backgrounds, headlines and body must use Obsidian Deep (#0F172A). Never use Cyan Pulse for body text on light backgrounds.')
ON DUPLICATE KEY UPDATE `pairing_notes` = VALUES(`pairing_notes`);

INSERT INTO `brandy_brand_logos` (`id`, `brand_id`, `name`, `orientation`, `mode`, `url_embeddable_svg`, `url_download_png`, `clear_space_rules`, `min_size_digital_px`)
VALUES
(1, 1, 'Primary Landscape Light Mode', 'landscape', 'light', '/house-rules/assets/demo/aether-logo-dark.svg', '/house-rules/assets/demo/aether-logo-dark.png', 'Maintain clear space equal to the height of the letter "A" on all four sides. Never position closer than 24px to layout edges.', 32),
(2, 1, 'Primary Landscape Dark Mode', 'landscape', 'dark', '/house-rules/assets/demo/aether-logo-light.svg', '/house-rules/assets/demo/aether-logo-light.png', 'Use on Obsidian Deep or dark imagery. Clear space equal to 1x the icon symbol height.', 32),
(3, 1, 'Mark Symbol Icon', 'symbol_only', 'any', '/house-rules/assets/demo/aether-symbol.svg', '/house-rules/assets/demo/aether-symbol.png', 'For app icons, favicons, and avatars. Minimum digital display size is 16px.', 16)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `brandy_brand_typography` (`id`, `brand_id`, `role`, `font_family`, `weights`, `url_embed`, `url_download`, `usage_markdown`)
VALUES
(1, 1, 'primary', 'Plus Jakarta Sans', '400, 600, 700, 800', 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap', 'https://fonts.google.com/specimen/Plus+Jakarta+Sans', 'Primary font for all UI elements, navigation, hero headers, and titles. H1 and H2 should use weight 700 or 800 with tight letter-spacing (-0.02em).'),
(2, 1, 'secondary', 'Inter', '400, 500, 600', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap', 'https://fonts.google.com/specimen/Inter', 'Used for long-form documentation, table data, and secondary UI metadata. Optimal line height 1.6.'),
(3, 1, 'fallback', 'JetBrains Mono', '400, 500', 'https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&display=swap', 'https://fonts.google.com/specimen/JetBrains+Mono', 'Code snippets, API parameters, terminal outputs, and system metrics.')
ON DUPLICATE KEY UPDATE `font_family` = VALUES(`font_family`);

INSERT INTO `brandy_distinctive_assets` (`id`, `brand_id`, `name`, `type`, `fame_score`, `uniqueness_score`, `strategy_tag`, `url_embed`, `usage_rules`)
VALUES
(1, 1, 'The Cyan Pulse Vector', 'shape', 85, 92, 'capitalize', '/house-rules/assets/demo/aether-symbol.svg', 'Our hallmark 3-point geometric pulse. Must be present on all flagship product screens and executive presentations. Capitalize on high fame and uniqueness.'),
(2, 1, 'Engineered for Zero Downtime', 'tagline', 65, 80, 'maintain', NULL, 'Core corporate tagline. Maintain presence in all enterprise pitch decks and website footers.'),
(3, 1, 'Dark-Mode Grid Surface Aesthetic', 'visual', 78, 55, 'invest', NULL, 'Obsidian deep canvas with subtle 1px grid lines. Invest in increasing uniqueness through consistent visual treatment across all web experiences.')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `brandy_guidelines_copy` (`id`, `brand_id`, `tov_pillars`, `tov_do_markdown`, `tov_dont_markdown`, `sample_copy_markdown`)
VALUES (
  1,
  1,
  '["Architectural Authority", "Engineered Clarity", "Pragmatic & Direct", "Substance Over Hype"]',
  '### Tone of Voice Do\'s\n- **Lead with metrics and verified capabilities:** (e.g., "Processes 50,000 queries per second at sub-5ms latency").\n- **Use crisp, active verbs:** "Deploy", "Orchestrate", "Benchmark", "Isolate".\n- **Speak directly to senior engineers and architects:** Respect their intelligence; do not over-simplify architectural realities.\n- **Keep sentence structure punchy and confident.**',
  '### Tone of Voice Don\'ts\n- **No empty buzzwords:** Banned: "Magic", "Effortless", "Game-changing", "Revolutionary", "Next-gen".\n- **No hand-waving claims:** Never say "Unlimited scalability" without defining bounds or SLAs.\n- **Competitor catchphrase watchout:** Avoid "Single Pane of Glass" (owned by CloudShield) and "Autonomous Everything" (owned by Vertex).',
  '### Benchmark Copy\n"Enterprise workloads cannot tolerate non-deterministic failure. Aether Systems provides isolated, mathematically verified edge compute pipelines with millisecond predictability."'
) ON DUPLICATE KEY UPDATE `brand_id` = VALUES(`brand_id`);

INSERT INTO `brandy_guidelines_visual` (`id`, `brand_id`, `imagery_description`, `imagery_exemplars_do`, `imagery_exemplars_dont`, `illustration_description`)
VALUES (
  1,
  1,
  'Visuals must convey precision engineering, physical datacenter architecture, and modern developer environments. Lighting should be moody, dark-mode biased with subtle cyan/blue backlighting. Real humans in photography should be focused on complex problem solving in authentic modern technical workspaces.',
  '["/house-rules/assets/demo/visual-do-1.jpg", "/house-rules/assets/demo/visual-do-2.jpg"]',
  '["/house-rules/assets/demo/visual-dont-1.jpg"]',
  'Vector schematics, isometric topology diagrams, and high-precision line art. Stroke width consistent at 1.5px or 2px.'
) ON DUPLICATE KEY UPDATE `brand_id` = VALUES(`brand_id`);

INSERT IGNORE INTO `brandy_settings` (`workspace_id`, `setting_key`, `setting_value`)
VALUES
(NULL, 'gemini_api_key', ''),
(NULL, 'gemini_model', 'gemini-3.7-flash'),
(NULL, 'app_theme', 'dark'),
(NULL, 'auth_domain_restriction', '');

SET FOREIGN_KEY_CHECKS = 1;
