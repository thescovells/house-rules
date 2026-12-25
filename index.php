<?php
/**
 * House Rules - AI-First Brand Guidelines System
 * Front Controller & View Router (Multi-Tenant Workspace Edition)
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/BrandModel.php';
require_once __DIR__ . '/includes/AuthModel.php';
require_once __DIR__ . '/includes/WorkspaceModel.php';

// Check if database tables have been installed
if (!DB::isInstalled()) {
    http_response_code(503);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>House Rules &bull; Setup Required</title></head><body style="font-family:sans-serif;background:#0b0f19;color:#e2e8f0;padding:3rem;text-align:center;"><h1>Database Schema Not Initialized</h1><p>Please import <code>schema.sql</code> into your MySQL database before using House Rules.</p></body></html>';
    exit;
}

// Handle Logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    AuthModel::logout();
    setFlash('info', 'You have been logged out.');
    header("Location: " . BASE_PATH . "/?view=login");
    exit;
}

$view = $_GET['view'] ?? 'dashboard';

// Login view does not require authentication
if ($view === 'login') {
    require __DIR__ . '/views/login.php';
    exit;
}

// All other views require authentication
$currentUser = AuthModel::requireLogin();

// Handle Workspace Switch via GET
if (isset($_GET['switch_workspace'])) {
    $reqWsId = (int)$_GET['switch_workspace'];
    if (WorkspaceModel::getUserMembership($reqWsId, (int)$currentUser['id'])) {
        $_SESSION['house_rules_active_workspace'] = $reqWsId;
        unset($_SESSION['house_rules_active_brand']);
    }
    $redirectView = preg_replace('/[^a-z0-9\-]/i', '', $_GET['view'] ?? 'dashboard');
    header("Location: " . BASE_PATH . "/?view=" . ($redirectView ?: 'dashboard'));
    exit;
}

// Handle Workspace Create / Join POST actions globally (accessible from header modal or settings)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['workspace_action'])) {
    if (verifyCsrfToken($_POST['house_rules_csrf_token'] ?? '')) {
        $wsAction = $_POST['workspace_action'];
        if ($wsAction === 'create_workspace') {
            $wsName = trim($_POST['workspace_name'] ?? '');
            if ($wsName === '') {
                setFlash('error', 'Workspace name is required.');
            } else {
                try {
                    $newWs = WorkspaceModel::createWorkspace($wsName, (int)$currentUser['id'], true);
                    $_SESSION['house_rules_active_workspace'] = (int)$newWs['id'];
                    unset($_SESSION['house_rules_active_brand']);
                    setFlash('success', "Workspace '{$newWs['name']}' created! Invite code: {$newWs['invite_code']}");
                } catch (Exception $e) {
                    setFlash('error', $e->getMessage());
                }
            }
            header("Location: " . BASE_PATH . "/?view=" . urlencode($view));
            exit;
        }
        if ($wsAction === 'join_workspace') {
            $code = trim($_POST['invite_code'] ?? '');
            try {
                $joinedWs = WorkspaceModel::joinByInviteCode($code, (int)$currentUser['id']);
                $_SESSION['house_rules_active_workspace'] = (int)$joinedWs['id'];
                unset($_SESSION['house_rules_active_brand']);
                setFlash('success', "Joined workspace '{$joinedWs['name']}'!");
            } catch (Exception $e) {
                setFlash('error', $e->getMessage());
            }
            header("Location: " . BASE_PATH . "/?view=" . urlencode($view));
            exit;
        }
    } else {
        setFlash('error', 'Invalid CSRF token. Please try again.');
        header("Location: " . BASE_PATH . "/?view=" . urlencode($view));
        exit;
    }
}

// Workspace context resolution (auto-creates personal workspace if user has none)
$requestedWsId = isset($_SESSION['house_rules_active_workspace']) ? (int)$_SESSION['house_rules_active_workspace'] : null;
$currentWorkspace = WorkspaceModel::resolveActiveWorkspace($currentUser, $requestedWsId);
$activeWorkspaceId = (int)$currentWorkspace['id'];
$_SESSION['house_rules_active_workspace'] = $activeWorkspaceId;
$userWorkspaces = WorkspaceModel::getUserWorkspaces((int)$currentUser['id']);
$isWorkspaceAdmin = WorkspaceModel::isWorkspaceAdmin($activeWorkspaceId, (int)$currentUser['id']);

// Brand context resolution (strictly scoped to active workspace)
$allBrands = BrandModel::getAll($activeWorkspaceId);
if (isset($_GET['switch_brand'])) {
    $reqBrandId = (int)$_GET['switch_brand'];
    if (BrandModel::getById($reqBrandId, $activeWorkspaceId)) {
        $_SESSION['house_rules_active_brand'] = $reqBrandId;
    }
}

$activeBrandId = (int)($_SESSION['house_rules_active_brand'] ?? ($allBrands[0]['id'] ?? 0));
$currentBrand = $activeBrandId > 0 ? BrandModel::getById($activeBrandId, $activeWorkspaceId) : null;
if (!$currentBrand && !empty($allBrands)) {
    $currentBrand = $allBrands[0];
    $activeBrandId = (int)$currentBrand['id'];
    $_SESSION['house_rules_active_brand'] = $activeBrandId;
}

$allowedViews = [
    'dashboard' => __DIR__ . '/views/dashboard.php',
    'visual-identity' => __DIR__ . '/views/visual-identity.php',
    'distinctive-assets' => __DIR__ . '/views/distinctive-assets.php',
    'tone-of-voice' => __DIR__ . '/views/tone-of-voice.php',
    'visual-guidelines' => __DIR__ . '/views/visual-guidelines.php',
    'resources' => __DIR__ . '/views/resources.php',
    'prompt-builder' => __DIR__ . '/views/prompt-builder.php',
    'ingest' => __DIR__ . '/views/ingest.php',
    'mcp' => __DIR__ . '/views/mcp-docs.php',
    'mcp-docs' => __DIR__ . '/views/mcp-docs.php',
    'settings' => __DIR__ . '/views/settings.php'
];

try {
    if (isset($allowedViews[$view]) && file_exists($allowedViews[$view])) {
        require $allowedViews[$view];
    } else {
        http_response_code(404);
        $pageTitle = '404 Page Not Found';
        include __DIR__ . '/views/header.php';
        ?>
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-12 text-center max-w-lg mx-auto space-y-4 shadow-xl my-12">
            <h2 class="text-3xl font-extrabold text-white">404</h2>
            <p class="text-slate-400 text-sm">The requested brand view could not be found.</p>
            <a href="<?php echo BASE_PATH; ?>/" class="inline-block px-5 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-bold transition">
                Return to Dashboard
            </a>
        </div>
        <?php
        include __DIR__ . '/views/footer.php';
    }
} catch (Throwable $e) {
    http_response_code(500);
    $pageTitle = 'System Error';
    ?>
    <!DOCTYPE html>
    <html lang="en" class="h-full bg-slate-950 text-slate-100">
    <head>
        <meta charset="UTF-8">
        <title>House Rules &bull; Application Error</title>
        <script src="https://cdn.tailwindcss.com"></script>
    </head>
    <body class="h-full flex items-center justify-center p-6 bg-[#0b0f19]">
        <div class="bg-slate-900 border border-rose-900/60 rounded-3xl p-8 max-w-xl w-full shadow-2xl space-y-4">
            <div class="flex items-center space-x-3 text-rose-400">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                <h2 class="text-lg font-bold text-white">Application Exception</h2>
            </div>
            <div class="p-4 rounded-xl bg-slate-950 text-xs font-mono text-rose-300 border border-slate-800 leading-relaxed overflow-x-auto">
                <?php echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <div class="pt-3 flex gap-3">
                <a href="<?php echo BASE_PATH; ?>/" class="px-4 py-2 rounded-xl bg-cyan-500 text-xs text-slate-950 font-bold">Reload App</a>
            </div>
        </div>
    </body>
    </html>
    <?php
}
