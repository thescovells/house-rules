<?php
/**
 * Brandy - AI-First Brand Guidelines System
 * Front Controller & View Router
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/BrandModel.php';
require_once __DIR__ . '/includes/AuthModel.php';

// Check if database tables have been installed
if (!DB::isInstalled()) {
    header("Location: " . BASE_PATH . "/install.php");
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

// Brand context resolution
$allBrands = BrandModel::getAll();
if (isset($_GET['switch_brand'])) {
    $activeBrandId = (int)$_GET['switch_brand'];
    $_SESSION['brandy_active_brand'] = $activeBrandId;
} else {
    $activeBrandId = (int)($_SESSION['brandy_active_brand'] ?? ($allBrands[0]['id'] ?? 1));
}

$currentBrand = BrandModel::getById($activeBrandId) ?: ($allBrands[0] ?? null);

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
        <title>Brandy &bull; Application Error</title>
        <script src="https://cdn.tailwindcss.com"></script>
    </head>
    <body class="h-full flex items-center justify-center p-6 bg-[#0b0f19]">
        <div class="bg-slate-900 border border-rose-900/60 rounded-3xl p-8 max-w-xl w-full shadow-2xl space-y-4">
            <div class="flex items-center space-x-3 text-rose-400">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                <h2 class="text-lg font-bold text-white">Application Exception</h2>
            </div>
            <div class="p-4 rounded-xl bg-slate-950 text-xs font-mono text-rose-300 border border-slate-800 leading-relaxed overflow-x-auto">
                <?php echo htmlspecialchars($e->getMessage()); ?>
            </div>
            <div class="text-xs text-slate-400">
                File: <code class="text-slate-300"><?php echo htmlspecialchars(basename($e->getFile()) . ':' . $e->getLine()); ?></code>
            </div>
            <div class="pt-3 flex gap-3">
                <a href="<?php echo BASE_PATH; ?>/install.php" class="px-4 py-2 rounded-xl bg-slate-800 text-xs text-cyan-400 font-bold border border-slate-700">Check Database Installer &rarr;</a>
                <a href="<?php echo BASE_PATH; ?>/" class="px-4 py-2 rounded-xl bg-cyan-500 text-xs text-slate-950 font-bold">Reload App</a>
            </div>
        </div>
    </body>
    </html>
    <?php
}
