<?php
/**
 * House Rules - Tone of Voice (ToV) Guidelines View
 * Supports rich Personality Pillars (Title + Paragraph Description)
 */

$pageTitle = 'Tone of Voice (ToV) & Copywriting Rules';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($_POST['house_rules_csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_copy_guidelines') {
        $pillarTitles = $_POST['pillar_title'] ?? [];
        $pillarDescs = $_POST['pillar_description'] ?? [];
        $pillars = [];

        for ($i = 0; $i < count($pillarTitles); $i++) {
            $t = trim($pillarTitles[$i] ?? '');
            $d = trim($pillarDescs[$i] ?? '');
            if (!empty($t)) {
                $pillars[] = [
                    'title' => $t,
                    'description' => $d
                ];
            }
        }

        BrandModel::saveCopyGuidelines($activeBrandId, [
            'tov_pillars' => $pillars,
            'tov_do_markdown' => trim($_POST['tov_do_markdown'] ?? ''),
            'tov_dont_markdown' => trim($_POST['tov_dont_markdown'] ?? ''),
            'sample_copy_markdown' => trim($_POST['sample_copy_markdown'] ?? '')
        ]);

        setFlash('success', 'Tone of Voice guidelines and personality pillars updated!');
        header("Location: " . BASE_PATH . "/?view=tone-of-voice");
        exit;
    }
}

$copy = BrandModel::getCopyGuidelines($activeBrandId);
$rawPillars = $copy['tov_pillars'] ?? [];

// Normalize pillars into array of objects {title, description}
$pillars = [];
foreach ($rawPillars as $p) {
    if (is_array($p)) {
        $pillars[] = [
            'title' => $p['title'] ?? 'Pillar',
            'description' => $p['description'] ?? ''
        ];
    } elseif (is_string($p)) {
        $pillars[] = [
            'title' => $p,
            'description' => 'Core tonal trait defining how the brand communicates and connects with audiences.'
        ];
    }
}

include __DIR__ . '/header.php';
?>

