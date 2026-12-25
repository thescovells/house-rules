<?php
/**
 * House Rules - Authentication & User API Key Model
 * Multi-tenant passwordless email authentication.
 * Each new user automatically gets a personal workspace (role='owner') via WorkspaceModel.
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
        return 'hr_sk_' . bin2hex(random_bytes(20));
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
     * Get or create a user.
     * Multi-tenant: new users start with global role='member' and receive a personal workspace (role='owner').
     */
    public static function createOrGetUser(string $email, ?string $name = null): array {
        $email = trim(strtolower($email));
        if (!self::isEmailAllowed($email)) {
            throw new Exception("Please provide a valid email address.");
        }

        $existing = self::getUserByEmail($email);
        if ($existing) {
            return $existing;
        }

        $pdo = DB::getConnection();
        $apiKey = self::generateApiKey();
        $userName = $name ?: ucfirst(explode('@', $email)[0]);

        $stmt = $pdo->prepare("
            INSERT INTO " . DB_PREFIX . "users (email, name, role, api_key, created_at, last_login_at)
            VALUES (?, ?, 'member', ?, NOW(), NOW())
        ");
        $stmt->execute([$email, $userName, $apiKey]);
        $newId = (int)$pdo->lastInsertId();

        return self::getUserById($newId);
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
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['house_rules_user_id'] = (int)$user['id'];
        $_SESSION['house_rules_user_email'] = $user['email'];
        $_SESSION['house_rules_user_name'] = $user['name'];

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
        if (empty($_SESSION['house_rules_user_id'])) {
            return null;
        }
        return self::getUserById((int)$_SESSION['house_rules_user_id']);
    }

    /**
     * Logout
     */
    public static function logout(): void {
        unset(
            $_SESSION['house_rules_user_id'],
            $_SESSION['house_rules_user_email'],
            $_SESSION['house_rules_user_name'],
            $_SESSION['house_rules_active_workspace'],
            $_SESSION['house_rules_active_brand']
        );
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
     * Extract API key from Authorization Bearer, X-API-Key, or query param
     * Supports both hr_sk_* and legacy brandy_sk_* keys
     */
    public static function extractApiKey(?array $params = null): ?string {
        $apiKey = null;

        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/Bearer\s+((?:hr_sk_|brandy_sk_)[a-zA-Z0-9_]+)/i', $authHeader, $matches)) {
            $apiKey = $matches[1];
        }

        if (!$apiKey && !empty($_SERVER['HTTP_X_API_KEY'])) {
            $apiKey = trim($_SERVER['HTTP_X_API_KEY']);
        }

        if (!$apiKey && !empty($_GET['api_key'])) {
            $apiKey = trim($_GET['api_key']);
        }

        if (!$apiKey && $params && !empty($params['api_key'])) {
            $apiKey = trim($params['api_key']);
        }

        return $apiKey;
    }

    /**
     * Authenticate REST API request via Bearer token, X-API-Key, or query param
     */
    public static function authenticateApi(): array {
        $apiKey = self::extractApiKey();

        if (!$apiKey) {
            jsonResponse([
                'status' => 'error',
                'error' => 'Unauthorized: Missing API key.',
                'message' => 'Please provide a valid House Rules API key via Authorization: Bearer <key> header or X-API-Key header.'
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
