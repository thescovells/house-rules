<?php
/**
 * Brandy - Distinctive Asset Grid (Jenni Romaniuk Matrix)
 */

$pageTitle = 'Distinctive Asset Grid (Romaniuk Matrix)';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($_POST['house_rules_csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_asset') {
        BrandModel::saveDistinctiveAsset([
            'id' => !empty($_POST['id']) ? (int)$_POST['id'] : null,
            'brand_id' => $activeBrandId,
            'name' => trim($_POST['name'] ?? 'Asset'),
            'type' => $_POST['type'] ?? 'visual',
            'fame_score' => (int)($_POST['fame_score'] ?? 50),
            'uniqueness_score' => (int)($_POST['uniqueness_score'] ?? 50),
            'strategy_tag' => $_POST['strategy_tag'] ?? null,
            'url_embed' => trim($_POST['url_embed'] ?? ''),
            'url_download' => trim($_POST['url_download'] ?? ''),
            'usage_rules' => trim($_POST['usage_rules'] ?? '')
        ]);
        setFlash('success', 'Distinctive asset updated!');
        header("Location: " . BASE_PATH . "/?view=distinctive-assets");
        exit;
    }

    if ($action === 'delete_asset') {
        $id = (int)$_POST['id'];
        BrandModel::deleteDistinctiveAsset($id, $activeBrandId);
        setFlash('success', 'Distinctive asset removed.');
        header("Location: " . BASE_PATH . "/?view=distinctive-assets");
        exit;
    }
}

$assets = BrandModel::getDistinctiveAssets($activeBrandId);

