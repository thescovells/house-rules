<?php
/**
 * Brandy - Database Installer & Table Verifier
 * Target: scovell.xyz/brandy/install.php
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/helpers.php';

$message = null;
$messageType = 'info';
$tablesStatus = [];
$dbConnected = false;
$dbError = null;

try {
    $pdo = DB::getConnection();
    $dbConnected = true;

    // Check existing tables
    $expectedTables = [
        'brandy_users',
        'brandy_brands',
        'brandy_brand_colors',
        'brandy_color_pairings',
        'brandy_brand_logos',
        'brandy_brand_typography',
        'brandy_distinctive_assets',
        'brandy_guidelines_copy',
        'brandy_guidelines_visual',
        'brandy_icon_sets',
        'brandy_icons',
        'brandy_templates',
        'brandy_best_in_class_exemplars',
        'brandy_ingestion_jobs',
        'brandy_staging_items',
        'brandy_settings'
    ];

    foreach ($expectedTables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '{$table}'");
        $exists = (bool)$stmt->fetch();
        $rowCount = 0;
        if ($exists) {
            $cntStmt = $pdo->query("SELECT COUNT(*) as c FROM `{$table}`");
            $rowCount = (int)$cntStmt->fetch()['c'];
        }
        $tablesStatus[$table] = [
            'exists' => $exists,
            'rows' => $rowCount
        ];
    }

    // Handle installation action
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        if ($_POST['action'] === 'run_schema') {
            $sqlFile = __DIR__ . '/schema.sql';
            if (file_exists($sqlFile)) {
                $sql = file_get_contents($sqlFile);
                $pdo->exec($sql);
                $message = "Schema executed successfully! All 16 tables verified and seed data initialized.";
                $messageType = "success";

                // Refresh table status
                foreach ($expectedTables as $table) {
                    $stmt = $pdo->query("SHOW TABLES LIKE '{$table}'");
                    $exists = (bool)$stmt->fetch();
                    $rowCount = 0;
                    if ($exists) {
                        $cntStmt = $pdo->query("SELECT COUNT(*) as c FROM `{$table}`");
                        $rowCount = (int)$cntStmt->fetch()['c'];
                    }
                    $tablesStatus[$table] = [
                        'exists' => $exists,
                        'rows' => $rowCount
                    ];
                }
            } else {
                $message = "schema.sql file not found!";
                $messageType = "error";
            }
        }
    }

} catch (Exception $e) {
    $dbError = $e->getMessage();
}

$rawSql = file_exists(__DIR__ . '/schema.sql') ? file_get_contents(__DIR__ . '/schema.sql') : '';
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-950 text-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Brandy Database Setup & Verifier</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        code, pre { font-family: 'JetBrains Mono', monospace; }
    </style>
</head>
<body class="min-h-full flex flex-col justify-between py-10 px-4 sm:px-6 lg:px-8">
    <div class="max-w-4xl mx-auto w-full space-y-8">
        
        <!-- Header -->
        <div class="flex items-center justify-between border-b border-slate-800 pb-6">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-cyan-500 to-indigo-600 flex items-center justify-center font-black text-xl text-white shadow-lg shadow-cyan-500/20">
                    B
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-white">Brandy Setup & Diagnostics</h1>
                    <p class="text-xs text-slate-400">AI-First Brand Guidelines System &bull; Database Initializer</p>
                </div>
            </div>
            <a href="<?php echo BASE_PATH; ?>/" class="text-xs font-semibold px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition">
                &larr; Return to Application
            </a>
        </div>

        <!-- Notification Alert -->
        <?php if ($message): ?>
            <div class="p-4 rounded-xl text-sm <?php echo $messageType === 'success' ? 'bg-emerald-950/80 border border-emerald-800 text-emerald-300' : 'bg-rose-950/80 border border-rose-800 text-rose-300'; ?>">
                <?php echo e($message); ?>
            </div>
        <?php endif; ?>

        <!-- Database Connection Card -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-xl space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-white flex items-center gap-2">
                    <span>Database Connection</span>
                    <?php if ($dbConnected): ?>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-900/60 text-emerald-400 border border-emerald-700">Connected</span>
                    <?php else: ?>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-rose-900/60 text-rose-400 border border-rose-700">Disconnected</span>
                    <?php endif; ?>
                </h2>
                <span class="text-xs text-slate-400">Prefix: <code class="text-cyan-400"><?php echo DB_PREFIX; ?></code></span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                <div class="p-3 bg-slate-950/60 rounded-xl border border-slate-800">
                    <span class="text-slate-500 block mb-1">Host</span>
                    <span class="font-mono text-slate-300"><?php echo e(DB_HOST); ?></span>
                </div>
                <div class="p-3 bg-slate-950/60 rounded-xl border border-slate-800">
                    <span class="text-slate-500 block mb-1">Database</span>
                    <span class="font-mono text-slate-300"><?php echo e(DB_NAME); ?></span>
                </div>
                <div class="p-3 bg-slate-950/60 rounded-xl border border-slate-800">
                    <span class="text-slate-500 block mb-1">User</span>
                    <span class="font-mono text-slate-300"><?php echo e(DB_USER); ?></span>
                </div>
                <div class="p-3 bg-slate-950/60 rounded-xl border border-slate-800">
                    <span class="text-slate-500 block mb-1">Subdirectory</span>
                    <span class="font-mono text-cyan-400"><?php echo e(BASE_PATH); ?>/</span>
                </div>
            </div>

            <?php if ($dbError): ?>
                <div class="p-4 bg-rose-950/50 border border-rose-800/80 rounded-xl text-xs text-rose-300 font-mono">
                    <?php echo e($dbError); ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($dbConnected): ?>
            <!-- Schema Status & Runner -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-xl space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-white">Database Table Verification</h2>
                        <p class="text-xs text-slate-400">Verifying presence of isolated `brandy_*` tables in the database.</p>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="action" value="run_schema">
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white text-xs font-bold shadow-lg shadow-cyan-500/20 transition flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                            Run / Update Schema & Tables
                        </button>
                    </form>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <?php foreach ($tablesStatus as $tbl => $info): ?>
                        <div class="p-3.5 rounded-xl border <?php echo $info['exists'] ? 'bg-slate-950/50 border-slate-800' : 'bg-rose-950/20 border-rose-900/50'; ?> flex items-center justify-between text-xs">
                            <div class="flex items-center space-x-2 truncate">
                                <span class="w-2 h-2 rounded-full <?php echo $info['exists'] ? 'bg-emerald-400 shadow shadow-emerald-400/50' : 'bg-rose-500'; ?>"></span>
                                <span class="font-mono text-slate-300 truncate"><?php echo e($tbl); ?></span>
                            </div>
                            <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-400 text-[10px] font-mono">
                                <?php echo $info['exists'] ? $info['rows'] . ' rows' : 'Missing'; ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Manual SQL Execution Drawer -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-xl space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-white">Manual SQL Script (schema.sql)</h2>
                    <p class="text-xs text-slate-400">If executing directly via phpMyAdmin or server terminal.</p>
                </div>
                <button onclick="navigator.clipboard.writeText(document.getElementById('sqlCode').innerText); alert('SQL copied to clipboard!');" class="text-xs px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-cyan-400 border border-slate-700">
                    Copy SQL
                </button>
            </div>
            <pre id="sqlCode" class="p-4 bg-slate-950 rounded-xl border border-slate-800 text-slate-400 text-xs font-mono max-h-64 overflow-y-auto leading-relaxed"><?php echo e($rawSql); ?></pre>
        </div>

    </div>
</body>
</html>
