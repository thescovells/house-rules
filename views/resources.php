<?php
/**
 * House Rules - Resources, Icons, Templates & Best-in-Class Exemplars
 * Supports attaching files stored locally on server OR linking externally
 */

$pageTitle = 'Brand Resources & Exemplars';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($_POST['house_rules_csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    // Save Template (File Upload OR External Link)
    if ($action === 'save_template') {
        $sourceType = $_POST['source_type'] ?? 'link';
        $downloadUrl = trim($_POST['url_download'] ?? '');

        if ($sourceType === 'file' && isset($_FILES['template_file']) && $_FILES['template_file']['error'] === UPLOAD_ERR_OK) {
            $upload = handleFileUpload($_FILES['template_file'], ['zip', 'pdf', 'ppt', 'pptx', 'fig', 'png', 'jpg', 'json', 'html']);
            if ($upload['success']) {
                $downloadUrl = $upload['url'];
            }
        }

        BrandModel::saveTemplate([
            'id' => !empty($_POST['id']) ? (int)$_POST['id'] : null,
            'brand_id' => $activeBrandId,
            'name' => trim($_POST['name'] ?? 'Template'),
            'type' => $_POST['type'] ?? 'figma',
            'url_download' => $downloadUrl,
            'description' => trim($_POST['description'] ?? '')
        ]);
        setFlash('success', 'Template asset saved!');
        header("Location: " . BASE_PATH . "/?view=resources");
        exit;
    }

    // Delete Template
    if ($action === 'delete_template') {
        BrandModel::deleteTemplate((int)$_POST['id'], $activeBrandId);
        setFlash('success', 'Template removed.');
        header("Location: " . BASE_PATH . "/?view=resources");
        exit;
    }

    // Save Exemplar (File Upload OR External Link)
    if ($action === 'save_exemplar') {
        $campaignUrl = trim($_POST['url'] ?? '');
        $imagePreview = trim($_POST['image_preview'] ?? '');

        if (isset($_FILES['exemplar_media']) && $_FILES['exemplar_media']['error'] === UPLOAD_ERR_OK) {
            $upload = handleFileUpload($_FILES['exemplar_media'], ['png', 'jpg', 'jpeg', 'webp', 'pdf', 'mp4']);
            if ($upload['success']) {
                $imagePreview = $upload['url'];
                if (empty($campaignUrl)) {
                    $campaignUrl = $upload['url'];
                }
            }
        }

        BrandModel::saveExemplar([
            'id' => !empty($_POST['id']) ? (int)$_POST['id'] : null,
            'brand_id' => $activeBrandId,
            'campaign_name' => trim($_POST['campaign_name'] ?? 'Campaign'),
            'format' => $_POST['format'] ?? 'web',
            'url' => $campaignUrl,
            'image_preview' => $imagePreview,
            'why_it_works' => trim($_POST['why_it_works'] ?? '')
        ]);
        setFlash('success', 'Campaign benchmark saved!');
        header("Location: " . BASE_PATH . "/?view=resources");
        exit;
    }

    // Delete Exemplar
    if ($action === 'delete_exemplar') {
        BrandModel::deleteExemplar((int)$_POST['id'], $activeBrandId);
        setFlash('success', 'Campaign benchmark removed.');
        header("Location: " . BASE_PATH . "/?view=resources");
        exit;
    }

    // Save Icon Set
    if ($action === 'save_icon_set') {
        $downloadUrl = trim($_POST['url_download'] ?? '');
        if (isset($_FILES['iconset_file']) && $_FILES['iconset_file']['error'] === UPLOAD_ERR_OK) {
            $upload = handleFileUpload($_FILES['iconset_file'], ['zip', 'svg', 'tar']);
            if ($upload['success']) {
                $downloadUrl = $upload['url'];
            }
        }

        BrandModel::saveIconSet([
            'id' => !empty($_POST['id']) ? (int)$_POST['id'] : null,
            'brand_id' => $activeBrandId,
            'set_name' => trim($_POST['set_name'] ?? 'Icon Set'),
            'url_download' => $downloadUrl
        ]);
        setFlash('success', 'Icon set created!');
        header("Location: " . BASE_PATH . "/?view=resources");
        exit;
    }

    // Save Icon
    if ($action === 'save_icon') {
        $svgUrl = trim($_POST['url_embed_svg'] ?? '');
        if (isset($_FILES['icon_svg']) && $_FILES['icon_svg']['error'] === UPLOAD_ERR_OK) {
            $upload = handleFileUpload($_FILES['icon_svg'], ['svg']);
            if ($upload['success']) {
                $svgUrl = $upload['url'];
            }
        }

        BrandModel::saveIcon([
            'id' => !empty($_POST['id']) ? (int)$_POST['id'] : null,
            'icon_set_id' => (int)$_POST['icon_set_id'],
            'name' => trim($_POST['name'] ?? 'Icon'),
            'url_embed_svg' => $svgUrl,
            'semantic_meaning' => trim($_POST['semantic_meaning'] ?? '')
        ], $activeBrandId);
        setFlash('success', 'Icon added with semantic rules!');
        header("Location: " . BASE_PATH . "/?view=resources");
        exit;
    }

    // Delete Icon
    if ($action === 'delete_icon') {
        BrandModel::deleteIcon((int)$_POST['id'], $activeBrandId);
        setFlash('success', 'Icon deleted.');
        header("Location: " . BASE_PATH . "/?view=resources");
        exit;
    }
}

$templates = BrandModel::getTemplates($activeBrandId);
$exemplars = BrandModel::getExemplars($activeBrandId);
$iconSets = BrandModel::getIconSets($activeBrandId);

include __DIR__ . '/header.php';
?>

<div class="space-y-8">

    <!-- Section 1: Best-in-Class Campaign Benchmarks -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-800 pb-4">
            <div>
                <div class="flex items-center space-x-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                    <h2 class="text-xl font-bold text-white">Best-in-Class Campaign Benchmarks</h2>
                </div>
                <p class="text-xs text-slate-400 mt-0.5">Historical gold standard executions. Attach media files or link to live campaigns.</p>
            </div>
            <button onclick="document.getElementById('exemplar-modal').classList.remove('hidden')" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold transition flex items-center gap-1.5 shadow-md shadow-amber-500/20">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                Add Benchmark
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <?php foreach ($exemplars as $ex): 
                $isLocalFile = !empty($ex['image_preview']) && strpos($ex['image_preview'], BASE_PATH . '/uploads/') === 0;
            ?>
                <div class="p-5 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-3 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between border-b border-slate-800/80 pb-2">
                            <div class="flex items-center space-x-2">
                                <h3 class="text-sm font-bold text-white"><?php echo e($ex['campaign_name']); ?></h3>
                                <?php if ($isLocalFile): ?>
                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-mono bg-cyan-950 text-cyan-400 border border-cyan-800">Hosted File</span>
                                <?php else: ?>
                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-mono bg-slate-900 text-slate-400 border border-slate-800">External Link</span>
                                <?php endif; ?>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-slate-900 border border-slate-800 text-amber-400 font-mono">
                                <?php echo e($ex['format']); ?>
                            </span>
                        </div>

                        <?php if (!empty($ex['image_preview'])): ?>
                            <div class="mt-2 rounded-xl overflow-hidden border border-slate-800/80 max-h-40 bg-slate-900">
                                <img src="<?php echo e($ex['image_preview']); ?>" alt="<?php echo e($ex['campaign_name']); ?>" class="w-full h-full object-cover" onerror="this.style.display='none'">
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($ex['why_it_works'])): ?>
                            <div class="text-xs text-slate-300 leading-relaxed mt-3 font-sans prose prose-invert max-w-none">
                                <strong class="text-slate-400 text-[11px] uppercase font-mono block mb-1">Why it works:</strong>
                                <?php echo renderMarkdown($ex['why_it_works']); ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="pt-3 border-t border-slate-800/80 flex items-center justify-between text-xs">
                        <?php if (!empty($ex['url'])): ?>
                            <a href="<?php echo e($ex['url']); ?>" target="_blank" class="text-cyan-400 hover:underline flex items-center gap-1">
                                <span><?php echo $isLocalFile ? 'Download / View Asset' : 'Open Campaign URL'; ?></span> &rarr;
                            </a>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                        <form method="POST" onsubmit="return confirm('Delete this exemplar?');">
                            <?php echo csrfInput(); ?>
                            <input type="hidden" name="action" value="delete_exemplar">
                            <input type="hidden" name="id" value="<?php echo $ex['id']; ?>">
                            <button type="submit" class="text-slate-500 hover:text-rose-400 text-xs">Delete</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Section 2: Design & Starter Templates -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-800 pb-4">
            <div>
                <div class="flex items-center space-x-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-cyan-400"></span>
                    <h2 class="text-xl font-bold text-white">Starter Templates & Kits</h2>
                </div>
                <p class="text-xs text-slate-400 mt-0.5">Figma UI kits, slide decks, and code boilerplates. Upload files or link to cloud workspaces.</p>
            </div>
            <button onclick="document.getElementById('template-modal').classList.remove('hidden')" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold border border-slate-700 transition flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                Add Template
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
            <?php foreach ($templates as $tmpl): 
                $isUploadedFile = strpos($tmpl['url_download'], BASE_PATH . '/uploads/') === 0;
            ?>
                <div class="p-4 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-3 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <div class="flex items-center space-x-1.5">
                                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-slate-900 border border-slate-800 text-cyan-400 font-mono">
                                    <?php echo e($tmpl['type']); ?>
                                </span>
                                <?php if ($isUploadedFile): ?>
                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-mono bg-cyan-950 text-cyan-400 border border-cyan-800">Uploaded File</span>
                                <?php else: ?>
                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-mono bg-slate-900 text-slate-400 border border-slate-800">External URL</span>
                                <?php endif; ?>
                            </div>
                            <form method="POST" onsubmit="return confirm('Delete template?');">
                                <?php echo csrfInput(); ?>
                                <input type="hidden" name="action" value="delete_template">
                                <input type="hidden" name="id" value="<?php echo $tmpl['id']; ?>">
                                <button type="submit" class="text-slate-600 hover:text-rose-400 text-xs">&times;</button>
                            </form>
                        </div>
                        <h3 class="text-sm font-bold text-white mt-1"><?php echo e($tmpl['name']); ?></h3>
                        <?php if (!empty($tmpl['description'])): ?>
                            <p class="text-xs text-slate-400 mt-1"><?php echo e($tmpl['description']); ?></p>
                        <?php endif; ?>
                    </div>
                    <a href="<?php echo e($tmpl['url_download']); ?>" <?php echo $isUploadedFile ? 'download' : 'target="_blank"'; ?> class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 border border-slate-800 text-center text-xs font-semibold text-cyan-400 transition flex items-center justify-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                        <span><?php echo $isUploadedFile ? 'Download File' : 'Open External Link'; ?></span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Section 3: Semantic Icon Sets -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-800 pb-4">
            <div>
                <div class="flex items-center space-x-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-400"></span>
                    <h2 class="text-xl font-bold text-white">Semantic Icon Sets</h2>
                </div>
                <p class="text-xs text-slate-400 mt-0.5">Icons paired with explicit semantic meaning so AI agents know exactly when to pick each icon.</p>
            </div>
            <button onclick="document.getElementById('icon-set-modal').classList.remove('hidden')" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold border border-slate-700 transition flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                New Icon Set
            </button>
        </div>

        <?php if (!empty($iconSets)): ?>
            <div class="space-y-6">
                <?php foreach ($iconSets as $set): ?>
                    <div class="p-5 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-800/80 pb-3">
                            <h3 class="text-base font-bold text-white flex items-center gap-2">
                                <span><?php echo e($set['set_name']); ?></span>
                                <span class="text-xs text-slate-500 font-mono">(<?php echo count($set['icons'] ?? []); ?> icons)</span>
                            </h3>
                            <button onclick="openAddIconModal(<?php echo $set['id']; ?>)" class="text-xs text-cyan-400 hover:underline">+ Add Icon</button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                            <?php foreach ($set['icons'] as $icon): ?>
                                <div class="p-3 rounded-xl bg-slate-900/90 border border-slate-800 flex items-start gap-3">
                                    <div class="w-9 h-9 rounded-lg bg-slate-950 border border-slate-800 flex items-center justify-center flex-shrink-0">
                                        <?php if (!empty($icon['url_embed_svg'])): ?>
                                            <img src="<?php echo e($icon['url_embed_svg']); ?>" alt="<?php echo e($icon['name']); ?>" class="w-5 h-5 object-contain">
                                        <?php else: ?>
                                            <span class="text-xs font-mono text-cyan-400">#</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-bold text-white truncate"><?php echo e($icon['name']); ?></span>
                                            <form method="POST" onsubmit="return confirm('Delete this icon?');">
                                                <?php echo csrfInput(); ?>
                                                <input type="hidden" name="action" value="delete_icon">
                                                <input type="hidden" name="id" value="<?php echo $icon['id']; ?>">
                                                <button type="submit" class="text-slate-600 hover:text-rose-400 text-xs">&times;</button>
                                            </form>
                                        </div>
                                        <p class="text-[11px] text-slate-400 leading-snug mt-1">
                                            <strong>Rule:</strong> <?php echo e($icon['semantic_meaning']); ?>
                                        </p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-xs text-slate-500 italic">No icon sets created yet.</p>
        <?php endif; ?>
    </div>

