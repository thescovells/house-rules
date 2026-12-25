<?php
/**
 * Brandy - Header Template
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/BrandModel.php';
require_once __DIR__ . '/../includes/AuthModel.php';

// Safe resolution of brands and active brand if not already set
if (!isset($allBrands)) {
    $allBrands = DB::isInstalled() ? BrandModel::getAll() : [];
}
if (!isset($activeBrandId)) {
    $activeBrandId = (int)($_SESSION['brandy_active_brand'] ?? ($allBrands[0]['id'] ?? 1));
}
if (!isset($currentBrand)) {
    $currentBrand = BrandModel::getById($activeBrandId) ?: ($allBrands[0] ?? null);
}
if (!isset($currentUser)) {
    $currentUser = AuthModel::getCurrentUser();
}

$flash = getFlash();
$currentRoute = $_GET['view'] ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-950 text-slate-100 antialiased">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? e($pageTitle) . ' &bull; ' : ''; ?>Brandy Brand Guidelines</title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#ecfeff',
                            100: '#cffafe',
                            400: '#22d3ee',
                            500: '#06b6d4',
                            600: '#0891b2',
                            900: '#164e63',
                            950: '#083344',
                        }
                    }
                }
            }
        }
    </script>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    
    <!-- App CSS -->
    <link rel="stylesheet" href="<?php echo BASE_PATH; ?>/assets/css/app.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🍸</text></svg>">
</head>
<body class="h-full flex overflow-hidden">

    <!-- Flash Alert -->
    <?php if ($flash): ?>
        <div id="brandy-flash-alert" class="fixed top-5 right-5 z-50 p-4 rounded-xl shadow-2xl flex items-center gap-3 transition duration-300 <?php echo $flash['type'] === 'success' ? 'bg-emerald-950 border border-emerald-700 text-emerald-200' : 'bg-rose-950 border border-rose-700 text-rose-200'; ?>">
            <span class="text-lg"><?php echo $flash['type'] === 'success' ? '✓' : '⚠'; ?></span>
            <div class="text-xs font-semibold"><?php echo e($flash['message']); ?></div>
        </div>
    <?php endif; ?>

    <!-- Application Shell -->
    <div class="flex-1 flex overflow-hidden">
        <?php include __DIR__ . '/sidebar.php'; ?>
        
        <!-- Main Content Area -->
        <main class="flex-1 overflow-y-auto bg-[#0b0f19] flex flex-col">
            <!-- Top Bar -->
            <header class="h-16 border-b border-slate-800/80 bg-slate-950/80 backdrop-blur-md px-6 flex items-center justify-between sticky top-0 z-20">
                <div class="flex items-center space-x-4">
                    <h1 class="text-lg font-bold text-white tracking-tight flex items-center gap-2">
                        <?php echo e($pageTitle ?? 'Brand Guidelines'); ?>
                    </h1>
                    <?php if ($currentBrand): ?>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-cyan-950/80 text-cyan-400 border border-cyan-800/60">
                            UUID: <?php echo substr($currentBrand['uuid'], 0, 8); ?>...
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Right Action Bar: Brand Switcher, Prompt Builder & User Profile -->
                <div class="flex items-center space-x-3">
                    <?php if (!empty($allBrands)): ?>
                        <div class="relative">
                            <form method="GET" action="<?php echo BASE_PATH; ?>/">
                                <input type="hidden" name="view" value="<?php echo e($currentRoute); ?>">
                                <select name="switch_brand" onchange="this.form.submit()" class="bg-slate-900 border border-slate-700 text-xs text-slate-200 rounded-xl px-3 py-2 font-medium focus:ring-2 focus:ring-cyan-500 focus:outline-none pr-8 cursor-pointer">
                                    <?php foreach ($allBrands as $b): ?>
                                        <option value="<?php echo $b['id']; ?>" <?php echo $b['id'] == $activeBrandId ? 'selected' : ''; ?>>
                                            <?php echo e($b['name']); ?> (<?php echo ucfirst($b['type']); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </div>
                    <?php endif; ?>

                    <a href="<?php echo BASE_PATH; ?>/?view=prompt-builder" class="px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white text-xs font-bold shadow-md shadow-cyan-500/20 transition flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                        <span class="hidden sm:inline">Prompt Builder</span>
                    </a>

                    <!-- User Account / API Key Badge -->
                    <?php if ($currentUser): ?>
                        <div class="flex items-center space-x-2 pl-2 border-l border-slate-800">
                            <button onclick="document.getElementById('user-apikey-modal').classList.remove('hidden')" class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 border border-slate-700/80 text-xs text-slate-300 font-medium transition flex items-center gap-1.5 shadow-sm">
                                <span class="w-2 h-2 rounded-full bg-emerald-400 shadow-sm shadow-emerald-400"></span>
                                <span class="font-mono text-[11px] truncate max-w-[120px]"><?php echo e($currentUser['email']); ?></span>
                                <span class="text-[10px] px-1.5 py-0.2 rounded bg-slate-800 text-cyan-400 font-mono">API Key</span>
                            </button>
                            <a href="<?php echo BASE_PATH; ?>/?action=logout" title="Sign Out" class="p-1.5 rounded-lg text-slate-500 hover:text-rose-400 hover:bg-slate-900 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </header>

            <!-- User API Key Modal -->
            <?php if ($currentUser): ?>
                <div id="user-apikey-modal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
                    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 max-w-lg w-full shadow-2xl space-y-6">
                        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                            <div class="flex items-center space-x-2">
                                <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-cyan-500 to-indigo-600 flex items-center justify-center font-bold text-white shadow-sm">
                                    🔑
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-white">Your Personal Agent API Key</h3>
                                    <p class="text-xs text-slate-400"><?php echo e($currentUser['email']); ?></p>
                                </div>
                            </div>
                            <button onclick="document.getElementById('user-apikey-modal').classList.add('hidden')" class="text-slate-400 hover:text-white text-lg">&times;</button>
                        </div>

                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider">Bearer API Key</label>
                            <div class="flex items-center gap-2">
                                <input type="text" readonly id="user-apikey-input" value="<?php echo e($currentUser['api_key']); ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-cyan-400 text-xs font-mono select-all">
                                <button onclick="BrandyApp.copyToClipboard(document.getElementById('user-apikey-input').value, this)" class="px-4 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-bold transition flex-shrink-0">
                                    Copy Key
                                </button>
                            </div>
                        </div>

                        <div class="p-4 rounded-2xl bg-slate-950/80 border border-slate-800 text-xs space-y-2 text-slate-300 font-sans leading-relaxed">
                            <strong class="text-white block font-mono text-[11px] uppercase">Using with Cursor, Claude, or MCP:</strong>
                            <p class="text-[11px] text-slate-400">Pass this key in your HTTP request headers:</p>
                            <code class="block p-2 rounded-lg bg-slate-900 border border-slate-800 font-mono text-[11px] text-cyan-300">
                                Authorization: Bearer <?php echo e($currentUser['api_key']); ?>
                            </code>
                        </div>

                        <div class="flex justify-end gap-3 pt-3 border-t border-slate-800">
                            <button type="button" onclick="document.getElementById('user-apikey-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">Done</button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="p-6 md:p-8 max-w-7xl w-full mx-auto space-y-8 flex-1">
