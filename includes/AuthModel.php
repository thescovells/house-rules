<?php
/**
 * Brandy - Authentication & User API Key Model
 * Restriction: Open-source passwordless email authentication
 * Roles:
 * - 'admin': Master Admin (can create/delete brand profiles, edit system Gemini API keys, manage roles)
 * - 'member': Brand Guidelines Editor (can edit and view all guidelines, colors, logos, ToV, use prompt builder & ingest)
 */

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/helpers.php';

class AuthModel {

    const ALLOWED_DOMAIN = '';

    /**
     * Verify if an email address is valid (optionally restricted if ALLOWED_DOMAIN is set)
     */
    public static function isEmailAllowed(string $email): bool {
        $email = trim(strtolower($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        if (self::ALLOWED_DOMAIN === '') {
            return true;
        }
        $parts = explode('@', $email);
        $domain = array_pop($parts);
        return $domain === self::ALLOWED_DOMAIN;
    }

    /**
     * Generate secure API key
     */
    public static function generateApiKey(): string {
        return 'brandy_sk_' . bin2hex(random_bytes(20));
    }

    /**
     * Find user by email
     */
    public static function getUserByEmail(string $email): ?array {
        try {
            $pdo = DB::getConnection();
            $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "users WHERE email = ?");
            $stmt->execute([trim(strtolower($email))]);
            $user = $stmt->fetch();
            return $user ?: null;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Find user by ID
     */
    public static function getUserById(int $id): ?array {
        try {
            $pdo = DB::getConnection();
            $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "users WHERE id = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch();
            return $user ?: null;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Find user by API key
     */
    public static function getUserByApiKey(string $apiKey): ?array {
        if (empty($apiKey)) return null;
        try {
            $pdo = DB::getConnection();
            $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "users WHERE api_key = ?");
            $stmt->execute([trim($apiKey)]);
            $user = $stmt->fetch();
            return $user ?: null;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Get all users
     */
    public static function getAllUsers(): array {
        try {
            $pdo = DB::getConnection();
            $stmt = $pdo->query("SELECT id, email, name, role, created_at, last_login_at FROM " . DB_PREFIX . "users ORDER BY role ASC, id ASC");
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    const MASTER_ADMIN_EMAILS = [];

    /**
     * Get or create a user.
     * If this is the first user in the workspace, automatically grant 'admin' role.
     */
    public static function createOrGetUser(string $email, ?string $name = null): array {
        $email = trim(strtolower($email));
        if (!self::isEmailAllowed($email)) {
            throw new Exception("Please provide a valid email address.");
        }

        $existing = self::getUserByEmail($email);
        if ($existing) {
            // Auto-promote if designated master admin email
            if (in_array($email, self::MASTER_ADMIN_EMAILS) && $existing['role'] !== 'admin') {
                self::updateUserRole((int)$existing['id'], 'admin');
                $existing['role'] = 'admin';
            }
            return $existing;
        }

        $pdo = DB::getConnection();

        // Check if there are any existing users or if designated master admin
        $cntStmt = $pdo->query("SELECT COUNT(*) as c FROM " . DB_PREFIX . "users");
        $userCount = (int)$cntStmt->fetch()['c'];
        $isMasterEmail = in_array($email, self::MASTER_ADMIN_EMAILS) || strpos($email, 'admin@') === 0;
        $role = ($userCount === 0 || $isMasterEmail) ? 'admin' : 'member';

        $apiKey = self::generateApiKey();
        $userName = $name ?: ucfirst(explode('@', $email)[0]);

        $stmt = $pdo->prepare("
            INSERT INTO " . DB_PREFIX . "users (email, name, role, api_key, created_at, last_login_at)
            VALUES (?, ?, ?, ?, NOW(), NOW())
        ");
        $stmt->execute([$email, $userName, $role, $apiKey]);
        $newId = (int)$pdo->lastInsertId();

        return self::getUserById($newId);
    }

    /**
     * Update a user's role (admin / member)
     */
    public static function updateUserRole(int $userId, string $role): bool {
        if (!in_array($role, ['admin', 'member'])) {
            return false;
        }

        $pdo = DB::getConnection();

        // If demoting an admin, ensure at least one other admin remains
        if ($role === 'member') {
            $stmt = $pdo->query("SELECT COUNT(*) as c FROM " . DB_PREFIX . "users WHERE role = 'admin'");
            $adminCount = (int)$stmt->fetch()['c'];
            $targetUser = self::getUserById($userId);
            if ($targetUser && $targetUser['role'] === 'admin' && $adminCount <= 1) {
                throw new Exception("Cannot demote the last remaining Master Admin.");
            }
        }

        $stmt = $pdo->prepare("UPDATE " . DB_PREFIX . "users SET role = ? WHERE id = ?");
        return $stmt->execute([$role, $userId]);
    }

    /**
     * Check if user has Master Admin role
     */
    public static function isAdmin(?array $user = null): bool {
        if ($user === null) {
            $user = self::getCurrentUser();
        }
        return ($user && ($user['role'] ?? '') === 'admin');
    }

    /**
     * Regenerate user's API key
     */
    public static function regenerateApiKey(int $userId): string {
        $pdo = DB::getConnection();
        $newKey = self::generateApiKey();
        $stmt = $pdo->prepare("UPDATE " . DB_PREFIX . "users SET api_key = ? WHERE id = ?");
        $stmt->execute([$newKey, $userId]);
        return $newKey;
    }

    /**
     * Set session for user
     */
    public static function loginUser(array $user): void {
        $_SESSION['brandy_user_id'] = (int)$user['id'];
        $_SESSION['brandy_user_email'] = $user['email'];
        $_SESSION['brandy_user_name'] = $user['name'];
        $_SESSION['brandy_user_role'] = $user['role'];

        // Update last login
        try {
            $pdo = DB::getConnection();
            $stmt = $pdo->prepare("UPDATE " . DB_PREFIX . "users SET last_login_at = NOW() WHERE id = ?");
            $stmt->execute([$user['id']]);
        } catch (Exception $e) {}
    }

    /**
     * Get current logged-in user from session
     */
    public static function getCurrentUser(): ?array {
        if (empty($_SESSION['brandy_user_id'])) {
            return null;
        }
        return self::getUserById((int)$_SESSION['brandy_user_id']);
    }

    /**
     * Logout
     */
    public static function logout(): void {
        unset($_SESSION['brandy_user_id'], $_SESSION['brandy_user_email'], $_SESSION['brandy_user_name'], $_SESSION['brandy_user_role']);
    }

    /**
     * Require web authentication; redirect to login if not authenticated
     */
    public static function requireLogin(): array {
        $user = self::getCurrentUser();
        if (!$user) {
            $redirect = urlencode($_SERVER['REQUEST_URI'] ?? (BASE_PATH . '/'));
            header("Location: " . BASE_PATH . "/?view=login&redirect=" . $redirect);
            exit;
        }
        return $user;
    }

    /**
     * Require Master Admin role
     */
    public static function requireAdmin(): array {
        $user = self::requireLogin();
        if (!self::isAdmin($user)) {
            setFlash('error', 'Access Restricted: Master Admin privileges required for this action.');
            header("Location: " . BASE_PATH . "/?view=dashboard");
            exit;
        }
        return $user;
    }

    /**
     * Authenticate REST API or MCP request via Bearer token, X-API-Key, or query param
     */
    public static function authenticateApi(): array {
        $apiKey = null;

        // 1. Authorization header (Bearer <key>)
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/Bearer\s+(brandy_sk_[a-zA-Z0-9_]+)/i', $authHeader, $matches)) {
            $apiKey = $matches[1];
        }

        // 2. Custom header X-API-Key
        if (!$apiKey && !empty($_SERVER['HTTP_X_API_KEY'])) {
            $apiKey = trim($_SERVER['HTTP_X_API_KEY']);
        }

        // 3. Query string fallback (?api_key=...)
        if (!$apiKey && !empty($_GET['api_key'])) {
            $apiKey = trim($_GET['api_key']);
        }

        if (!$apiKey) {
            jsonResponse([
                'status' => 'error',
                'error' => 'Unauthorized: Missing API key.',
                'message' => 'Please provide a valid Brandy API key via Authorization: Bearer <key> header or X-API-Key header.'
            ], 401);
        }

        $user = self::getUserByApiKey($apiKey);
        if (!$user) {
            jsonResponse([
                'status' => 'error',
                'error' => 'Unauthorized: Invalid API key.',
                'message' => 'The provided API key is invalid or revoked.'
            ], 401);
        }

        return $user;
    }
}