<div class="space-y-8">

    <!-- Top Section: Personality Pillars (Title + Paragraph) -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-800 pb-4">
            <div>
                <div class="flex items-center space-x-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-cyan-400"></span>
                    <h2 class="text-xl font-bold text-white">Personality Pillars & Tonal Architecture</h2>
                </div>
                <p class="text-xs text-slate-400 mt-0.5">Foundational emotional traits, behavioral expectations, and narrative posture.</p>
            </div>
            <button onclick="document.getElementById('edit-copy-modal').classList.remove('hidden')" class="px-4 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-md shadow-cyan-500/20">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                Edit Pillars & Copy Rules
            </button>
        </div>

        <!-- Pillar Cards Grid -->
        <?php if (!empty($pillars)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php foreach ($pillars as $idx => $pillar): ?>
                    <div class="p-5 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-2">
                        <div class="flex items-center space-x-2">
                            <span class="w-6 h-6 rounded-lg bg-cyan-950 text-cyan-400 border border-cyan-800 flex items-center justify-center font-mono font-bold text-xs">
                                0<?php echo $idx + 1; ?>
                            </span>
                            <h3 class="text-sm font-bold text-white"><?php echo e($pillar['title']); ?></h3>
                        </div>
                        <p class="text-xs text-slate-300 leading-relaxed pl-8">
                            <?php echo e($pillar['description']); ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="p-6 text-center bg-slate-950/40 rounded-2xl border border-slate-800 text-xs text-slate-500">
                No personality pillars defined. Click "Edit Pillars & Copy Rules" above to add your first pillar.
            </div>
        <?php endif; ?>
    </div>

    <!-- Dos & Don'ts Comparison Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        
        <!-- Do's Card -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-4">
            <div class="flex items-center space-x-2 border-b border-slate-800 pb-3">
                <span class="w-3 h-3 rounded-full bg-emerald-400 shadow shadow-emerald-400"></span>
                <h3 class="text-base font-bold text-white">Tone of Voice: Do's (Mimic & Emphasize)</h3>
            </div>
            <div class="p-4 rounded-2xl bg-slate-950/70 border border-slate-800/80 text-xs text-slate-300 leading-relaxed font-sans prose prose-invert max-w-none">
                <?php echo renderMarkdown($copy['tov_do_markdown'] ?? 'No Do rules defined.'); ?>
            </div>
        </div>

        <!-- Don'ts Card -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div class="flex items-center space-x-2">
                    <span class="w-3 h-3 rounded-full bg-rose-400 shadow shadow-rose-400"></span>
                    <h3 class="text-base font-bold text-white">Tone of Voice: Don'ts (Banned & Competitor Words)</h3>
                </div>
                <span class="text-[10px] px-2 py-0.5 rounded bg-rose-950 text-rose-300 border border-rose-800 font-mono">Anti-Patterns</span>
            </div>
            <div class="p-4 rounded-2xl bg-rose-950/15 border border-rose-900/40 text-xs text-slate-300 leading-relaxed font-sans prose prose-invert max-w-none">
                <?php echo renderMarkdown($copy['tov_dont_markdown'] ?? 'No Don\'t rules defined.'); ?>
            </div>
        </div>

    </div>

    <!-- Benchmark Copy Samples -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-4">
        <div class="flex items-center space-x-2 border-b border-slate-800 pb-3">
            <span class="w-2.5 h-2.5 rounded-full bg-indigo-400"></span>
            <h3 class="text-base font-bold text-white">Benchmark Sample Copy (Golden Exemplar)</h3>
        </div>
        <div class="p-5 rounded-2xl bg-slate-950/70 border border-slate-800 text-xs text-slate-300 leading-relaxed font-sans prose prose-invert max-w-none">
            <?php echo renderMarkdown($copy['sample_copy_markdown'] ?? 'No sample copy provided.'); ?>
        </div>
    </div>

</div>

<!-- Modal: Edit Copy Guidelines & Pillars -->
<div id="edit-copy-modal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 max-w-3xl w-full shadow-2xl space-y-6 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
            <h3 class="text-lg font-bold text-white">Edit Tone of Voice & Personality Pillars</h3>
            <button onclick="document.getElementById('edit-copy-modal').classList.add('hidden')" class="text-slate-400 hover:text-white text-lg">&times;</button>
        </div>

        <form method="POST" action="<?php echo BASE_PATH; ?>/?view=tone-of-voice" class="space-y-6">
            <?php echo csrfInput(); ?>
            <input type="hidden" name="action" value="save_copy_guidelines">

            <!-- Personality Pillars Editor -->
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider">Personality Pillars (Title + Paragraph Description)</label>
                    <button type="button" onclick="addPillarField()" class="text-xs text-cyan-400 hover:underline font-bold">+ Add Pillar</button>
                </div>
                
                <div id="pillars-container" class="space-y-3">
                    <?php if (!empty($pillars)): ?>
                        <?php foreach ($pillars as $idx => $pillar): ?>
                            <div class="p-3.5 bg-slate-950 rounded-2xl border border-slate-800 space-y-2 pillar-row">
                                <div class="flex items-center justify-between">
                                    <input type="text" name="pillar_title[]" value="<?php echo e($pillar['title']); ?>" required placeholder="Pillar Title (e.g. Architectural Authority)" class="w-full px-3 py-1.5 rounded-xl bg-slate-900 border border-slate-800 text-white text-xs font-bold focus:ring-1 focus:ring-cyan-500">
                                    <button type="button" onclick="this.closest('.pillar-row').remove()" class="text-slate-500 hover:text-rose-400 ml-2 text-sm font-bold">&times;</button>
                                </div>
                                <textarea name="pillar_description[]" rows="2" placeholder="Paragraph description explaining what this pillar means and how creators should write..." class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 text-xs focus:ring-1 focus:ring-cyan-500"><?php echo e($pillar['description']); ?></textarea>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="p-3.5 bg-slate-950 rounded-2xl border border-slate-800 space-y-2 pillar-row">
                            <div class="flex items-center justify-between">
                                <input type="text" name="pillar_title[]" required placeholder="Pillar Title (e.g. Architectural Authority)" class="w-full px-3 py-1.5 rounded-xl bg-slate-900 border border-slate-800 text-white text-xs font-bold">
                                <button type="button" onclick="this.closest('.pillar-row').remove()" class="text-slate-500 hover:text-rose-400 ml-2 text-sm font-bold">&times;</button>
                            </div>
                            <textarea name="pillar_description[]" rows="2" placeholder="Paragraph description explaining what this pillar means and how creators should write..." class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 text-xs"></textarea>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Dos & Don'ts -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">Tone of Voice: Do's (Markdown)</label>
                    <textarea name="tov_do_markdown" rows="6" placeholder="### Tone of Voice Do's&#10;- Lead with verified metrics..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono focus:ring-2 focus:ring-cyan-500 focus:outline-none leading-relaxed"><?php echo e($copy['tov_do_markdown'] ?? ''); ?></textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">Tone of Voice: Don'ts & Competitor Jargon (Markdown)</label>
                    <textarea name="tov_dont_markdown" rows="6" placeholder="### Tone of Voice Don'ts&#10;- Banned words: 'Revolutionary'..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono focus:ring-2 focus:ring-cyan-500 focus:outline-none leading-relaxed"><?php echo e($copy['tov_dont_markdown'] ?? ''); ?></textarea>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">Benchmark Copy Sample (Markdown)</label>
                <textarea name="sample_copy_markdown" rows="3" placeholder="Example paragraph demonstrating ideal brand copy..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono focus:ring-2 focus:ring-cyan-500 focus:outline-none leading-relaxed"><?php echo e($copy['sample_copy_markdown'] ?? ''); ?></textarea>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-slate-800">
                <button type="button" onclick="document.getElementById('edit-copy-modal').classList.add('hidden')" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">Cancel</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white text-xs font-bold shadow-lg shadow-cyan-500/20">Save ToV Rules</button>
            </div>
        </form>
    </div>
</div>

<script>
function addPillarField() {
    const container = document.getElementById('pillars-container');
    const div = document.createElement('div');
    div.className = 'p-3.5 bg-slate-950 rounded-2xl border border-slate-800 space-y-2 pillar-row';
    div.innerHTML = `
        <div class="flex items-center justify-between">
            <input type="text" name="pillar_title[]" required placeholder="Pillar Title (e.g. Radical Clarity)" class="w-full px-3 py-1.5 rounded-xl bg-slate-900 border border-slate-800 text-white text-xs font-bold focus:ring-1 focus:ring-cyan-500">
            <button type="button" onclick="this.closest('.pillar-row').remove()" class="text-slate-500 hover:text-rose-400 ml-2 text-sm font-bold">&times;</button>
        </div>
        <textarea name="pillar_description[]" rows="2" placeholder="Paragraph description explaining what this pillar means..." class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 text-xs focus:ring-1 focus:ring-cyan-500"></textarea>
    `;
    container.appendChild(div);
}
</script>

<?php include __DIR__ . '/footer.php'; ?>
