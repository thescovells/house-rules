<?php
/**
 * House Rules - Multi-Agent AI Ingestion & Staging Area
 */

$pageTitle = 'Agentic Ingestion & Staging';

require_once __DIR__ . '/../includes/GeminiService.php';

$gemini = new GeminiService(null, null, $activeWorkspaceId);

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($_POST['house_rules_csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    // 1. Upload Brand Collateral & Trigger Ingestion
    if ($action === 'upload_collateral') {
        if (isset($_FILES['brand_file']) && $_FILES['brand_file']['error'] === UPLOAD_ERR_OK) {
            $upload = handleFileUpload($_FILES['brand_file'], ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'txt', 'json', 'md']);
            if ($upload['success']) {
                $jobId = BrandModel::createIngestionJob(
                    $activeBrandId,
                    $upload['filename'],
                    $upload['path'],
                    $upload['extension']
                );

                // Run extraction pipeline
                $result = $gemini->processIngestionJob($jobId);
                if ($result['success']) {
                    setFlash('success', "Extraction complete! {$result['items_staged']} items populated in Staging Area for review.");
                } else {
                    setFlash('error', "Extraction failed: " . ($result['error'] ?? 'Unknown error'));
                }
            } else {
                setFlash('error', $upload['error']);
            }
        } else {
            setFlash('error', 'Please select a valid file to upload.');
        }
        header("Location: " . BASE_PATH . "/?view=ingest");
        exit;
    }

    // 2. Commit a single staged item to live DB
    if ($action === 'commit_item') {
        $itemId = (int)$_POST['item_id'];
        if (BrandModel::commitStagingItem($itemId, $activeBrandId, $activeWorkspaceId)) {
            setFlash('success', 'Candidate approved and committed to live database!');
        } else {
            setFlash('error', 'Failed to commit item.');
        }
        header("Location: " . BASE_PATH . "/?view=ingest");
        exit;
    }

    // 3. Reject a staged item
    if ($action === 'reject_item') {
        $itemId = (int)$_POST['item_id'];
        BrandModel::updateStagingItemStatus($itemId, 'rejected', $activeBrandId);
        setFlash('success', 'Candidate item rejected.');
        header("Location: " . BASE_PATH . "/?view=ingest");
        exit;
    }

    // 4. Approve & Commit All Pending Items
    if ($action === 'commit_all') {
        $pending = BrandModel::getStagingItems($activeBrandId, 'pending');
        $count = 0;
        foreach ($pending as $item) {
            if (BrandModel::commitStagingItem((int)$item['id'], $activeBrandId, $activeWorkspaceId)) {
                $count++;
            }
        }
        setFlash('success', "Successfully approved and committed {$count} items to the live database!");
        header("Location: " . BASE_PATH . "/?view=ingest");
        exit;
    }
}

$stagingItems = BrandModel::getStagingItems($activeBrandId);
$pendingItems = array_filter($stagingItems, fn($i) => $i['status'] === 'pending');
$recentJobs = BrandModel::getRecentJobs($activeBrandId, 5);

include __DIR__ . '/header.php';
?>

