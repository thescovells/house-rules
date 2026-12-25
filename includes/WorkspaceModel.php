<?php
/**
 * House Rules - Workspace Multi-Tenancy Model
 * Manages workspaces, memberships, invite codes, and strict tenant resolution.
 */

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/BrandModel.php';

class WorkspaceModel {

    public static function generateInviteCode(): string {
        return 'HR-' . strtoupper(bin2hex(random_bytes(4)));
    }

    public static function generateUniqueSlug(string $name): string {
        $base = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        if ($base === '') {
            $base = 'workspace';
        }
        $pdo = DB::getConnection();
        $slug = $base;
        $i = 1;
        while (true) {
            $stmt = $pdo->prepare("SELECT id FROM " . DB_PREFIX . "workspaces WHERE slug = ? LIMIT 1");
            $stmt->execute([$slug]);
            if (!$stmt->fetch()) {
                return $slug;
            }
            $slug = $base . '-' . (++$i);
        }
    }

    /**
     * Create a new workspace, assign owner, and optionally seed a starter brand.
     */
    public static function createWorkspace(string $name, int $ownerUserId, bool $seedStarterBrand = true): array {
        $name = trim($name) ?: 'My Workspace';
        $slug = self::generateUniqueSlug($name);
        $inviteCode = self::generateInviteCode();

        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO " . DB_PREFIX . "workspaces (name, slug, invite_code, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$name, $slug, $inviteCode]);
        $workspaceId = (int)$pdo->lastInsertId();

        $memStmt = $pdo->prepare("
            INSERT INTO " . DB_PREFIX . "workspace_members (workspace_id, user_id, role, joined_at)
            VALUES (?, ?, 'owner', NOW())
        ");
        $memStmt->execute([$workspaceId, $ownerUserId]);

        if ($seedStarterBrand) {
            BrandModel::createBrand([
                'name' => $name . ' Brand',
                'type' => 'client',
                'tagline' => 'Structured guidelines for humans & AI agents',
                'system_prompt_primer' => "You are generating copy and visual assets for {$name}. Keep outputs crisp, specific, and aligned with the workspace guidelines.",
                'competitor_watchouts' => "### Competitor Red Lines\n- Avoid generic buzzwords and competitor-owned visual tropes."
            ], $workspaceId);
        }

        return self::getWorkspaceById($workspaceId);
    }

