<?php
/**
 * House Rules - Sidebar Template
 */

$navItems = [
    [
        'view' => 'dashboard',
        'label' => 'Overview & Primer',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />'
    ],
    [
        'view' => 'visual-identity',
        'label' => 'Visual Identity',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" />'
    ],
    [
        'view' => 'distinctive-assets',
        'label' => 'Distinctive Assets (Grid)',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />'
    ],
    [
        'view' => 'tone-of-voice',
        'label' => 'Tone of Voice (ToV)',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />'
    ],
    [
        'view' => 'visual-guidelines',
        'label' => 'Visual Guidelines',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />'
    ],
    [
        'view' => 'resources',
        'label' => 'Resources & Exemplars',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />'
    ],
    [
        'view' => 'prompt-builder',
        'label' => 'Prompt Builder',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />',
        'badge' => 'Human AI'
    ],
    [
        'view' => 'ingest',
        'label' => 'AI Ingest & Staging',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />',
        'badge' => 'Pipeline'
    ],
    [
        'view' => 'mcp',
        'label' => 'MCP Agent Server',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />',
        'badge' => 'MCP Protocol'
    ],
    [
        'view' => 'settings',
        'label' => 'Workspace & Settings',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />'
    ]
];
?>
<aside class="w-64 bg-slate-950 border-r border-slate-800/80 flex flex-col justify-between flex-shrink-0 z-30 select-none">
    <div>
        <!-- Brand Header / Logo -->
        <div class="h-16 px-6 border-b border-slate-800/80 flex items-center space-x-3">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-cyan-500 to-indigo-600 flex items-center justify-center font-black text-sm text-white shadow-lg shadow-cyan-500/20">
                HR
            </div>
            <div>
                <a href="<?php echo BASE_PATH; ?>/" class="font-extrabold text-base tracking-tight text-white flex items-center gap-1.5">
                    <span>House Rules</span>
                    <span class="text-[10px] px-1.5 py-0.5 rounded font-mono font-bold bg-cyan-950 text-cyan-400 border border-cyan-800">AI</span>
                </a>
                <p class="text-[10px] text-slate-500 font-mono">scovell.xyz/house-rules</p>
            </div>
        </div>

        <!-- Navigation Links -->
        <nav class="p-3 space-y-1">
            <?php foreach ($navItems as $item):
                $isActive = ($currentRoute === $item['view'] || ($item['view'] === 'mcp' && $currentRoute === 'mcp-docs'));
            ?>
                <a href="<?php echo BASE_PATH; ?>/?view=<?php echo $item['view']; ?>" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-semibold transition group <?php echo $isActive ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-900/80'; ?>">
                    <div class="flex items-center space-x-3">
                        <svg class="w-4 h-4 <?php echo $isActive ? 'text-cyan-400' : 'text-slate-500 group-hover:text-slate-300'; ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <?php echo $item['icon']; ?>
                        </svg>
                        <span><?php echo e($item['label']); ?></span>
                    </div>
                    <?php if (!empty($item['badge'])): ?>
                        <span class="text-[10px] px-1.5 py-0.5 rounded font-mono bg-slate-800 text-slate-400 group-hover:text-slate-300">
                            <?php echo e($item['badge']); ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <!-- Agent & MCP Quick Descriptor Footer -->
    <div class="p-4 border-t border-slate-800/80 bg-slate-950/40">
        <a href="<?php echo BASE_PATH; ?>/?view=mcp" class="block p-3 rounded-xl bg-slate-900/60 hover:bg-slate-900 border border-slate-800 text-xs space-y-2 transition group">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-300 group-hover:text-cyan-400 transition">MCP Server Hub</span>
                <span class="w-2 h-2 rounded-full bg-emerald-400 shadow-sm shadow-emerald-400"></span>
            </div>
            <p class="text-[10px] text-slate-500 leading-tight">Connect Claude Desktop, Cursor &amp; Antigravity agents.</p>
            <span class="text-[10px] font-mono text-cyan-400 group-hover:underline block truncate">
                View Integration Docs &rarr;
            </span>
        </a>
    </div>
</aside>