</div>

<!-- Modal: Add Exemplar (File Upload OR Link) -->
<div id="exemplar-modal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 max-w-md w-full shadow-2xl space-y-4">
        <h3 class="text-lg font-bold text-white">Add Campaign Benchmark</h3>
        <form method="POST" action="<?php echo BASE_PATH; ?>/?view=resources" enctype="multipart/form-data" class="space-y-3">
            <?php echo csrfInput(); ?>
            <input type="hidden" name="action" value="save_exemplar">

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Campaign Name</label>
                <input type="text" name="campaign_name" required placeholder="e.g. Edge Compute Launch 2026" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Format</label>
                    <select name="format" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
                        <option value="web">Web Experience</option>
                        <option value="video">Video / Reel</option>
                        <option value="social">Social Creative</option>
                        <option value="display">Display Ad</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Live URL (Optional)</label>
                    <input type="text" name="url" placeholder="https://..." class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Attach Asset / Image / Video File (Optional)</label>
                <input type="file" name="exemplar_media" accept=".png,.jpg,.jpeg,.webp,.pdf,.mp4" class="w-full text-xs text-slate-400 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:bg-slate-800 file:text-cyan-400">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Why It Works (Benchmark Rules & Markdown)</label>
                <textarea name="why_it_works" rows="3" placeholder="Explains why this is a gold standard benchmark for future AI generations..." class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                <button type="button" onclick="document.getElementById('exemplar-modal').classList.add('hidden')" class="px-3 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-medium">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs font-bold">Save Benchmark</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Add Template (File Upload OR Link) -->
