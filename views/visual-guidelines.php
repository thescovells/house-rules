<?php
/**
 * Brandy - Visual Guidelines & Art Direction
 */

$pageTitle = 'Visual Guidelines & Art Direction';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($_POST['house_rules_csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_visual_guidelines') {
        $existing = BrandModel::getVisualGuidelines($activeBrandId);
        $imgDo = $existing['imagery_exemplars_do'] ?? [];
        $imgDont = $existing['imagery_exemplars_dont'] ?? [];

        // Check if an exemplar image was uploaded
        if (isset($_FILES['exemplar_image']) && $_FILES['exemplar_image']['error'] === UPLOAD_ERR_OK) {
            $upload = handleFileUpload($_FILES['exemplar_image'], ['jpg', 'jpeg', 'png', 'webp']);
            if ($upload['success']) {
                $targetList = $_POST['exemplar_target'] ?? 'do';
                if ($targetList === 'do') {
                    $imgDo[] = $upload['url'];
                } else {
                    $imgDont[] = $upload['url'];
                }
            }
        }

        BrandModel::saveVisualGuidelines($activeBrandId, [
            'imagery_description' => trim($_POST['imagery_description'] ?? ''),
            'imagery_exemplars_do' => $imgDo,
            'imagery_exemplars_dont' => $imgDont,
            'illustration_description' => trim($_POST['illustration_description'] ?? '')
        ]);

        setFlash('success', 'Visual guidelines saved!');
        header("Location: " . BASE_PATH . "/?view=visual-guidelines");
        exit;
    }

    if ($action === 'remove_exemplar') {
        $existing = BrandModel::getVisualGuidelines($activeBrandId);
        $imgDo = $existing['imagery_exemplars_do'] ?? [];
        $imgDont = $existing['imagery_exemplars_dont'] ?? [];
        $target = $_POST['target'] ?? '';
        $index = (int)$_POST['index'];

        if ($target === 'do' && isset($imgDo[$index])) {
            array_splice($imgDo, $index, 1);
        } elseif ($target === 'dont' && isset($imgDont[$index])) {
            array_splice($imgDont, $index, 1);
        }

        BrandModel::saveVisualGuidelines($activeBrandId, [
            'imagery_description' => $existing['imagery_description'] ?? '',
            'imagery_exemplars_do' => $imgDo,
            'imagery_exemplars_dont' => $imgDont,
            'illustration_description' => $existing['illustration_description'] ?? ''
        ]);

        setFlash('success', 'Exemplar removed.');
        header("Location: " . BASE_PATH . "/?view=visual-guidelines");
        exit;
    }
}

$visual = BrandModel::getVisualGuidelines($activeBrandId);
$imgDo = $visual['imagery_exemplars_do'] ?? [];
$imgDont = $visual['imagery_exemplars_dont'] ?? [];

include __DIR__ . '/header.php';
?>

