<?php
/**
 * House Rules - Brand Dashboard & System Primer
 */

$pageTitle = ($currentBrand ? $currentBrand['name'] : 'Brand') . ' Overview';

// Handle Brand Primer Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_primer') {
    if (verifyCsrfToken($_POST['house_rules_csrf_token'] ?? '') && $activeBrandId > 0) {
        $name = trim($_POST['name'] ?? '');
        $tagline = trim($_POST['tagline'] ?? '');
        $type = $_POST['type'] ?? 'client';
        $primer = $_POST['system_prompt_primer'] ?? '';
        $watchouts = $_POST['competitor_watchouts'] ?? '';

        BrandModel::updateBrand($activeBrandId, [
            'name' => $name,
            'tagline' => $tagline,
            'type' => $type,
            'system_prompt_primer' => $primer,
            'competitor_watchouts' => $watchouts
        ], $activeWorkspaceId);

        setFlash('success', 'Brand primer and competitor red lines updated!');
        header("Location: " . BASE_PATH . "/?view=dashboard");
        exit;
    }
}

$colors = $activeBrandId > 0 ? BrandModel::getColors($activeBrandId) : [];
$typography = $activeBrandId > 0 ? BrandModel::getTypography($activeBrandId) : [];
$distinctive = $activeBrandId > 0 ? BrandModel::getDistinctiveAssets($activeBrandId) : [];
$logos = $activeBrandId > 0 ? BrandModel::getLogos($activeBrandId) : [];

include __DIR__ . '/header.php';
?>

<!-- Top Brand Header Card -->
<div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-2xl relative overflow-hidden">
    <div class="absolute top-0 right-0 w-96 h-96 bg-gradient-to-bl from-cyan-500/10 via-indigo-500/5 to-transparent pointer-events-none rounded-full blur-3xl"></div>
    
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
        <div>
            <div class="flex items-center space-x-3 mb-2">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider <?php echo ($currentBrand['type'] ?? '') === 'agency' ? 'bg-indigo-950 text-indigo-300 border border-indigo-800' : 'bg-cyan-950 text-cyan-300 border border-cyan-800'; ?>">
                    <?php echo ucfirst($currentBrand['type'] ?? 'Client'); ?> Profile
                </span>
                <span class="text-xs font-mono text-slate-500">ID: #<?php echo $currentBrand['id'] ?? 1; ?></span>
            </div>
            <h2 class="text-3xl md:text-4xl font-extrabold text-white tracking-tight">
                <?php echo e($currentBrand['name'] ?? 'Brand Guidelines'); ?>
            </h2>
            <?php if (!empty($currentBrand['tagline'])): ?>
                <p class="text-slate-400 text-sm mt-1 font-medium"><?php echo e($currentBrand['tagline']); ?></p>
            <?php endif; ?>
        </div>

        <!-- Quick Machine Interface Links -->
        <div class="flex flex-wrap gap-2">
            <a href="<?php echo BASE_PATH; ?>/api/v1/brand/<?php echo $currentBrand['uuid']; ?>/context?task=full" target="_blank" class="px-3.5 py-2 rounded-xl bg-slate-950/80 hover:bg-slate-800 border border-slate-800 text-xs font-mono text-cyan-400 transition flex items-center gap-1.5 shadow-sm">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" /></svg>
                <span>/api/v1/brand/<?php echo substr($currentBrand['uuid'], 0, 8); ?>.../context</span>
            </a>
            <a href="<?php echo BASE_PATH; ?>/api/v1/brand/<?php echo $currentBrand['uuid']; ?>/prompt?task=full&format=raw" target="_blank" class="px-3.5 py-2 rounded-xl bg-slate-950/80 hover:bg-slate-800 border border-slate-800 text-xs font-mono text-indigo-400 transition flex items-center gap-1.5 shadow-sm">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                <span>Raw Markdown Prompt</span>
            </a>
        </div>
    </div>

    <!-- Quick Stats Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-8 pt-6 border-t border-slate-800/80 text-xs">
        <div class="p-3.5 rounded-2xl bg-slate-950/60 border border-slate-800/80">
            <span class="text-slate-500 block mb-1">Color Palette</span>
            <span class="text-lg font-bold text-white"><?php echo count($colors); ?> Swatches</span>
        </div>
        <div class="p-3.5 rounded-2xl bg-slate-950/60 border border-slate-800/80">
            <span class="text-slate-500 block mb-1">Typography Stack</span>
            <span class="text-lg font-bold text-white"><?php echo count($typography); ?> Typefaces</span>
        </div>
        <div class="p-3.5 rounded-2xl bg-slate-950/60 border border-slate-800/80">
            <span class="text-slate-500 block mb-1">Distinctive Assets</span>
            <span class="text-lg font-bold text-white"><?php echo count($distinctive); ?> Assets</span>
        </div>
        <div class="p-3.5 rounded-2xl bg-slate-950/60 border border-slate-800/80">
            <span class="text-slate-500 block mb-1">Logos & Marks</span>
            <span class="text-lg font-bold text-white"><?php echo count($logos); ?> Variations</span>
        </div>
    </div>
