<?php
/**
 * House Rules - Brand Data Access Object & Model
 * Strictly scoped by workspace_id for multi-tenant isolation.
 */

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/helpers.php';

class BrandModel {

    // ==========================================
    // BRANDS (Workspace-Scoped)
    // ==========================================

    public static function getAll(int $workspaceId): array {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "brands WHERE workspace_id = ? ORDER BY name ASC");
        $stmt->execute([$workspaceId]);
        return $stmt->fetchAll();
    }

    public static function getById(int $id, int $workspaceId): ?array {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "brands WHERE id = ? AND workspace_id = ?");
        $stmt->execute([$id, $workspaceId]);
        $brand = $stmt->fetch();
        return $brand ?: null;
    }

    public static function getByUuid(string $uuid, int $workspaceId): ?array {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "brands WHERE uuid = ? AND workspace_id = ?");
        $stmt->execute([$uuid, $workspaceId]);
        $brand = $stmt->fetch();
        return $brand ?: null;
    }

    public static function createBrand(array $data, int $workspaceId): int {
        $pdo = DB::getConnection();
        $uuid = $data['uuid'] ?? generateUuid();
        $stmt = $pdo->prepare("
            INSERT INTO " . DB_PREFIX . "brands (workspace_id, uuid, name, type, tagline, system_prompt_primer, competitor_watchouts)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $workspaceId,
            $uuid,
            $data['name'],
            $data['type'] ?? 'client',
            $data['tagline'] ?? null,
            $data['system_prompt_primer'] ?? null,
            $data['competitor_watchouts'] ?? null
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function updateBrand(int $id, array $data, int $workspaceId): bool {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("
            UPDATE " . DB_PREFIX . "brands
            SET name = ?, type = ?, tagline = ?, system_prompt_primer = ?, competitor_watchouts = ?
            WHERE id = ? AND workspace_id = ?
        ");
        return $stmt->execute([
            $data['name'],
            $data['type'] ?? 'client',
            $data['tagline'] ?? null,
            $data['system_prompt_primer'] ?? null,
            $data['competitor_watchouts'] ?? null,
            $id,
            $workspaceId
        ]);
    }

    public static function deleteBrand(int $id, int $workspaceId): bool {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("DELETE FROM " . DB_PREFIX . "brands WHERE id = ? AND workspace_id = ?");
        return $stmt->execute([$id, $workspaceId]);
    }

    // ==========================================
    // COLORS & PAIRINGS
    // ==========================================

    public static function getColors(int $brandId): array {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("
            SELECT * FROM " . DB_PREFIX . "brand_colors
            WHERE brand_id = ?
            ORDER BY is_primary_brand_color DESC, sort_order ASC, id ASC
        ");
        $stmt->execute([$brandId]);
        return $stmt->fetchAll();
    }

    public static function getColorById(int $id, int $brandId): ?array {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "brand_colors WHERE id = ? AND brand_id = ?");
        $stmt->execute([$id, $brandId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function saveColor(array $data): int {
        $pdo = DB::getConnection();
        if (!empty($data['id'])) {
            $stmt = $pdo->prepare("
                UPDATE " . DB_PREFIX . "brand_colors
                SET name = ?, hex = ?, rgb = ?, is_primary_brand_color = ?, usage_domain = ?, ratio_guidelines_markdown = ?
                WHERE id = ? AND brand_id = ?
            ");
            $stmt->execute([
                $data['name'],
                $data['hex'],
                $data['rgb'] ?? null,
                !empty($data['is_primary_brand_color']) ? 1 : 0,
                $data['usage_domain'] ?? 'any',
                $data['ratio_guidelines_markdown'] ?? null,
                $data['id'],
                $data['brand_id']
            ]);
            return (int)$data['id'];
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO " . DB_PREFIX . "brand_colors (brand_id, name, hex, rgb, is_primary_brand_color, usage_domain, ratio_guidelines_markdown)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['brand_id'],
                $data['name'],
                $data['hex'],
                $data['rgb'] ?? null,
                !empty($data['is_primary_brand_color']) ? 1 : 0,
                $data['usage_domain'] ?? 'any',
                $data['ratio_guidelines_markdown'] ?? null
            ]);
            return (int)$pdo->lastInsertId();
        }
    }

    public static function deleteColor(int $id, int $brandId): bool {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("DELETE FROM " . DB_PREFIX . "brand_colors WHERE id = ? AND brand_id = ?");
        return $stmt->execute([$id, $brandId]);
    }

    public static function getColorPairings(int $brandId): array {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("
            SELECT cp.*, bc.name AS bg_name, bc.hex AS bg_hex
            FROM " . DB_PREFIX . "color_pairings cp
            JOIN " . DB_PREFIX . "brand_colors bc ON cp.background_color_id = bc.id
            WHERE cp.brand_id = ?
        ");
        $stmt->execute([$brandId]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['allowed_headline_colors'] = json_decode($row['allowed_headline_colors'] ?? '[]', true) ?: [];
            $row['allowed_body_colors'] = json_decode($row['allowed_body_colors'] ?? '[]', true) ?: [];
        }
        return $rows;
    }

    public static function saveColorPairing(array $data): int {
        $pdo = DB::getConnection();
        $headlineJson = json_encode($data['allowed_headline_colors'] ?? []);
        $bodyJson = json_encode($data['allowed_body_colors'] ?? []);

        if (!empty($data['id'])) {
            $stmt = $pdo->prepare("
                UPDATE " . DB_PREFIX . "color_pairings
                SET background_color_id = ?, allowed_headline_colors = ?, allowed_body_colors = ?, pairing_notes = ?
                WHERE id = ? AND brand_id = ?
            ");
            $stmt->execute([
                $data['background_color_id'],
                $headlineJson,
                $bodyJson,
                $data['pairing_notes'] ?? null,
                $data['id'],
                $data['brand_id']
            ]);
            return (int)$data['id'];
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO " . DB_PREFIX . "color_pairings (brand_id, background_color_id, allowed_headline_colors, allowed_body_colors, pairing_notes)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['brand_id'],
                $data['background_color_id'],
                $headlineJson,
                $bodyJson,
                $data['pairing_notes'] ?? null
            ]);
            return (int)$pdo->lastInsertId();
        }
    }

    public static function deleteColorPairing(int $id, int $brandId): bool {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("DELETE FROM " . DB_PREFIX . "color_pairings WHERE id = ? AND brand_id = ?");
        return $stmt->execute([$id, $brandId]);
    }

    // ==========================================
    // LOGOS
    // ==========================================

    public static function getLogos(int $brandId): array {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "brand_logos WHERE brand_id = ? ORDER BY id ASC");
        $stmt->execute([$brandId]);
        return $stmt->fetchAll();
    }

    public static function saveLogo(array $data): int {
        $pdo = DB::getConnection();
        if (!empty($data['id'])) {
            $stmt = $pdo->prepare("
                UPDATE " . DB_PREFIX . "brand_logos
                SET name = ?, orientation = ?, mode = ?, url_embeddable_svg = ?, url_download_png = ?, clear_space_rules = ?, min_size_digital_px = ?
                WHERE id = ? AND brand_id = ?
            ");
            $stmt->execute([
                $data['name'],
                $data['orientation'] ?? 'landscape',
                $data['mode'] ?? 'any',
                $data['url_embeddable_svg'] ?? null,
                $data['url_download_png'] ?? null,
                $data['clear_space_rules'] ?? null,
                $data['min_size_digital_px'] ?? 24,
                $data['id'],
                $data['brand_id']
            ]);
            return (int)$data['id'];
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO " . DB_PREFIX . "brand_logos (brand_id, name, orientation, mode, url_embeddable_svg, url_download_png, clear_space_rules, min_size_digital_px)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['brand_id'],
                $data['name'],
                $data['orientation'] ?? 'landscape',
                $data['mode'] ?? 'any',
                $data['url_embeddable_svg'] ?? null,
                $data['url_download_png'] ?? null,
                $data['clear_space_rules'] ?? null,
                $data['min_size_digital_px'] ?? 24
            ]);
            return (int)$pdo->lastInsertId();
        }
    }

    public static function deleteLogo(int $id, int $brandId): bool {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("DELETE FROM " . DB_PREFIX . "brand_logos WHERE id = ? AND brand_id = ?");
        return $stmt->execute([$id, $brandId]);
    }

    // ==========================================
    // TYPOGRAPHY
    // ==========================================

    public static function getTypography(int $brandId): array {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "brand_typography WHERE brand_id = ? ORDER BY role ASC, id ASC");
        $stmt->execute([$brandId]);
        return $stmt->fetchAll();
    }

    public static function saveTypography(array $data): int {
        $pdo = DB::getConnection();
        if (!empty($data['id'])) {
            $stmt = $pdo->prepare("
                UPDATE " . DB_PREFIX . "brand_typography
                SET role = ?, font_family = ?, weights = ?, url_embed = ?, url_download = ?, usage_markdown = ?
                WHERE id = ? AND brand_id = ?
            ");
            $stmt->execute([
                $data['role'] ?? 'primary',
                $data['font_family'],
                $data['weights'] ?? null,
                $data['url_embed'] ?? null,
                $data['url_download'] ?? null,
                $data['usage_markdown'] ?? null,
                $data['id'],
                $data['brand_id']
            ]);
            return (int)$data['id'];
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO " . DB_PREFIX . "brand_typography (brand_id, role, font_family, weights, url_embed, url_download, usage_markdown)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['brand_id'],
                $data['role'] ?? 'primary',
                $data['font_family'],
                $data['weights'] ?? null,
                $data['url_embed'] ?? null,
                $data['url_download'] ?? null,
                $data['usage_markdown'] ?? null
            ]);
            return (int)$pdo->lastInsertId();
        }
    }

    public static function deleteTypography(int $id, int $brandId): bool {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("DELETE FROM " . DB_PREFIX . "brand_typography WHERE id = ? AND brand_id = ?");
        return $stmt->execute([$id, $brandId]);
    }

    // ==========================================
    // DISTINCTIVE ASSETS (ROMANIUK GRID)
    // ==========================================

    public static function getDistinctiveAssets(int $brandId): array {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "distinctive_assets WHERE brand_id = ? ORDER BY fame_score DESC, uniqueness_score DESC");
        $stmt->execute([$brandId]);
        return $stmt->fetchAll();
    }

    public static function saveDistinctiveAsset(array $data): int {
        $pdo = DB::getConnection();

        $fame = max(1, min(100, (int)($data['fame_score'] ?? 50)));
        $unique = max(1, min(100, (int)($data['uniqueness_score'] ?? 50)));

        $tag = $data['strategy_tag'] ?? null;
        if (empty($tag)) {
            if ($fame >= 50 && $unique >= 50) {
                $tag = 'capitalize';
            } elseif ($fame >= 50 && $unique < 50) {
                $tag = 'maintain';
            } elseif ($fame < 50 && $unique >= 50) {
                $tag = 'invest';
            } else {
                $tag = 'ignore';
            }
        }

        if (!empty($data['id'])) {
            $stmt = $pdo->prepare("
                UPDATE " . DB_PREFIX . "distinctive_assets
                SET name = ?, type = ?, fame_score = ?, uniqueness_score = ?, strategy_tag = ?, url_embed = ?, url_download = ?, usage_rules = ?
                WHERE id = ? AND brand_id = ?
            ");
            $stmt->execute([
                $data['name'],
                $data['type'] ?? 'visual',
                $fame,
                $unique,
                $tag,
                $data['url_embed'] ?? null,
                $data['url_download'] ?? null,
                $data['usage_rules'] ?? null,
                $data['id'],
                $data['brand_id']
            ]);
            return (int)$data['id'];
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO " . DB_PREFIX . "distinctive_assets (brand_id, name, type, fame_score, uniqueness_score, strategy_tag, url_embed, url_download, usage_rules)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['brand_id'],
                $data['name'],
                $data['type'] ?? 'visual',
                $fame,
                $unique,
                $tag,
                $data['url_embed'] ?? null,
                $data['url_download'] ?? null,
                $data['usage_rules'] ?? null
            ]);
            return (int)$pdo->lastInsertId();
        }
    }

    public static function deleteDistinctiveAsset(int $id, int $brandId): bool {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("DELETE FROM " . DB_PREFIX . "distinctive_assets WHERE id = ? AND brand_id = ?");
        return $stmt->execute([$id, $brandId]);
    }

    // ==========================================
    // GUIDELINES: COPY & TONE OF VOICE
    // ==========================================

    public static function getCopyGuidelines(int $brandId): ?array {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "guidelines_copy WHERE brand_id = ?");
        $stmt->execute([$brandId]);
        $row = $stmt->fetch();
        if ($row) {
            $row['tov_pillars'] = json_decode($row['tov_pillars'] ?? '[]', true) ?: [];
            return $row;
        }
        return null;
    }

    public static function saveCopyGuidelines(int $brandId, array $data): bool {
        $pdo = DB::getConnection();
        $pillarsJson = is_array($data['tov_pillars'] ?? null)
            ? json_encode(array_values(array_filter($data['tov_pillars'])))
            : ($data['tov_pillars'] ?? '[]');

        $stmt = $pdo->prepare("
            INSERT INTO " . DB_PREFIX . "guidelines_copy (brand_id, tov_pillars, tov_do_markdown, tov_dont_markdown, sample_copy_markdown)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                tov_pillars = VALUES(tov_pillars),
                tov_do_markdown = VALUES(tov_do_markdown),
                tov_dont_markdown = VALUES(tov_dont_markdown),
                sample_copy_markdown = VALUES(sample_copy_markdown)
        ");
        return $stmt->execute([
            $brandId,
            $pillarsJson,
            $data['tov_do_markdown'] ?? null,
            $data['tov_dont_markdown'] ?? null,
            $data['sample_copy_markdown'] ?? null
        ]);
    }

    // ==========================================
    // GUIDELINES: VISUAL & IMAGERY
    // ==========================================

    public static function getVisualGuidelines(int $brandId): ?array {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "guidelines_visual WHERE brand_id = ?");
        $stmt->execute([$brandId]);
        $row = $stmt->fetch();
        if ($row) {
            $row['imagery_exemplars_do'] = json_decode($row['imagery_exemplars_do'] ?? '[]', true) ?: [];
            $row['imagery_exemplars_dont'] = json_decode($row['imagery_exemplars_dont'] ?? '[]', true) ?: [];
            $row['illustration_exemplars_do'] = json_decode($row['illustration_exemplars_do'] ?? '[]', true) ?: [];
            $row['illustration_exemplars_dont'] = json_decode($row['illustration_exemplars_dont'] ?? '[]', true) ?: [];
            return $row;
        }
        return null;
    }

    public static function saveVisualGuidelines(int $brandId, array $data): bool {
        $pdo = DB::getConnection();

        $imgDo = is_array($data['imagery_exemplars_do'] ?? null) ? json_encode($data['imagery_exemplars_do']) : ($data['imagery_exemplars_do'] ?? '[]');
        $imgDont = is_array($data['imagery_exemplars_dont'] ?? null) ? json_encode($data['imagery_exemplars_dont']) : ($data['imagery_exemplars_dont'] ?? '[]');
        $illDo = is_array($data['illustration_exemplars_do'] ?? null) ? json_encode($data['illustration_exemplars_do']) : ($data['illustration_exemplars_do'] ?? '[]');
        $illDont = is_array($data['illustration_exemplars_dont'] ?? null) ? json_encode($data['illustration_exemplars_dont']) : ($data['illustration_exemplars_dont'] ?? '[]');

        $stmt = $pdo->prepare("
            INSERT INTO " . DB_PREFIX . "guidelines_visual (
                brand_id, imagery_description, imagery_exemplars_do, imagery_exemplars_dont,
                illustration_description, illustration_exemplars_do, illustration_exemplars_dont
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                imagery_description = VALUES(imagery_description),
                imagery_exemplars_do = VALUES(imagery_exemplars_do),
                imagery_exemplars_dont = VALUES(imagery_exemplars_dont),
                illustration_description = VALUES(illustration_description),
                illustration_exemplars_do = VALUES(illustration_exemplars_do),
                illustration_exemplars_dont = VALUES(illustration_exemplars_dont)
        ");
        return $stmt->execute([
            $brandId,
            $data['imagery_description'] ?? null,
            $imgDo,
            $imgDont,
            $data['illustration_description'] ?? null,
            $illDo,
            $illDont
        ]);
    }

    // ==========================================
    // RESOURCES: ICONS, TEMPLATES, EXEMPLARS
    // ==========================================

    public static function getIconSets(int $brandId): array {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "icon_sets WHERE brand_id = ? ORDER BY id ASC");
        $stmt->execute([$brandId]);
        $sets = $stmt->fetchAll();
        foreach ($sets as &$set) {
            $stmtIcons = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "icons WHERE icon_set_id = ? ORDER BY id ASC");
            $stmtIcons->execute([$set['id']]);
            $set['icons'] = $stmtIcons->fetchAll();
        }
        return $sets;
    }

    public static function saveIconSet(array $data): int {
        $pdo = DB::getConnection();
        if (!empty($data['id'])) {
            $stmt = $pdo->prepare("UPDATE " . DB_PREFIX . "icon_sets SET set_name = ?, url_download = ? WHERE id = ? AND brand_id = ?");
            $stmt->execute([$data['set_name'], $data['url_download'] ?? null, $data['id'], $data['brand_id']]);
            return (int)$data['id'];
        } else {
            $stmt = $pdo->prepare("INSERT INTO " . DB_PREFIX . "icon_sets (brand_id, set_name, url_download) VALUES (?, ?, ?)");
            $stmt->execute([$data['brand_id'], $data['set_name'], $data['url_download'] ?? null]);
            return (int)$pdo->lastInsertId();
        }
    }

    public static function saveIcon(array $data, int $brandId): int {
        $pdo = DB::getConnection();
        // Verify icon_set belongs to brandId
        $chk = $pdo->prepare("SELECT id FROM " . DB_PREFIX . "icon_sets WHERE id = ? AND brand_id = ?");
        $chk->execute([$data['icon_set_id'], $brandId]);
        if (!$chk->fetch()) {
            return 0;
        }
        if (!empty($data['id'])) {
            $stmt = $pdo->prepare("UPDATE " . DB_PREFIX . "icons SET name = ?, url_embed_svg = ?, semantic_meaning = ? WHERE id = ? AND icon_set_id = ?");
            $stmt->execute([$data['name'], $data['url_embed_svg'] ?? null, $data['semantic_meaning'] ?? null, $data['id'], $data['icon_set_id']]);
            return (int)$data['id'];
        } else {
            $stmt = $pdo->prepare("INSERT INTO " . DB_PREFIX . "icons (icon_set_id, name, url_embed_svg, semantic_meaning) VALUES (?, ?, ?, ?)");
            $stmt->execute([$data['icon_set_id'], $data['name'], $data['url_embed_svg'] ?? null, $data['semantic_meaning'] ?? null]);
            return (int)$pdo->lastInsertId();
        }
    }

    public static function deleteIcon(int $id, int $brandId): bool {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("
            DELETE i FROM " . DB_PREFIX . "icons i
            INNER JOIN " . DB_PREFIX . "icon_sets s ON i.icon_set_id = s.id
            WHERE i.id = ? AND s.brand_id = ?
        ");
        return $stmt->execute([$id, $brandId]);
    }

    public static function getTemplates(int $brandId): array {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "templates WHERE brand_id = ? ORDER BY id ASC");
        $stmt->execute([$brandId]);
        return $stmt->fetchAll();
    }

    public static function saveTemplate(array $data): int {
        $pdo = DB::getConnection();
        if (!empty($data['id'])) {
            $stmt = $pdo->prepare("
                UPDATE " . DB_PREFIX . "templates
                SET name = ?, type = ?, url_download = ?, description = ?
                WHERE id = ? AND brand_id = ?
            ");
            $stmt->execute([
                $data['name'],
                $data['type'] ?? 'figma',
                $data['url_download'],
                $data['description'] ?? null,
                $data['id'],
                $data['brand_id']
            ]);
            return (int)$data['id'];
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO " . DB_PREFIX . "templates (brand_id, name, type, url_download, description)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['brand_id'],
                $data['name'],
                $data['type'] ?? 'figma',
                $data['url_download'],
                $data['description'] ?? null
            ]);
            return (int)$pdo->lastInsertId();
        }
    }

    public static function deleteTemplate(int $id, int $brandId): bool {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("DELETE FROM " . DB_PREFIX . "templates WHERE id = ? AND brand_id = ?");
        return $stmt->execute([$id, $brandId]);
    }

    public static function getExemplars(int $brandId): array {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "best_in_class_exemplars WHERE brand_id = ? ORDER BY id ASC");
        $stmt->execute([$brandId]);
        return $stmt->fetchAll();
    }

    public static function saveExemplar(array $data): int {
        $pdo = DB::getConnection();
        if (!empty($data['id'])) {
            $stmt = $pdo->prepare("
                UPDATE " . DB_PREFIX . "best_in_class_exemplars
                SET campaign_name = ?, format = ?, url = ?, image_preview = ?, why_it_works = ?
                WHERE id = ? AND brand_id = ?
            ");
            $stmt->execute([
                $data['campaign_name'],
                $data['format'] ?? 'web',
                $data['url'] ?? null,
                $data['image_preview'] ?? null,
                $data['why_it_works'] ?? null,
                $data['id'],
                $data['brand_id']
            ]);
            return (int)$data['id'];
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO " . DB_PREFIX . "best_in_class_exemplars (brand_id, campaign_name, format, url, image_preview, why_it_works)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['brand_id'],
                $data['campaign_name'],
                $data['format'] ?? 'web',
                $data['url'] ?? null,
                $data['image_preview'] ?? null,
                $data['why_it_works'] ?? null
            ]);
            return (int)$pdo->lastInsertId();
        }
    }

    public static function deleteExemplar(int $id, int $brandId): bool {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("DELETE FROM " . DB_PREFIX . "best_in_class_exemplars WHERE id = ? AND brand_id = ?");
        return $stmt->execute([$id, $brandId]);
    }

    // ==========================================
    // AGENTIC INGESTION & STAGING
    // ==========================================

    public static function createIngestionJob(int $brandId, string $filename, string $filePath, string $fileType): int {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO " . DB_PREFIX . "ingestion_jobs (brand_id, filename, file_path, file_type, status)
            VALUES (?, ?, ?, ?, 'pending')
        ");
        $stmt->execute([$brandId, $filename, $filePath, $fileType]);
        return (int)$pdo->lastInsertId();
    }

    public static function updateIngestionJob(int $jobId, array $data): bool {
        $allowed = ['status', 'extracted_json', 'error_message'];
        $pdo = DB::getConnection();
        $fields = [];
        $params = [];
        foreach ($data as $k => $v) {
            if (!in_array($k, $allowed, true)) continue;
            $fields[] = "$k = ?";
            $params[] = $v;
        }
        if (empty($fields)) return false;
        $params[] = $jobId;
        $sql = "UPDATE " . DB_PREFIX . "ingestion_jobs SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public static function getIngestionJob(int $jobId, ?int $brandId = null): ?array {
        $pdo = DB::getConnection();
        if ($brandId !== null) {
            $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "ingestion_jobs WHERE id = ? AND brand_id = ?");
            $stmt->execute([$jobId, $brandId]);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "ingestion_jobs WHERE id = ?");
            $stmt->execute([$jobId]);
        }
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function getRecentJobs(int $brandId, int $limit = 10): array {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "ingestion_jobs WHERE brand_id = ? ORDER BY id DESC LIMIT ?");
        $stmt->bindValue(1, $brandId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function addStagingItem(int $jobId, int $brandId, string $category, array $data, int $confidence = 85): int {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO " . DB_PREFIX . "staging_items (job_id, brand_id, category, extracted_data, confidence_score, status)
            VALUES (?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->execute([
            $jobId,
            $brandId,
            $category,
            json_encode($data),
            $confidence
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function getStagingItems(int $brandId, ?string $status = null): array {
        $pdo = DB::getConnection();
        if ($status) {
            $stmt = $pdo->prepare("
                SELECT si.*, j.filename
                FROM " . DB_PREFIX . "staging_items si
                LEFT JOIN " . DB_PREFIX . "ingestion_jobs j ON si.job_id = j.id
                WHERE si.brand_id = ? AND si.status = ?
                ORDER BY si.id DESC
            ");
            $stmt->execute([$brandId, $status]);
        } else {
            $stmt = $pdo->prepare("
                SELECT si.*, j.filename
                FROM " . DB_PREFIX . "staging_items si
                LEFT JOIN " . DB_PREFIX . "ingestion_jobs j ON si.job_id = j.id
                WHERE si.brand_id = ?
                ORDER BY si.id DESC
            ");
            $stmt->execute([$brandId]);
        }
        $items = $stmt->fetchAll();
        foreach ($items as &$item) {
            $item['extracted_data'] = json_decode($item['extracted_data'] ?? '{}', true) ?: [];
        }
        return $items;
    }

    public static function updateStagingItemStatus(int $itemId, string $status, int $brandId): bool {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("UPDATE " . DB_PREFIX . "staging_items SET status = ? WHERE id = ? AND brand_id = ?");
        return $stmt->execute([$status, $itemId, $brandId]);
    }

    public static function commitStagingItem(int $itemId, int $brandId, int $workspaceId): bool {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "staging_items WHERE id = ? AND brand_id = ?");
        $stmt->execute([$itemId, $brandId]);
        $item = $stmt->fetch();
        if (!$item) return false;

        $category = $item['category'];
        $data = json_decode($item['extracted_data'] ?? '{}', true);
        if (!$data) return false;

        switch ($category) {
            case 'color':
                $data['brand_id'] = $brandId;
                self::saveColor($data);
                break;
            case 'typography':
                $data['brand_id'] = $brandId;
                self::saveTypography($data);
                break;
            case 'logo':
                $data['brand_id'] = $brandId;
                self::saveLogo($data);
                break;
            case 'tov':
            case 'copy':
                self::saveCopyGuidelines($brandId, $data);
                break;
            case 'distinctive_asset':
                $data['brand_id'] = $brandId;
                self::saveDistinctiveAsset($data);
                break;
            case 'visual':
                self::saveVisualGuidelines($brandId, $data);
                break;
            case 'brand_primer':
                $brand = self::getById($brandId, $workspaceId);
                if ($brand) {
                    $brand['system_prompt_primer'] = $data['system_prompt_primer'] ?? $brand['system_prompt_primer'];
                    $brand['competitor_watchouts'] = $data['competitor_watchouts'] ?? $brand['competitor_watchouts'];
                    self::updateBrand($brandId, $brand, $workspaceId);
                }
                break;
        }

        self::updateStagingItemStatus($itemId, 'committed', $brandId);
        return true;
    }

    // ==========================================
    // AGGREGATE BRAND DOSSIER (Workspace-Scoped)
    // ==========================================

    public static function getFullBrandDossier(int $brandId, int $workspaceId): ?array {
        $brand = self::getById($brandId, $workspaceId);
        if (!$brand) return null;

        return [
            'brand' => $brand,
            'colors' => self::getColors($brandId),
            'pairings' => self::getColorPairings($brandId),
            'logos' => self::getLogos($brandId),
            'typography' => self::getTypography($brandId),
            'distinctive_assets' => self::getDistinctiveAssets($brandId),
            'copy_guidelines' => self::getCopyGuidelines($brandId),
            'visual_guidelines' => self::getVisualGuidelines($brandId),
            'icon_sets' => self::getIconSets($brandId),
            'templates' => self::getTemplates($brandId),
            'exemplars' => self::getExemplars($brandId),
        ];
    }
}