<div class="space-y-8">

    <!-- Photography Aesthetic Section -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-800 pb-4">
            <div>
                <div class="flex items-center space-x-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-cyan-400"></span>
                    <h2 class="text-xl font-bold text-white">Photography & Imagery Aesthetic</h2>
                </div>
                <p class="text-xs text-slate-400 mt-0.5">Lighting, composition, subject matter, and mood instructions used for image generation prompts.</p>
            </div>
            <button onclick="document.getElementById('edit-visual-modal').classList.remove('hidden')" class="px-4 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-md shadow-cyan-500/20">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                Edit Visual Rules
            </button>
        </div>

        <div class="p-5 rounded-2xl bg-slate-950/70 border border-slate-800 text-xs text-slate-300 leading-relaxed font-sans prose prose-invert max-w-none">
            <?php echo renderMarkdown($visual['imagery_description'] ?? 'No imagery guidelines defined.'); ?>
        </div>
    </div>

    <!-- Visual Exemplars (Do's vs Don'ts) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        
        <!-- Imagery Do's -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div class="flex items-center space-x-2">
                    <span class="w-3 h-3 rounded-full bg-emerald-400 shadow shadow-emerald-400"></span>
                    <h3 class="text-base font-bold text-white">Imagery Do's (Best Practice Exemplars)</h3>
                </div>
                <button onclick="openUploadExemplar('do')" class="text-xs text-cyan-400 hover:underline">+ Add Exemplar</button>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                <?php if (!empty($imgDo)): ?>
                    <?php foreach ($imgDo as $idx => $url): ?>
                        <div class="relative group rounded-xl overflow-hidden border border-slate-800 aspect-video bg-slate-950">
                            <img src="<?php echo e($url); ?>" alt="Exemplar Do" class="w-full h-full object-cover" onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22><text y=%2250%22 font-size=%2212%22 fill=%22%2364748b%22>Image</text></svg>'">
                            <form method="POST" class="absolute top-1 right-1 opacity-0 group-hover:opacity-100 transition">
                                <?php echo csrfInput(); ?>
                                <input type="hidden" name="action" value="remove_exemplar">
                                <input type="hidden" name="target" value="do">
                                <input type="hidden" name="index" value="<?php echo $idx; ?>">
                                <button type="submit" class="w-6 h-6 rounded-full bg-slate-950/80 text-rose-400 hover:bg-rose-950 flex items-center justify-center text-xs font-bold">&times;</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="col-span-full text-xs text-slate-500 italic">No Do exemplars added yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Imagery Don'ts -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div class="flex items-center space-x-2">
                    <span class="w-3 h-3 rounded-full bg-rose-400 shadow shadow-rose-400"></span>
                    <h3 class="text-base font-bold text-white">Imagery Don'ts (Anti-Patterns / Avoid)</h3>
                </div>
                <button onclick="openUploadExemplar('dont')" class="text-xs text-rose-400 hover:underline">+ Add Anti-Exemplar</button>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                <?php if (!empty($imgDont)): ?>
                    <?php foreach ($imgDont as $idx => $url): ?>
                        <div class="relative group rounded-xl overflow-hidden border border-rose-900/50 aspect-video bg-slate-950">
                            <img src="<?php echo e($url); ?>" alt="Exemplar Don't" class="w-full h-full object-cover grayscale contrast-125" onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22><text y=%2250%22 font-size=%2212%22 fill=%22%2364748b%22>Image</text></svg>'">
                            <form method="POST" class="absolute top-1 right-1 opacity-0 group-hover:opacity-100 transition">
                                <?php echo csrfInput(); ?>
                                <input type="hidden" name="action" value="remove_exemplar">
                                <input type="hidden" name="target" value="dont">
                                <input type="hidden" name="index" value="<?php echo $idx; ?>">
                                <button type="submit" class="w-6 h-6 rounded-full bg-slate-950/80 text-rose-400 hover:bg-rose-950 flex items-center justify-center text-xs font-bold">&times;</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="col-span-full text-xs text-slate-500 italic">No Don't exemplars added yet.</p>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Illustration Style Section -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-4">
        <div class="flex items-center space-x-2 border-b border-slate-800 pb-3">
            <span class="w-2.5 h-2.5 rounded-full bg-indigo-400"></span>
            <h3 class="text-base font-bold text-white">Illustration & Graphic Elements Style</h3>
        </div>
        <div class="p-5 rounded-2xl bg-slate-950/70 border border-slate-800 text-xs text-slate-300 leading-relaxed font-sans prose prose-invert max-w-none">
            <?php echo renderMarkdown($visual['illustration_description'] ?? 'No illustration guidelines defined.'); ?>
        </div>
    </div>

</div>

<!-- Modal: Edit Visual Guidelines -->
<div id="edit-visual-modal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 max-w-2xl w-full shadow-2xl space-y-6 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
            <h3 class="text-lg font-bold text-white">Edit Visual & Photography Rules</h3>
            <button onclick="document.getElementById('edit-visual-modal').classList.add('hidden')" class="text-slate-400 hover:text-white text-lg">&times;</button>
        </div>

        <form method="POST" action="<?php echo BASE_PATH; ?>/?view=visual-guidelines" enctype="multipart/form-data" class="space-y-4">
            <?php echo csrfInput(); ?>
            <input type="hidden" name="action" value="save_visual_guidelines">

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">Photography Aesthetic (Markdown)</label>
                <textarea name="imagery_description" rows="5" placeholder="Visual lighting, camera lens, subjects, and mood..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono focus:ring-2 focus:ring-cyan-500 focus:outline-none leading-relaxed"><?php echo e($visual['imagery_description'] ?? ''); ?></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">Illustration & Graphic Style (Markdown)</label>
                <textarea name="illustration_description" rows="4" placeholder="Vector lines, isometric angles, stroke widths..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono focus:ring-2 focus:ring-cyan-500 focus:outline-none leading-relaxed"><?php echo e($visual['illustration_description'] ?? ''); ?></textarea>
            </div>

            <div class="p-4 bg-slate-950 rounded-2xl border border-slate-800 space-y-3">
                <span class="block text-xs font-bold text-white">Upload New Reference Exemplar</span>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] text-slate-400 mb-1">Exemplar Type</label>
                        <select name="exemplar_target" id="modal-exemplar-target" class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-slate-200 text-xs">
                            <option value="do">Do (Best Practice)</option>
                            <option value="dont">Don't (Anti-Pattern)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-400 mb-1">Image File</label>
                        <input type="file" name="exemplar_image" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-slate-400 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:bg-slate-800 file:text-cyan-400">
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-slate-800">
                <button type="button" onclick="document.getElementById('edit-visual-modal').classList.add('hidden')" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">Cancel</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 text-white text-xs font-bold shadow-lg shadow-cyan-500/20">Save Guidelines</button>
            </div>
        </form>
    </div>
</div>

<script>
function openUploadExemplar(target) {
    document.getElementById('modal-exemplar-target').value = target;
    document.getElementById('edit-visual-modal').classList.remove('hidden');
}
</script>

<?php include __DIR__ . '/footer.php'; ?>