<div id="template-modal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 max-w-md w-full shadow-2xl space-y-4">
        <h3 class="text-lg font-bold text-white">Add Starter Template</h3>
        <form method="POST" action="<?php echo BASE_PATH; ?>/?view=resources" enctype="multipart/form-data" class="space-y-3">
            <?php echo csrfInput(); ?>
            <input type="hidden" name="action" value="save_template">

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Template Name</label>
                <input type="text" name="name" required placeholder="e.g. Enterprise Pitch Deck" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Type</label>
                    <select name="type" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
                        <option value="figma">Figma</option>
                        <option value="ppt">PowerPoint / Keynote</option>
                        <option value="canva">Canva</option>
                        <option value="html">HTML / Code</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Source Type</label>
                    <select name="source_type" id="template-source-type" onchange="toggleTemplateSource(this.value)" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
                        <option value="link">External Link / URL</option>
                        <option value="file">Upload File to Server</option>
                    </select>
                </div>
            </div>

            <div id="template-link-field">
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">External Link URL</label>
                <input type="text" name="url_download" id="template-url-input" placeholder="https://figma.com/..." class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono">
            </div>

            <div id="template-file-field" class="hidden">
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Attach File (Zip, PDF, PPTX, FIG, HTML)</label>
                <input type="file" name="template_file" accept=".zip,.pdf,.ppt,.pptx,.fig,.html,.png,.jpg,.json" class="w-full text-xs text-slate-400 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:bg-slate-800 file:text-cyan-400">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Description</label>
                <textarea name="description" rows="2" placeholder="Instructions on when creators should use this template" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                <button type="button" onclick="document.getElementById('template-modal').classList.add('hidden')" class="px-3 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-medium">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-cyan-500 text-slate-950 text-xs font-bold">Save Template</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Add Icon Set (File Upload OR Link) -->