    public static function getWorkspaceById(int $workspaceId): ?array {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "workspaces WHERE id = ? LIMIT 1");
        $stmt->execute([$workspaceId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function getWorkspaceByInviteCode(string $inviteCode): ?array {
        $code = strtoupper(trim($inviteCode));
        if ($code === '') return null;
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "workspaces WHERE UPPER(invite_code) = ? LIMIT 1");
        $stmt->execute([$code]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function getUserWorkspaces(int $userId): array {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("
            SELECT w.*, wm.role AS member_role, wm.joined_at
            FROM " . DB_PREFIX . "workspaces w
            INNER JOIN " . DB_PREFIX . "workspace_members wm ON wm.workspace_id = w.id
            WHERE wm.user_id = ?
            ORDER BY FIELD(wm.role, 'owner', 'admin', 'member'), w.name ASC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public static function getUserMembership(int $workspaceId, int $userId): ?array {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("
            SELECT wm.*, w.name AS workspace_name, w.slug AS workspace_slug, w.invite_code
            FROM " . DB_PREFIX . "workspace_members wm
            INNER JOIN " . DB_PREFIX . "workspaces w ON w.id = wm.workspace_id
            WHERE wm.workspace_id = ? AND wm.user_id = ?
            LIMIT 1
        ");
        $stmt->execute([$workspaceId, $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function isWorkspaceAdmin(int $workspaceId, int $userId): bool {
        $m = self::getUserMembership($workspaceId, $userId);
        return $m !== null && in_array($m['role'], ['owner', 'admin'], true);
    }

    /**
     * Resolve the active workspace for a user.
     * Auto-creates a personal workspace (role='owner') if the user has none.
     */
    public static function resolveActiveWorkspace(array $user, ?int $requestedWorkspaceId = null): array {
        $userId = (int)$user['id'];
        $workspaces = self::getUserWorkspaces($userId);

        if (empty($workspaces)) {
            $label = trim($user['name'] ?? '') ?: explode('@', $user['email'])[0];
            $ws = self::createWorkspace($label . "'s Workspace", $userId, true);
            $ws['member_role'] = 'owner';
            return $ws;
        }

        if ($requestedWorkspaceId !== null && $requestedWorkspaceId > 0) {
            foreach ($workspaces as $ws) {
                if ((int)$ws['id'] === $requestedWorkspaceId) {
                    return $ws;
                }
            }
        }

        return $workspaces[0];
    }

    /**
     * Join an existing workspace via invite code.
     */
    public static function joinByInviteCode(string $inviteCode, int $userId): array {
        $workspace = self::getWorkspaceByInviteCode($inviteCode);
        if (!$workspace) {
            throw new Exception("Invalid workspace invite code.");
        }

        $existing = self::getUserMembership((int)$workspace['id'], $userId);
        if (!$existing) {
            $pdo = DB::getConnection();
            $stmt = $pdo->prepare("
                INSERT INTO " . DB_PREFIX . "workspace_members (workspace_id, user_id, role, joined_at)
                VALUES (?, ?, 'member', NOW())
            ");
            $stmt->execute([(int)$workspace['id'], $userId]);
        }

        return $workspace;
    }

    public static function regenerateInviteCode(int $workspaceId): string {
        $newCode = self::generateInviteCode();
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("UPDATE " . DB_PREFIX . "workspaces SET invite_code = ? WHERE id = ?");
        $stmt->execute([$newCode, $workspaceId]);
        return $newCode;
    }

    public static function getWorkspaceMembers(int $workspaceId): array {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("
            SELECT u.id, u.email, u.name, u.last_login_at, wm.role, wm.joined_at
            FROM " . DB_PREFIX . "workspace_members wm
            INNER JOIN " . DB_PREFIX . "users u ON u.id = wm.user_id
            WHERE wm.workspace_id = ?
            ORDER BY FIELD(wm.role, 'owner', 'admin', 'member'), u.email ASC
        ");
        $stmt->execute([$workspaceId]);
        return $stmt->fetchAll();
    }

    public static function updateMemberRole(int $workspaceId, int $userId, string $role): bool {
        if (!in_array($role, ['owner', 'admin', 'member'], true)) {
            throw new Exception("Invalid workspace role.");
        }

        $pdo = DB::getConnection();
        if ($role === 'member') {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) AS c FROM " . DB_PREFIX . "workspace_members
                WHERE workspace_id = ? AND role IN ('owner', 'admin') AND user_id != ?
            ");
            $stmt->execute([$workspaceId, $userId]);
            if ((int)$stmt->fetch()['c'] < 1) {
                throw new Exception("Cannot demote the last remaining workspace admin/owner.");
            }
        }

        $upd = $pdo->prepare("
            UPDATE " . DB_PREFIX . "workspace_members
            SET role = ?
            WHERE workspace_id = ? AND user_id = ?
        ");
        return $upd->execute([$role, $workspaceId, $userId]);
    }

    public static function removeMember(int $workspaceId, int $userId): bool {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("
            SELECT COUNT(*) AS c FROM " . DB_PREFIX . "workspace_members
            WHERE workspace_id = ? AND role IN ('owner', 'admin') AND user_id != ?
        ");
        $stmt->execute([$workspaceId, $userId]);
        $target = self::getUserMembership($workspaceId, $userId);
        if ($target && in_array($target['role'], ['owner', 'admin'], true) && (int)$stmt->fetch()['c'] < 1) {
            throw new Exception("Cannot remove the last remaining workspace admin/owner.");
        }

        $del = $pdo->prepare("DELETE FROM " . DB_PREFIX . "workspace_members WHERE workspace_id = ? AND user_id = ?");
        return $del->execute([$workspaceId, $userId]);
    }
}
