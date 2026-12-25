<?php
/**
 * House Rules - Core Utility Functions
 */

require_once __DIR__ . '/../config.php';

/**
 * Sanitize output string for HTML
 */
function e(?string $string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Return JSON response and exit
 */
function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * CSRF Token Management (Isolated to House Rules session)
 */
function getCsrfToken(): string {
    if (empty($_SESSION['house_rules_csrf_token'])) {
        $_SESSION['house_rules_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['house_rules_csrf_token'];
}

function verifyCsrfToken(?string $token): bool {
    if (!$token || empty($_SESSION['house_rules_csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['house_rules_csrf_token'], $token);
}

function csrfInput(): string {
    return '<input type="hidden" name="house_rules_csrf_token" value="' . e(getCsrfToken()) . '">';
}

/**
 * Flash messages
 */
function setFlash(string $type, string $message): void {
    $_SESSION['house_rules_flash'] = [
        'type' => $type, // success, error, warning, info
        'message' => $message
    ];
}

function getFlash(): ?array {
    if (isset($_SESSION['house_rules_flash'])) {
        $flash = $_SESSION['house_rules_flash'];
        unset($_SESSION['house_rules_flash']);
        return $flash;
    }
    return null;
}

/**
 * Render basic Markdown to HTML safely
 */
function renderMarkdown(?string $text): string {
    if (empty($text)) {
        return '';
    }

    $safe = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

    // Convert headers
    $html = preg_replace('/^### (.*$)/m', '<h4 class="text-sm font-semibold text-slate-200 mt-3 mb-1">$1</h4>', $safe);
    $html = preg_replace('/^## (.*$)/m', '<h3 class="text-base font-semibold text-slate-100 mt-4 mb-2">$1</h3>', $html);
    $html = preg_replace('/^# (.*$)/m', '<h2 class="text-lg font-bold text-white mt-4 mb-2">$1</h2>', $html);

    // Bold & italic
    $html = preg_replace('/\*\*(.*?)\*\*/s', '<strong class="font-semibold text-white">$1</strong>', $html);
    $html = preg_replace('/\*([^\*]+)\*/s', '<em class="italic">$1</em>', $html);

    // Unordered lists
    $html = preg_replace('/^\- (.*$)/m', '<li class="ml-4 list-disc text-slate-300">$1</li>', $html);

    // Code blocks & inline code
    $html = preg_replace('/`([^`]+)`/', '<code class="px-1.5 py-0.5 rounded bg-slate-800 text-cyan-400 text-xs font-mono">$1</code>', $html);

    // Line breaks to paragraphs
    $paragraphs = explode("\n\n", $html);
    $formatted = [];
    foreach ($paragraphs as $para) {
        $trimmed = trim($para);
        if ($trimmed !== '') {
            if (strpos($trimmed, '<h') === 0 || strpos($trimmed, '<li') === 0) {
                $formatted[] = $trimmed;
            } else {
                $formatted[] = '<p class="text-slate-300 leading-relaxed mb-3">' . nl2br($trimmed) . '</p>';
            }
        }
    }
    return implode("\n", $formatted);
}

/**
 * Handle secure file upload within /house-rules/uploads/
 */
function handleFileUpload(array $file, array $allowedExtensions = ['svg', 'png', 'jpg', 'jpeg', 'webp', 'pdf', 'json']): array {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'error' => 'Invalid file parameters'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE directive',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        ];
        return ['success' => false, 'error' => $errors[$file['error']] ?? 'Unknown upload error'];
    }

    $filename = basename($file['name']);
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    if (!in_array($extension, $allowedExtensions)) {
        return ['success' => false, 'error' => 'Extension not allowed: .' . $extension];
    }

    // Generate unique safe filename
    $safeName = 'hr_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
    $destination = UPLOAD_DIR . '/' . $safeName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'error' => 'Failed to save uploaded file'];
    }

    return [
        'success' => true,
        'filename' => $filename,
        'stored_name' => $safeName,
        'path' => $destination,
        'url' => BASE_PATH . '/uploads/' . $safeName,
        'extension' => $extension,
        'size' => $file['size']
    ];
}

/**
 * Calculate simple WCAG color contrast ratio between two hex colors
 */
function calculateContrastRatio(string $hex1, string $hex2): float {
    $lum1 = calculateLuminance($hex1);
    $lum2 = calculateLuminance($hex2);
    $lighter = max($lum1, $lum2);
    $darker = min($lum1, $lum2);
    return round(($lighter + 0.05) / ($darker + 0.05), 2);
}

function calculateLuminance(string $hex): float {
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    $r = hexdec(substr($hex, 0, 2)) / 255;
    $g = hexdec(substr($hex, 2, 2)) / 255;
    $b = hexdec(substr($hex, 4, 2)) / 255;

    $r = ($r <= 0.03928) ? $r / 12.92 : pow(($r + 0.055) / 1.055, 2.4);
    $g = ($g <= 0.03928) ? $g / 12.92 : pow(($g + 0.055) / 1.055, 2.4);
    $b = ($b <= 0.03928) ? $b / 12.92 : pow(($b + 0.055) / 1.055, 2.4);

    return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
}

/**
 * Generate UUID v4
 */
function generateUuid(): string {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}