<div id="icon-set-modal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 max-w-md w-full shadow-2xl space-y-4">
        <h3 class="text-lg font-bold text-white">Create Icon Set</h3>
        <form method="POST" action="<?php echo BASE_PATH; ?>/?view=resources" enctype="multipart/form-data" class="space-y-3">
            <?php echo csrfInput(); ?>
            <input type="hidden" name="action" value="save_icon_set">

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Set Name</label>
                <input type="text" name="set_name" required placeholder="e.g. Core UI Line Icons" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Attach Icon Zip File OR External Link</label>
                <input type="file" name="iconset_file" accept=".zip,.svg,.tar" class="w-full text-xs text-slate-400 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:bg-slate-800 file:text-cyan-400 mb-2">
                <input type="text" name="url_download" placeholder="Or paste external URL: https://..." class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono">
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                <button type="button" onclick="document.getElementById('icon-set-modal').classList.add('hidden')" class="px-3 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-medium">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-500 text-white text-xs font-bold">Create Set</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Add Icon -->
<div id="icon-modal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 max-w-md w-full shadow-2xl space-y-4">
        <h3 class="text-lg font-bold text-white">Add Icon with Semantic Meaning</h3>
        <form method="POST" action="<?php echo BASE_PATH; ?>/?view=resources" enctype="multipart/form-data" class="space-y-3">
            <?php echo csrfInput(); ?>
            <input type="hidden" name="action" value="save_icon">
            <input type="hidden" name="icon_set_id" id="modal-icon-set-id" value="">

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Icon Name</label>
                <input type="text" name="name" required placeholder="e.g. search-magnifier" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Upload SVG File</label>
                <input type="file" name="icon_svg" accept=".svg" class="w-full text-xs text-slate-400 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:bg-slate-800 file:text-cyan-400">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Semantic Meaning for AI (Crucial Context)</label>
                <textarea name="semantic_meaning" rows="2" required placeholder="e.g. Use for Search filters only; do not use for zoom or document inspection." class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                <button type="button" onclick="document.getElementById('icon-modal').classList.add('hidden')" class="px-3 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-medium">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-500 text-white text-xs font-bold">Save Icon</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleTemplateSource(type) {
    if (type === 'file') {
        document.getElementById('template-file-field').classList.remove('hidden');
        document.getElementById('template-link-field').classList.add('hidden');
        document.getElementById('template-url-input').required = false;
    } else {
        document.getElementById('template-file-field').classList.add('hidden');
        document.getElementById('template-link-field').classList.remove('hidden');
    }
}

function openAddIconModal(setId) {
    document.getElementById('modal-icon-set-id').value = setId;
    document.getElementById('icon-modal').classList.remove('hidden');
}
</script>

<?php include __DIR__ . '/footer.php'; ?>
