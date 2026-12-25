<?php
/**
 * House Rules - Visual Identity Management View
 */

$pageTitle = 'Visual Identity & Design Tokens';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($_POST['house_rules_csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    // Save Color
    if ($action === 'save_color') {
        $hex = trim($_POST['hex'] ?? '#000000');
        if (strpos($hex, '#') !== 0) $hex = '#' . $hex;
        
        BrandModel::saveColor([
            'id' => !empty($_POST['id']) ? (int)$_POST['id'] : null,
            'brand_id' => $activeBrandId,
            'name' => trim($_POST['name'] ?? 'Unnamed Color'),
            'hex' => $hex,
            'rgb' => trim($_POST['rgb'] ?? ''),
            'is_primary_brand_color' => !empty($_POST['is_primary_brand_color']) ? 1 : 0,
            'usage_domain' => $_POST['usage_domain'] ?? 'any',
            'ratio_guidelines_markdown' => trim($_POST['ratio_guidelines_markdown'] ?? '')
        ]);
        setFlash('success', 'Color swatch saved successfully!');
        header("Location: " . BASE_PATH . "/?view=visual-identity");
        exit;
    }

    // Delete Color
    if ($action === 'delete_color') {
        $colorId = (int)$_POST['id'];
        BrandModel::deleteColor($colorId, $activeBrandId);
        setFlash('success', 'Color swatch removed.');
        header("Location: " . BASE_PATH . "/?view=visual-identity");
        exit;
    }

    // Save Color Pairing
    if ($action === 'save_pairing') {
        $headlineColors = isset($_POST['headline_colors']) && is_array($_POST['headline_colors']) ? array_map('intval', $_POST['headline_colors']) : [];
        $bodyColors = isset($_POST['body_colors']) && is_array($_POST['body_colors']) ? array_map('intval', $_POST['body_colors']) : [];

        BrandModel::saveColorPairing([
            'id' => !empty($_POST['id']) ? (int)$_POST['id'] : null,
            'brand_id' => $activeBrandId,
            'background_color_id' => (int)$_POST['background_color_id'],
            'allowed_headline_colors' => $headlineColors,
            'allowed_body_colors' => $bodyColors,
            'pairing_notes' => trim($_POST['pairing_notes'] ?? '')
        ]);
        setFlash('success', 'Color pairing rule updated!');
        header("Location: " . BASE_PATH . "/?view=visual-identity");
        exit;
    }

    // Delete Pairing
    if ($action === 'delete_pairing') {
        $pairingId = (int)$_POST['id'];
        BrandModel::deleteColorPairing($pairingId, $activeBrandId);
        setFlash('success', 'Color pairing rule deleted.');
        header("Location: " . BASE_PATH . "/?view=visual-identity");
        exit;
    }

    // Save Logo
    if ($action === 'save_logo') {
        $svgUrl = trim($_POST['url_embeddable_svg'] ?? '');
        $pngUrl = trim($_POST['url_download_png'] ?? '');

        // Check if file upload was provided
        if (isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = handleFileUpload($_FILES['logo_file'], ['svg', 'png', 'webp', 'jpg']);
            if ($uploadResult['success']) {
                if ($uploadResult['extension'] === 'svg') {
                    $svgUrl = $uploadResult['url'];
                } else {
                    $pngUrl = $uploadResult['url'];
                }
            }
        }

        BrandModel::saveLogo([
            'id' => !empty($_POST['id']) ? (int)$_POST['id'] : null,
            'brand_id' => $activeBrandId,
            'name' => trim($_POST['name'] ?? 'Logo'),
            'orientation' => $_POST['orientation'] ?? 'landscape',
            'mode' => $_POST['mode'] ?? 'any',
            'url_embeddable_svg' => $svgUrl,
            'url_download_png' => $pngUrl,
            'clear_space_rules' => trim($_POST['clear_space_rules'] ?? ''),
            'min_size_digital_px' => (int)($_POST['min_size_digital_px'] ?? 24)
        ]);
        setFlash('success', 'Logo asset saved!');
        header("Location: " . BASE_PATH . "/?view=visual-identity");
        exit;
    }

    // Delete Logo
    if ($action === 'delete_logo') {
        $logoId = (int)$_POST['id'];
        BrandModel::deleteLogo($logoId, $activeBrandId);
        setFlash('success', 'Logo asset removed.');
        header("Location: " . BASE_PATH . "/?view=visual-identity");
        exit;
    }

    // Save Typography
    if ($action === 'save_typography') {
        BrandModel::saveTypography([
            'id' => !empty($_POST['id']) ? (int)$_POST['id'] : null,
            'brand_id' => $activeBrandId,
            'role' => $_POST['role'] ?? 'primary',
            'font_family' => trim($_POST['font_family'] ?? 'Sans-Serif'),
            'weights' => trim($_POST['weights'] ?? '400, 700'),
            'url_embed' => trim($_POST['url_embed'] ?? ''),
            'url_download' => trim($_POST['url_download'] ?? ''),
            'usage_markdown' => trim($_POST['usage_markdown'] ?? '')
        ]);
        setFlash('success', 'Typography typeface saved!');
        header("Location: " . BASE_PATH . "/?view=visual-identity");
        exit;
    }

    // Delete Typography
    if ($action === 'delete_typography') {
        $typoId = (int)$_POST['id'];
        BrandModel::deleteTypography($typoId, $activeBrandId);
        setFlash('success', 'Typography typeface removed.');
        header("Location: " . BASE_PATH . "/?view=visual-identity");
        exit;
    }
}

$colors = BrandModel::getColors($activeBrandId);
$pairings = BrandModel::getColorPairings($activeBrandId);
$logos = BrandModel::getLogos($activeBrandId);
$typography = BrandModel::getTypography($activeBrandId);

// Build color lookup dictionary for pairings
$colorMap = [];
foreach ($colors as $c) {
    $colorMap[$c['id']] = $c;
}

include __DIR__ . '/header.php';
?>

<!-- Section 1: Color Palette -->
<div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-800 pb-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="w-2.5 h-2.5 rounded-full bg-cyan-400"></span>
                <h2 class="text-xl font-bold text-white">Color Palette & Usage Domains</h2>
            </div>
            <p class="text-xs text-slate-400 mt-0.5">Hex, RGB, primary weighting, and internal vs external domain constraints.</p>
        </div>
        <button onclick="openColorModal()" class="px-4 py-2 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-bold transition flex items-center gap-1.5 shadow-md shadow-cyan-500/20">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
            Add Color Swatch
        </button>
    </div>

    <!-- Color Swatches Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
        <?php foreach ($colors as $color): 
            $domainColor = 'bg-slate-800 text-slate-300';
            if ($color['usage_domain'] === 'external') $domainColor = 'bg-emerald-950 text-emerald-300 border border-emerald-800';
            if ($color['usage_domain'] === 'internal_only') $domainColor = 'bg-rose-950 text-rose-300 border border-rose-800';
        ?>
            <div class="color-swatch-card bg-slate-950/70 border border-slate-800 rounded-2xl overflow-hidden p-4 space-y-3 flex flex-col justify-between">
                <div>
                    <!-- Visual Swatch Block -->
                    <div class="w-full h-24 rounded-xl border border-slate-800/80 shadow-inner flex items-end p-2.5 justify-between relative group" style="background-color: <?php echo e($color['hex']); ?>;">
                        <button onclick="HouseRulesApp.copyToClipboard('<?php echo e($color['hex']); ?>', this)" class="opacity-0 group-hover:opacity-100 transition px-2 py-1 rounded bg-slate-950/80 text-white text-[10px] font-mono shadow">
                            Copy Hex
                        </button>
                        <?php if ($color['is_primary_brand_color']): ?>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-950/90 text-cyan-400 border border-cyan-500/40">PRIMARY</span>
                        <?php endif; ?>
                    </div>

                    <!-- Swatch Metadata -->
                    <div class="mt-3 space-y-1">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-bold text-white"><?php echo e($color['name']); ?></h3>
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-medium <?php echo $domainColor; ?>">
                                <?php echo e(str_replace('_', ' ', $color['usage_domain'])); ?>
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-xs font-mono text-slate-400">
                            <span class="text-cyan-400 font-bold"><?php echo e($color['hex']); ?></span>
                            <span><?php echo e($color['rgb'] ? 'RGB(' . $color['rgb'] . ')' : ''); ?></span>
                        </div>
                        <?php if (!empty($color['ratio_guidelines_markdown'])): ?>
                            <p class="text-[11px] text-slate-400 leading-relaxed mt-2 italic bg-slate-900/60 p-2 rounded-lg border border-slate-800/60">
                                <?php echo e($color['ratio_guidelines_markdown']); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Actions -->
                <div class="pt-2 border-t border-slate-800/80 flex items-center justify-between text-xs">
                    <button onclick='editColor(<?php echo json_encode($color); ?>)' class="text-slate-400 hover:text-cyan-400 transition font-medium">Edit</button>
                    <form method="POST" onsubmit="return confirm('Delete this color swatch?');">
                        <?php echo csrfInput(); ?>
                        <input type="hidden" name="action" value="delete_color">
                        <input type="hidden" name="id" value="<?php echo $color['id']; ?>">
                        <button type="submit" class="text-slate-500 hover:text-rose-400 transition text-[11px]">Delete</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Section 2: Color Pairings & Contrast Matrix -->
<div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-800 pb-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                <h2 class="text-xl font-bold text-white">Color Pairings & Contrast Rules</h2>
            </div>
            <p class="text-xs text-slate-400 mt-0.5">Strict background vs text combinations for legal accessibility and visual harmony.</p>
        </div>
        <button onclick="openPairingModal()" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold border border-slate-700 transition flex items-center gap-1.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
            Add Pairing Rule
        </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <?php foreach ($pairings as $pairing): 
            $bg = $colorMap[$pairing['background_color_id']] ?? ['name' => 'Unknown', 'hex' => '#000000'];
        ?>
            <div class="p-4 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-3">
                <div class="flex items-center justify-between border-b border-slate-800/80 pb-2">
                    <div class="flex items-center space-x-2.5">
                        <span class="w-4 h-4 rounded-full border border-slate-700 shadow-sm" style="background-color: <?php echo e($bg['hex']); ?>;"></span>
                        <span class="text-xs font-bold text-white">Background: <?php echo e($bg['name']); ?> (<?php echo e($bg['hex']); ?>)</span>
                    </div>
                    <form method="POST" onsubmit="return confirm('Delete this pairing rule?');">
                        <?php echo csrfInput(); ?>
                        <input type="hidden" name="action" value="delete_pairing">
                        <input type="hidden" name="id" value="<?php echo $pairing['id']; ?>">
                        <button type="submit" class="text-slate-500 hover:text-rose-400 text-xs">&times;</button>
                    </form>
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div>
                        <span class="text-slate-500 text-[10px] uppercase font-bold block mb-1">Allowed Headlines</span>
                        <div class="flex flex-wrap gap-1.5">
                            <?php foreach ($pairing['allowed_headline_colors'] as $cId): 
                                $c = $colorMap[$cId] ?? null;
                                if ($c):
                            ?>
                                <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-900 border border-slate-800 text-slate-300 flex items-center gap-1">
                                    <span class="w-2 h-2 rounded-full" style="background-color: <?php echo e($c['hex']); ?>;"></span>
                                    <?php echo e($c['name']); ?>
                                </span>
                            <?php endif; endforeach; ?>
                        </div>
                    </div>

                    <div>
                        <span class="text-slate-500 text-[10px] uppercase font-bold block mb-1">Allowed Body Copy</span>
                        <div class="flex flex-wrap gap-1.5">
                            <?php foreach ($pairing['allowed_body_colors'] as $cId): 
                                $c = $colorMap[$cId] ?? null;
                                if ($c):
                            ?>
                                <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-900 border border-slate-800 text-slate-300 flex items-center gap-1">
                                    <span class="w-2 h-2 rounded-full" style="background-color: <?php echo e($c['hex']); ?>;"></span>
                                    <?php echo e($c['name']); ?>
                                </span>
                            <?php endif; endforeach; ?>
                        </div>
                    </div>
                </div>

                <?php if (!empty($pairing['pairing_notes'])): ?>
                    <p class="text-[11px] text-slate-400 bg-slate-900/60 p-2 rounded-lg border border-slate-800/60 leading-relaxed">
                        <?php echo e($pairing['pairing_notes']); ?>
                    </p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Section 3: Logos & Mark Assets -->
<div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-800 pb-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="w-2.5 h-2.5 rounded-full bg-indigo-400"></span>
                <h2 class="text-xl font-bold text-white">Logos, Vectors & Clear Space Rules</h2>
            </div>
            <p class="text-xs text-slate-400 mt-0.5">Vector SVG and raster assets with orientation, dark/light modes, and minimum pixel scaling.</p>
        </div>
        <button onclick="openLogoModal()" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold border border-slate-700 transition flex items-center gap-1.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
            Add Logo Asset
        </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php foreach ($logos as $logo): 
            $isDarkCanvas = ($logo['mode'] === 'dark');
        ?>
            <div class="p-5 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-4 flex flex-col justify-between">
                <div>
                    <!-- Logo Display Box -->
                    <div class="w-full h-32 rounded-xl border border-slate-800 flex items-center justify-center p-4 <?php echo $isDarkCanvas ? 'bg-slate-950' : 'bg-slate-900'; ?>">
                        <?php if (!empty($logo['url_embeddable_svg'])): ?>
                            <img src="<?php echo e($logo['url_embeddable_svg']); ?>" alt="<?php echo e($logo['name']); ?>" class="max-h-20 max-w-full object-contain" onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%2240%22><text y=%2225%22 font-size=%2214%22 fill=%22%2394a3b8%22 font-family=%22sans-serif%22 font-weight=%22bold%22><?php echo rawurlencode(e($logo['name'])); ?></text></svg>'">
                        <?php else: ?>
                            <span class="text-xs font-mono text-slate-500"><?php echo e($logo['name']); ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Metadata -->
                    <div class="mt-3 space-y-1.5">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-bold text-white"><?php echo e($logo['name']); ?></h3>
                            <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-slate-900 border border-slate-800 text-cyan-400 uppercase">
                                <?php echo e($logo['orientation']); ?>
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-xs text-slate-400">
                            <span>Mode: <strong class="text-slate-300"><?php echo ucfirst($logo['mode']); ?></strong></span>
                            <span>Min size: <strong class="text-slate-300"><?php echo $logo['min_size_digital_px']; ?>px</strong></span>
                        </div>
                        <?php if (!empty($logo['clear_space_rules'])): ?>
                            <p class="text-[11px] text-slate-400 bg-slate-900/60 p-2 rounded-lg border border-slate-800/60 leading-relaxed mt-2">
                                <strong>Clear space:</strong> <?php echo e($logo['clear_space_rules']); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-800/80 flex items-center justify-between text-xs">
                    <?php if (!empty($logo['url_download_png'])): ?>
                        <a href="<?php echo e($logo['url_download_png']); ?>" download class="text-cyan-400 hover:underline">Download PNG</a>
                    <?php else: ?>
                        <span class="text-slate-600">No PNG</span>
                    <?php endif; ?>
                    <form method="POST" onsubmit="return confirm('Delete this logo?');">
                        <?php echo csrfInput(); ?>
                        <input type="hidden" name="action" value="delete_logo">
                        <input type="hidden" name="id" value="<?php echo $logo['id']; ?>">
                        <button type="submit" class="text-slate-500 hover:text-rose-400 text-[11px]">Delete</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Section 4: Typography Stack -->
<div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-800 pb-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="w-2.5 h-2.5 rounded-full bg-pink-400"></span>
                <h2 class="text-xl font-bold text-white">Typography & Web Font Hierarchy</h2>
            </div>
            <p class="text-xs text-slate-400 mt-0.5">Primary headings, body typography, fallback stacks, and web font embed links.</p>
        </div>
        <button onclick="openTypoModal()" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold border border-slate-700 transition flex items-center gap-1.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
            Add Typeface
        </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php foreach ($typography as $font): 
            // Load embed link if provided
            if (!empty($font['url_embed'])) {
                echo '<link rel="stylesheet" href="' . e($font['url_embed']) . '">';
            }
        ?>
            <div class="p-5 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-4 flex flex-col justify-between">
                <div>
                    <!-- Type Preview -->
                    <div class="p-4 rounded-xl bg-slate-900/80 border border-slate-800 text-center space-y-1">
                        <span class="text-2xl font-bold text-white block" style="font-family: '<?php echo e($font['font_family']); ?>', sans-serif;">
                            Aa Bb Gg 123
                        </span>
                        <span class="text-[11px] font-mono text-slate-400"><?php echo e($font['font_family']); ?></span>
                    </div>

                    <!-- Metadata -->
                    <div class="mt-4 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-slate-900 border border-slate-800 text-cyan-400">
                                <?php echo e($font['role']); ?> Typeface
                            </span>
                            <span class="text-[10px] font-mono text-slate-400">Weights: <?php echo e($font['weights']); ?></span>
                        </div>

                        <?php if (!empty($font['usage_markdown'])): ?>
                            <p class="text-[11px] text-slate-400 bg-slate-900/60 p-2 rounded-lg border border-slate-800/60 leading-relaxed">
                                <?php echo e($font['usage_markdown']); ?>
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($font['url_embed'])): ?>
                            <div class="p-2 bg-slate-900 rounded-lg border border-slate-800/60 font-mono text-[10px] text-cyan-400 truncate">
                                @import: <?php echo e($font['url_embed']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-800/80 flex items-center justify-between text-xs">
                    <?php if (!empty($font['url_download'])): ?>
                        <a href="<?php echo e($font['url_download']); ?>" target="_blank" class="text-cyan-400 hover:underline">Download Package</a>
                    <?php else: ?>
                        <span class="text-slate-600">No Download</span>
                    <?php endif; ?>
                    <form method="POST" onsubmit="return confirm('Delete this typeface?');">
                        <?php echo csrfInput(); ?>
                        <input type="hidden" name="action" value="delete_typography">
                        <input type="hidden" name="id" value="<?php echo $font['id']; ?>">
                        <button type="submit" class="text-slate-500 hover:text-rose-400 text-[11px]">Delete</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Modal: Color Add/Edit -->
<div id="color-modal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 max-w-md w-full shadow-2xl space-y-4">
        <h3 id="color-modal-title" class="text-lg font-bold text-white">Add Color Swatch</h3>
        <form method="POST" action="<?php echo BASE_PATH; ?>/?view=visual-identity" class="space-y-3">
            <?php echo csrfInput(); ?>
            <input type="hidden" name="action" value="save_color">
            <input type="hidden" name="id" id="color-id" value="">

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Color Name</label>
                <input type="text" name="name" id="color-name" required placeholder="e.g. Cobalt Void" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Hex Code</label>
                    <input type="text" name="hex" id="color-hex" required placeholder="#06B6D4" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">RGB</label>
                    <input type="text" name="rgb" id="color-rgb" placeholder="6, 182, 212" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Usage Domain</label>
                    <select name="usage_domain" id="color-domain" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
                        <option value="any">Any (Global)</option>
                        <option value="external">External Only (Ads/UI)</option>
                        <option value="internal_only">Internal Only</option>
                    </select>
                </div>
                <div class="flex items-center pt-5">
                    <label class="flex items-center space-x-2 text-xs text-slate-300 cursor-pointer">
                        <input type="checkbox" name="is_primary_brand_color" id="color-primary" value="1" class="rounded bg-slate-950 border-slate-800 text-cyan-500">
                        <span>Primary Color</span>
                    </label>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Ratio Guidelines / Proportional Rules</label>
                <textarea name="ratio_guidelines_markdown" id="color-ratio" rows="2" placeholder="e.g. Dominant background color (minimum 40% canvas)" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                <button type="button" onclick="closeColorModal()" class="px-3 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-medium">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-cyan-500 text-slate-950 text-xs font-bold">Save Swatch</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Color Pairing -->
<div id="pairing-modal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 max-w-md w-full shadow-2xl space-y-4">
        <h3 class="text-lg font-bold text-white">Add Color Pairing Rule</h3>
        <form method="POST" action="<?php echo BASE_PATH; ?>/?view=visual-identity" class="space-y-3">
            <?php echo csrfInput(); ?>
            <input type="hidden" name="action" value="save_pairing">

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Background Color</label>
                <select name="background_color_id" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
                    <?php foreach ($colors as $c): ?>
                        <option value="<?php echo $c['id']; ?>"><?php echo e($c['name']); ?> (<?php echo e($c['hex']); ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Allowed Headline Colors</label>
                <div class="grid grid-cols-2 gap-2 p-2 bg-slate-950 rounded-xl border border-slate-800 text-xs max-h-32 overflow-y-auto">
                    <?php foreach ($colors as $c): ?>
                        <label class="flex items-center space-x-2 text-slate-300 cursor-pointer">
                            <input type="checkbox" name="headline_colors[]" value="<?php echo $c['id']; ?>" class="rounded bg-slate-900 text-cyan-500">
                            <span class="truncate"><?php echo e($c['name']); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Allowed Body Copy Colors</label>
                <div class="grid grid-cols-2 gap-2 p-2 bg-slate-950 rounded-xl border border-slate-800 text-xs max-h-32 overflow-y-auto">
                    <?php foreach ($colors as $c): ?>
                        <label class="flex items-center space-x-2 text-slate-300 cursor-pointer">
                            <input type="checkbox" name="body_colors[]" value="<?php echo $c['id']; ?>" class="rounded bg-slate-900 text-cyan-500">
                            <span class="truncate"><?php echo e($c['name']); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Pairing Notes & Context</label>
                <textarea name="pairing_notes" rows="2" placeholder="e.g. Ensure WCAG AAA contrast for small text." class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                <button type="button" onclick="document.getElementById('pairing-modal').classList.add('hidden')" class="px-3 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-medium">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 text-slate-950 text-xs font-bold">Save Pairing</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Logo Add -->
<div id="logo-modal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 max-w-md w-full shadow-2xl space-y-4">
        <h3 class="text-lg font-bold text-white">Add Logo Asset</h3>
        <form method="POST" action="<?php echo BASE_PATH; ?>/?view=visual-identity" enctype="multipart/form-data" class="space-y-3">
            <?php echo csrfInput(); ?>
            <input type="hidden" name="action" value="save_logo">

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Logo Name</label>
                <input type="text" name="name" required placeholder="e.g. Primary Horizontal Light" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Orientation</label>
                    <select name="orientation" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
                        <option value="landscape">Landscape</option>
                        <option value="portrait">Portrait</option>
                        <option value="square">Square</option>
                        <option value="symbol_only">Symbol Only</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Mode</label>
                    <select name="mode" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
                        <option value="any">Any Background</option>
                        <option value="light">Light Mode Only</option>
                        <option value="dark">Dark Mode Only</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Upload File (SVG or PNG)</label>
                <input type="file" name="logo_file" accept=".svg,.png,.webp,.jpg" class="w-full text-xs text-slate-400 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:bg-slate-800 file:text-cyan-400 hover:file:bg-slate-700">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">SVG URL (or uploaded)</label>
                    <input type="text" name="url_embeddable_svg" placeholder="/house-rules/uploads/logo.svg" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Min Digital Size (px)</label>
                    <input type="number" name="min_size_digital_px" value="24" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Clear Space Rules (Markdown)</label>
                <textarea name="clear_space_rules" rows="2" placeholder="e.g. 1x height of the mark on all sides" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                <button type="button" onclick="document.getElementById('logo-modal').classList.add('hidden')" class="px-3 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-medium">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-500 text-white text-xs font-bold">Save Logo</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Typography Add -->
<div id="typo-modal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 max-w-md w-full shadow-2xl space-y-4">
        <h3 class="text-lg font-bold text-white">Add Typeface</h3>
        <form method="POST" action="<?php echo BASE_PATH; ?>/?view=visual-identity" class="space-y-3">
            <?php echo csrfInput(); ?>
            <input type="hidden" name="action" value="save_typography">

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Font Family</label>
                    <input type="text" name="font_family" required placeholder="Plus Jakarta Sans" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Role</label>
                    <select name="role" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
                        <option value="primary">Primary (Headings)</option>
                        <option value="secondary">Secondary (Body)</option>
                        <option value="fallback">Fallback / Monospace</option>
                        <option value="accent">Accent</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Weights</label>
                    <input type="text" name="weights" value="400, 600, 700" placeholder="400, 600, 700" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Download Link</label>
                    <input type="text" name="url_download" placeholder="https://..." class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Google Fonts / Web Embed URL</label>
                <input type="text" name="url_embed" placeholder="https://fonts.googleapis.com/..." class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Usage Rules (Markdown)</label>
                <textarea name="usage_markdown" rows="2" placeholder="e.g. Use for all H1 and H2 display headers" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                <button type="button" onclick="document.getElementById('typo-modal').classList.add('hidden')" class="px-3 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-medium">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-pink-500 text-white text-xs font-bold">Save Typeface</button>
            </div>
        </form>
    </div>
</div>

<script>
function openColorModal() {
    document.getElementById('color-modal-title').innerText = 'Add Color Swatch';
    document.getElementById('color-id').value = '';
    document.getElementById('color-name').value = '';
    document.getElementById('color-hex').value = '#';
    document.getElementById('color-rgb').value = '';
    document.getElementById('color-ratio').value = '';
    document.getElementById('color-primary').checked = false;
    document.getElementById('color-modal').classList.remove('hidden');
}

function editColor(color) {
    document.getElementById('color-modal-title').innerText = 'Edit Color Swatch';
    document.getElementById('color-id').value = color.id;
    document.getElementById('color-name').value = color.name;
    document.getElementById('color-hex').value = color.hex;
    document.getElementById('color-rgb').value = color.rgb || '';
    document.getElementById('color-domain').value = color.usage_domain || 'any';
    document.getElementById('color-ratio').value = color.ratio_guidelines_markdown || '';
    document.getElementById('color-primary').checked = !!parseInt(color.is_primary_brand_color);
    document.getElementById('color-modal').classList.remove('hidden');
}

function closeColorModal() {
    document.getElementById('color-modal').classList.add('hidden');
}

function openPairingModal() {
    document.getElementById('pairing-modal').classList.remove('hidden');
}

function openLogoModal() {
    document.getElementById('logo-modal').classList.remove('hidden');
}

function openTypoModal() {
    document.getElementById('typo-modal').classList.remove('hidden');
}
</script>

<?php include __DIR__ . '/footer.php'; ?>
