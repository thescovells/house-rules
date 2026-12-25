<?php
/**
 * House Rules - Interactive Prompt Builder for Human Creators
 */

$pageTitle = 'Human Prompt Builder';

include __DIR__ . '/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
    
    <!-- Left Configuration Column -->
    <div class="lg:col-span-5 space-y-6">
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
            <div class="border-b border-slate-800 pb-4">
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-cyan-500 to-indigo-600 flex items-center justify-center text-white shadow-md shadow-cyan-500/20">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-white">Prompt Synthesizer</h2>
                        <p class="text-xs text-slate-400">Generate context-injected prompts for ChatGPT, Claude, and Gemini.</p>
                    </div>
                </div>
            </div>

            <!-- Task Selector -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider">Select Task Preset</label>
                <select id="prompt-task-select" class="w-full px-4 py-3 rounded-2xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-semibold focus:ring-2 focus:ring-cyan-500 focus:outline-none cursor-pointer">
                    <option value="copywriting">Writing Long-Form Copy & Blog Posts</option>
                    <option value="ad_copy">Drafting High-Impact Ad Creatives</option>
                    <option value="ui_design">Building Web UI & Tailwind Components</option>
                    <option value="image_gen">Generating Images (Midjourney / Imagen / DALL-E)</option>
                    <option value="strategy">Pitch Decks & Brand Positioning Strategy</option>
                    <option value="full">Full Master Brand Dossier (All Rules)</option>
                </select>
            </div>

            <!-- User Task Instructions -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider">Your Specific Task Goal (Optional)</label>
                <textarea id="prompt-instructions" rows="4" placeholder="e.g. Write a 300-word product launch email for our enterprise customers announcing real-time latency diagnostics." class="w-full px-4 py-3 rounded-2xl bg-slate-950 border border-slate-800 text-slate-200 text-xs focus:ring-2 focus:ring-cyan-500 focus:outline-none leading-relaxed"></textarea>
            </div>

            <!-- Context Inclusions Checklist -->
            <div class="p-4 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-2 text-xs">
                <span class="font-bold text-slate-300 uppercase text-[10px] tracking-wider block mb-2">Automated Inclusions</span>
                <div class="flex items-center space-x-2 text-emerald-400">
                    <span>✓</span>
                    <span class="text-slate-300">System Primer & Core Persona</span>
                </div>
                <div class="flex items-center space-x-2 text-rose-400">
                    <span>✓</span>
                    <span class="text-slate-300">Competitor Red Lines & Banned Words</span>
                </div>
                <div class="flex items-center space-x-2 text-cyan-400">
                    <span>✓</span>
                    <span class="text-slate-300">Filtered Identity, ToV & Visual Assets</span>
                </div>
            </div>

            <!-- Machine Endpoint Quick Copy -->
            <div class="pt-4 border-t border-slate-800/80">
                <span class="text-[11px] font-bold text-slate-400 block mb-1">Direct LLM API / MCP URL:</span>
                <div class="p-2.5 rounded-xl bg-slate-950 border border-slate-800 flex items-center justify-between text-xs font-mono">
                    <span class="text-cyan-400 truncate"><?php echo BASE_PATH; ?>/api/v1/brand/<?php echo substr($currentBrand['uuid'] ?? 'uuid', 0, 8); ?>.../prompt</span>
                    <button onclick="HouseRulesApp.copyToClipboard(window.location.origin + '<?php echo BASE_PATH; ?>/api/v1/brand/<?php echo $currentBrand['uuid'] ?? ''; ?>/prompt?task=full', this)" class="text-slate-400 hover:text-white ml-2 text-[11px]">Copy</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Live Preview & Action Column -->
    <div class="lg:col-span-7 space-y-6">
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-4 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4">
                    <div class="flex items-center space-x-3">
                        <h2 class="text-base font-bold text-white">Compiled Prompt Context</h2>
                        <span id="prompt-char-count" class="text-[11px] font-mono text-slate-400">0 chars</span>
                        <span id="prompt-token-estimate" class="text-[11px] font-mono text-cyan-400 bg-cyan-950/80 px-2 py-0.5 rounded border border-cyan-800">~0 tokens</span>
                    </div>

                    <button id="prompt-copy-btn" class="px-5 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white text-xs font-bold shadow-lg shadow-cyan-500/20 transition flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3" /></svg>
                        <span>Copy Prompt</span>
                    </button>
                </div>

                <!-- Output Textarea -->
                <textarea id="prompt-output-preview" readonly rows="22" class="w-full p-4 rounded-2xl bg-slate-950/90 border border-slate-800 text-slate-200 text-xs font-mono leading-relaxed focus:outline-none select-all resize-none shadow-inner"></textarea>
            </div>

            <!-- Helpful Shortcuts Footer -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-slate-800/80 text-xs">
                <span class="text-slate-400">Ready to paste directly into ChatGPT, Claude, or Cursor System Prompts.</span>
                <div class="flex items-center gap-2">
                    <a href="https://chat.openai.com/" target="_blank" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-medium transition">
                        Open ChatGPT &rarr;
                    </a>
                    <a href="https://claude.ai/" target="_blank" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-medium transition">
                        Open Claude &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    new PromptBuilder({
        brandUuid: '<?php echo $currentBrand['uuid'] ?? ''; ?>',
        brandId: <?php echo $currentBrand['id'] ?? 1; ?>,
        apiBase: '<?php echo BASE_PATH; ?>/api/v1',
        apiKey: '<?php echo e($currentUser['api_key'] ?? ''); ?>',
        workspaceId: <?php echo (int)($activeWorkspaceId ?? 1); ?>
    });
});
</script>

<?php include __DIR__ . '/footer.php'; ?>