include __DIR__ . '/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
    
    <!-- Left Column: Interactive 2x2 Romaniuk Matrix -->
    <div class="lg:col-span-5 space-y-6">
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-4">
            <div class="border-b border-slate-800 pb-3">
                <div class="flex items-center space-x-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-cyan-400 shadow shadow-cyan-400"></span>
                    <h2 class="text-lg font-bold text-white">Distinctive Asset Matrix</h2>
                </div>
                <p class="text-xs text-slate-400 mt-1">
                    Based on Professor Jenni Romaniuk's Ehrenberg-Bass methodology. Assets plotted by <strong>Fame</strong> (% audience recognition) vs <strong>Uniqueness</strong> (% exclusive attribution).
                </p>
            </div>

            <!-- Dynamic Chart Container -->
            <div id="romaniuk-chart-root"></div>
        </div>

        <!-- Strategy Quadrant Legend -->
        <div class="grid grid-cols-2 gap-3 text-xs">
            <div class="p-3.5 rounded-2xl bg-emerald-950/40 border border-emerald-900/60">
                <span class="font-bold text-emerald-400 uppercase text-[10px] tracking-wider block mb-1">Capitalize</span>
                <p class="text-slate-400 text-[11px]">High Fame + High Uniqueness. Anchor in every ad to trigger brand memory.</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-amber-950/40 border border-amber-900/60">
                <span class="font-bold text-amber-400 uppercase text-[10px] tracking-wider block mb-1">Maintain</span>
                <p class="text-slate-400 text-[11px]">High Fame + Low Uniqueness. Shared category cues; defend & pair with unique cues.</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-cyan-950/40 border border-cyan-900/60">
                <span class="font-bold text-cyan-400 uppercase text-[10px] tracking-wider block mb-1">Invest</span>
                <p class="text-slate-400 text-[11px]">Low Fame + High Uniqueness. High growth potential; build fame through repetition.</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-slate-900 border border-slate-800">
                <span class="font-bold text-slate-400 uppercase text-[10px] tracking-wider block mb-1">Ignore / Retire</span>
                <p class="text-slate-400 text-[11px]">Low Fame + Low Uniqueness. Wasteful to support in media campaigns.</p>
            </div>
        </div>
    </div>

    <!-- Right Column: Asset Inventory & Management -->
    <div class="lg:col-span-7 space-y-6">
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-800 pb-4">
                <div>
                    <h2 class="text-xl font-bold text-white">Distinctive Brand Assets</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Shapes, taglines, audio mnemonics, and visual characters.</p>
                </div>
                <button onclick="openAssetModal()" class="px-4 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-md shadow-cyan-500/20">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                    Add Distinctive Asset
                </button>
            </div>

            <!-- Assets List -->
            <div class="space-y-4">
                <?php foreach ($assets as $asset): 
                    $badgeStyle = 'bg-slate-800 text-slate-300';
                    if ($asset['strategy_tag'] === 'capitalize') $badgeStyle = 'bg-emerald-950 text-emerald-300 border border-emerald-800';
                    if ($asset['strategy_tag'] === 'maintain') $badgeStyle = 'bg-amber-950 text-amber-300 border border-amber-800';
                    if ($asset['strategy_tag'] === 'invest') $badgeStyle = 'bg-cyan-950 text-cyan-300 border border-cyan-800';
                ?>
                    <div class="p-5 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-3">
                        <div class="flex items-start justify-between">
                            <div class="space-y-1">
                                <div class="flex items-center space-x-2">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider <?php echo $badgeStyle; ?>">
                                        <?php echo e($asset['strategy_tag']); ?>
                                    </span>
                                    <span class="text-xs font-mono text-slate-400 capitalize">[<?php echo e($asset['type']); ?>]</span>
                                </div>
                                <h3 class="text-base font-bold text-white"><?php echo e($asset['name']); ?></h3>
                            </div>

                            <div class="flex items-center gap-4">
                                <div class="text-right text-xs">
                                    <div class="text-slate-400">Fame: <strong class="text-cyan-400"><?php echo $asset['fame_score']; ?></strong>%</div>
                                    <div class="text-slate-400">Uniqueness: <strong class="text-emerald-400"><?php echo $asset['uniqueness_score']; ?></strong>%</div>
                                </div>
                                <form method="POST" onsubmit="return confirm('Delete this asset?');">
                                    <?php echo csrfInput(); ?>
                                    <input type="hidden" name="action" value="delete_asset">
                                    <input type="hidden" name="id" value="<?php echo $asset['id']; ?>">
                                    <button type="submit" class="text-slate-500 hover:text-rose-400 text-xs font-bold">&times;</button>
                                </form>
                            </div>
                        </div>

                        <?php if (!empty($asset['usage_rules'])): ?>
                            <div class="p-3 bg-slate-900/80 rounded-xl border border-slate-800/80 text-xs text-slate-300 leading-relaxed font-sans">
                                <?php echo renderMarkdown($asset['usage_rules']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

</div>

<!-- Modal: Add Distinctive Asset -->
<div id="asset-modal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 max-w-md w-full shadow-2xl space-y-4">
        <h3 class="text-lg font-bold text-white">Add Distinctive Asset</h3>
        <form method="POST" action="<?php echo BASE_PATH; ?>/?view=distinctive-assets" class="space-y-3">
            <?php echo csrfInput(); ?>
            <input type="hidden" name="action" value="save_asset">

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Asset Name</label>
                <input type="text" name="name" required placeholder="e.g. The Hex Pulse Sound Mark" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Asset Type</label>
                    <select name="type" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
                        <option value="visual">Visual</option>
                        <option value="shape">Shape</option>
                        <option value="tagline">Tagline</option>
                        <option value="audio">Audio</option>
                        <option value="character">Character</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Strategy Tag</label>
                    <select name="strategy_tag" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
                        <option value="capitalize">Capitalize (High/High)</option>
                        <option value="invest">Invest (Low Fame/High Unique)</option>
                        <option value="maintain">Maintain (High Fame/Low Unique)</option>
                        <option value="ignore">Ignore / Low Priority</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Fame Score (1-100)</label>
                    <input type="number" name="fame_score" min="1" max="100" value="70" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Uniqueness (1-100)</label>
                    <input type="number" name="uniqueness_score" min="1" max="100" value="80" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Usage & Deployment Rules (Markdown)</label>
                <textarea name="usage_rules" rows="3" placeholder="e.g. Always pair with the primary logo mark in first 3 seconds of video." class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                <button type="button" onclick="document.getElementById('asset-modal').classList.add('hidden')" class="px-3 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-medium">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 text-white text-xs font-bold">Save Asset</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAssetModal() {
    document.getElementById('asset-modal').classList.remove('hidden');
}

document.addEventListener('DOMContentLoaded', () => {
    const assetData = <?php echo json_encode($assets); ?>;
    new RomaniukGrid('romaniuk-chart-root', assetData);
});
</script>

<?php include __DIR__ . '/footer.php'; ?>