<div class="space-y-8">

    <!-- Upload Hero Card -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 border-b border-slate-800 pb-6">
            <div>
                <div class="flex items-center space-x-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-cyan-400"></span>
                    <h2 class="text-xl font-bold text-white">Agentic Multi-Agent Ingestion Pipeline</h2>
                </div>
                <p class="text-xs text-slate-400 mt-1 max-w-2xl leading-relaxed">
                    Upload unstructured brand collateral (PDF brand books, ad copy docs, visual guidelines). Specialized Gemini agents (Document Parser, Visual Analyst, Copywriter, Strategist) will extract rules into the staging area below for your review.
                </p>
            </div>

            <!-- Agent Architecture Status -->
            <div class="flex items-center gap-2">
                <span class="px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 text-[11px] font-mono text-cyan-400 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    Gemini 4-Agent Orchestration
                </span>
            </div>
        </div>

        <!-- Upload Form -->
        <form method="POST" action="<?php echo BASE_PATH; ?>/?view=ingest" enctype="multipart/form-data" class="space-y-4">
            <?php echo csrfInput(); ?>
            <input type="hidden" name="action" value="upload_collateral">

            <div class="border-2 border-dashed border-slate-800 hover:border-cyan-500/50 rounded-2xl p-8 text-center bg-slate-950/50 transition cursor-pointer relative group">
                <input type="file" name="brand_file" required accept=".pdf,.png,.jpg,.jpeg,.webp,.txt,.json,.md" class="absolute inset-0 opacity-0 cursor-pointer w-full h-full" onchange="document.getElementById('file-chosen-text').innerText = this.files[0] ? this.files[0].name : 'Click to select file'">
                
                <div class="space-y-2 pointer-events-none">
                    <div class="w-12 h-12 rounded-2xl bg-slate-900 border border-slate-800 flex items-center justify-center mx-auto text-cyan-400 group-hover:scale-110 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" /></svg>
                    </div>
                    <div class="text-xs font-bold text-white" id="file-chosen-text">Drop PDF Brand Book, Slides, or Copy Docs Here</div>
                    <p class="text-[11px] text-slate-500">Supports PDF, PNG, JPG, JSON, Markdown (Max 25MB)</p>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white text-xs font-bold shadow-lg shadow-cyan-500/20 transition flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" /></svg>
                    <span>Extract with Multi-Agent Pipeline</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Staging Area (Human-in-the-Loop Review) -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-800 pb-4">
            <div>
                <div class="flex items-center space-x-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                    <h2 class="text-xl font-bold text-white">Staging Area (Review & Approve)</h2>
                </div>
                <p class="text-xs text-slate-400 mt-0.5">
                    Extracted items reside safely in staging until approved. Review confidence scores and approve to push to live MySQL database.
                </p>
            </div>

            <?php if (!empty($pendingItems)): ?>
                <form method="POST">
                    <?php echo csrfInput(); ?>
                    <input type="hidden" name="action" value="commit_all">
                    <button type="submit" onclick="return confirm('Approve and commit all pending items to live database?');" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-bold transition flex items-center gap-1.5 shadow-md shadow-emerald-500/20">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                        Approve All (<?php echo count($pendingItems); ?>)
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <?php if (!empty($stagingItems)): ?>
            <div class="space-y-4">
                <?php foreach ($stagingItems as $item): 
                    $data = $item['extracted_data'];
                    $isPending = ($item['status'] === 'pending');
                    $isCommitted = ($item['status'] === 'committed');
                ?>
                    <div class="p-5 rounded-2xl border <?php echo $isPending ? 'bg-slate-950/80 border-slate-800' : ($isCommitted ? 'bg-emerald-950/10 border-emerald-900/40 opacity-75' : 'bg-slate-950/40 border-slate-900 opacity-50'); ?> space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-800/60 pb-2">
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-slate-900 border border-slate-800 text-cyan-400 font-mono">
                                    <?php echo e($item['category']); ?>
                                </span>
                                <span class="text-xs text-slate-400 font-mono">Confidence: <strong class="text-emerald-400"><?php echo $item['confidence_score']; ?>%</strong></span>
                                <span class="text-[11px] text-slate-500">From: <?php echo e($item['filename'] ?? 'Collateral'); ?></span>
                            </div>

                            <div class="flex items-center gap-2">
                                <?php if ($isPending): ?>
                                    <form method="POST">
                                        <?php echo csrfInput(); ?>
                                        <input type="hidden" name="action" value="commit_item">
                                        <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                        <button type="submit" class="px-3 py-1 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-bold transition">
                                            Approve & Commit
                                        </button>
                                    </form>
                                    <form method="POST">
                                        <?php echo csrfInput(); ?>
                                        <input type="hidden" name="action" value="reject_item">
                                        <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                        <button type="submit" class="px-3 py-1 rounded-lg bg-slate-800 hover:bg-rose-950 hover:text-rose-400 text-slate-400 text-xs transition">
                                            Reject
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono uppercase <?php echo $isCommitted ? 'text-emerald-400 bg-emerald-950/60' : 'text-slate-500 bg-slate-900'; ?>">
                                        Status: <?php echo e($item['status']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Staged Data Content Preview -->
                        <div class="p-3 bg-slate-900/60 rounded-xl border border-slate-800/60 text-xs font-mono text-slate-300 overflow-x-auto">
                            <?php if ($item['category'] === 'color'): ?>
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg border border-slate-700" style="background-color: <?php echo e($data['hex'] ?? '#000'); ?>;"></div>
                                    <div>
                                        <strong class="text-white"><?php echo e($data['name'] ?? ''); ?></strong> &bull; Hex: <span class="text-cyan-400"><?php echo e($data['hex'] ?? ''); ?></span> &bull; Domain: <?php echo e($data['usage_domain'] ?? 'any'); ?>
                                        <p class="text-[11px] text-slate-400 font-sans mt-0.5"><?php echo e($data['ratio_guidelines_markdown'] ?? ''); ?></p>
                                    </div>
                                </div>
                            <?php elseif ($item['category'] === 'typography'): ?>
                                <div>
                                    <strong class="text-white"><?php echo e($data['font_family'] ?? ''); ?></strong> (<?php echo e($data['role'] ?? 'primary'); ?>) &bull; Weights: <?php echo e($data['weights'] ?? ''); ?>
                                    <p class="text-[11px] text-slate-400 font-sans mt-0.5"><?php echo e($data['usage_markdown'] ?? ''); ?></p>
                                </div>
                            <?php else: ?>
                                <pre class="text-[11px] leading-relaxed"><?php echo e(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)); ?></pre>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="p-8 text-center bg-slate-950/40 rounded-2xl border border-slate-800/80 text-xs text-slate-500">
                Staging area is currently empty. Upload brand collateral above to trigger multi-agent extraction.
            </div>
        <?php endif; ?>
    </div>

    <!-- Recent Ingestion Jobs -->
    <?php if (!empty($recentJobs)): ?>
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-4">
            <h3 class="text-base font-bold text-white">Recent Ingestion Jobs</h3>
            <div class="divide-y divide-slate-800 text-xs">
                <?php foreach ($recentJobs as $job): ?>
                    <div class="py-3 flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <span class="font-mono text-slate-300"><?php echo e($job['filename']); ?></span>
                            <span class="text-[10px] text-slate-500 font-mono"><?php echo e($job['created_at']); ?></span>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono uppercase <?php echo $job['status'] === 'completed' ? 'bg-emerald-950 text-emerald-400 border border-emerald-800' : 'bg-slate-800 text-slate-400'; ?>">
                            <?php echo e($job['status']); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

</div>

<?php include __DIR__ . '/footer.php'; ?>