</div>

<!-- Primer & Competitor Guardrails Editor / Viewer -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

    <!-- System Prompt Primer Card -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-7 shadow-xl space-y-4 flex flex-col justify-between">
        <div class="space-y-3">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div class="flex items-center space-x-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-cyan-400 shadow shadow-cyan-400"></span>
                    <h3 class="text-base font-bold text-white">System Prompt Primer</h3>
                </div>
                <span class="text-[11px] font-mono text-slate-500">Injects at top of LLM Prompts</span>
            </div>
            <p class="text-xs text-slate-400">
                The foundational identity, persona, and behavioral instructions injected whenever an AI generates copy or assets for this brand.
            </p>
            <div class="p-4 rounded-2xl bg-slate-950/70 border border-slate-800/80 text-xs text-slate-300 leading-relaxed font-sans prose prose-invert max-w-none">
                <?php echo renderMarkdown($currentBrand['system_prompt_primer'] ?? 'No primer configured yet.'); ?>
            </div>
        </div>

        <button onclick="document.getElementById('edit-primer-modal').classList.remove('hidden')" class="mt-4 w-full py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold border border-slate-700 transition flex items-center justify-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
            Edit Brand Primer & Competitor Watchouts
        </button>
    </div>

    <!-- Competitor Red Lines Card -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-7 shadow-xl space-y-4 flex flex-col justify-between">
        <div class="space-y-3">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div class="flex items-center space-x-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-400 shadow shadow-rose-400"></span>
                    <h3 class="text-base font-bold text-white">Competitor Red Lines (Anti-Brand Guardrails)</h3>
                </div>
                <span class="text-[11px] font-mono text-rose-400 bg-rose-950/80 px-2 py-0.5 rounded border border-rose-800">Strict Constraints</span>
            </div>
            <p class="text-xs text-slate-400">
                Explicit constraints defining "what we are not" and "what competitors own" to prevent AI hallucination toward generic or competitor-aligned outputs.
            </p>
            <div class="p-4 rounded-2xl bg-rose-950/15 border border-rose-900/40 text-xs text-slate-300 leading-relaxed font-sans prose prose-invert max-w-none">
                <?php echo renderMarkdown($currentBrand['competitor_watchouts'] ?? 'No competitor red lines defined.'); ?>
            </div>
        </div>

        <div class="p-3 bg-slate-950/50 rounded-xl border border-slate-800 text-[11px] text-slate-400 flex items-center gap-2">
            <svg class="w-4 h-4 text-cyan-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            <span>Automatically concatenated into all prompt builder templates and machine API context payloads.</span>
        </div>
    </div>

</div>

<!-- Modal: Edit Brand Primer & Competitor Watchouts -->
<div id="edit-primer-modal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 max-w-2xl w-full shadow-2xl space-y-6 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
            <h3 class="text-lg font-bold text-white">Edit Brand Primer & Anti-Brand Guardrails</h3>
            <button onclick="document.getElementById('edit-primer-modal').classList.add('hidden')" class="text-slate-400 hover:text-white text-lg">&times;</button>
        </div>

        <form method="POST" action="<?php echo BASE_PATH; ?>/?view=dashboard" class="space-y-4">
            <?php echo csrfInput(); ?>
            <input type="hidden" name="action" value="update_primer">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">Brand Name</label>
                    <input type="text" name="name" value="<?php echo e($currentBrand['name'] ?? ''); ?>" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs focus:ring-2 focus:ring-cyan-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">Type</label>
                    <select name="type" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs focus:ring-2 focus:ring-cyan-500 focus:outline-none">
                        <option value="client" <?php echo ($currentBrand['type'] ?? '') === 'client' ? 'selected' : ''; ?>>Client</option>
                        <option value="agency" <?php echo ($currentBrand['type'] ?? '') === 'agency' ? 'selected' : ''; ?>>Agency</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">Tagline</label>
                <input type="text" name="tagline" value="<?php echo e($currentBrand['tagline'] ?? ''); ?>" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs focus:ring-2 focus:ring-cyan-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">System Prompt Primer (Markdown)</label>
                <textarea name="system_prompt_primer" rows="5" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono focus:ring-2 focus:ring-cyan-500 focus:outline-none leading-relaxed"><?php echo e($currentBrand['system_prompt_primer'] ?? ''); ?></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">Competitor Watchouts / Anti-Brand Red Lines (Markdown)</label>
                <textarea name="competitor_watchouts" rows="4" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono focus:ring-2 focus:ring-cyan-500 focus:outline-none leading-relaxed"><?php echo e($currentBrand['competitor_watchouts'] ?? ''); ?></textarea>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-slate-800">
                <button type="button" onclick="document.getElementById('edit-primer-modal').classList.add('hidden')" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">Cancel</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white text-xs font-bold shadow-lg shadow-cyan-500/20">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
