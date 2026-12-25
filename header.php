<?php
/**
 * House Rules - App-Specific Header
 * Used on public documentation pages (about.php, manual.php, api.php).
 */
$app_slug = 'house-rules';
require_once __DIR__ . '/../components/head.php';
require_once __DIR__ . '/../components/brand-bar.php';
?>

<!-- App Specific Header -->
<header class="p-6 md:px-12 flex justify-between items-center bg-brand-dark border-b-4 border-brand-orange text-brand-light">
    <a href="/house-rules/" class="group flex items-center gap-4">
        <div class="w-12 h-12 bg-brand-orange text-brand-dark flex items-center justify-center font-display font-black text-lg transition-transform group-hover:-rotate-6 border-2 border-brand-light shadow-[4px_4px_0px_#fcfbf9]">
            HR
        </div>
        <div>
            <h1 class="font-display font-black text-2xl uppercase tracking-tighter leading-none text-white">House Rules</h1>
            <p class="text-[10px] font-bold uppercase tracking-widest text-gray-400 mt-1">AI-First Brand Guidelines &amp; MCP Platform</p>
        </div>
    </a>

    <nav class="hidden md:flex items-center gap-6 font-bold uppercase tracking-widest text-xs">
        <a href="/house-rules/" class="hover:text-brand-orange transition-colors">Open App</a>
        <a href="/house-rules/manual.php" class="hover:text-brand-orange transition-colors">Manual</a>
        <a href="/house-rules/about.php" class="hover:text-brand-orange transition-colors">About</a>
        <a href="/house-rules/api.php" class="hover:text-brand-orange transition-colors">API &amp; MCP</a>
    </nav>

    <!-- Mobile Menu Button -->
    <div class="md:hidden">
        <button id="app-menu-toggle" class="text-white font-black uppercase tracking-widest text-xs border-2 border-white/30 px-3 py-1.5 hover:border-brand-orange transition-colors">
            Menu
        </button>
    </div>
</header>

<!-- App Mobile Menu Overlay -->
<div id="app-mobile-menu" class="fixed inset-0 bg-brand-dark/95 z-[100] transform translate-x-full transition-transform duration-300 ease-in-out md:hidden flex flex-col text-white">
    <div class="p-6 flex justify-between items-center border-b border-white/10">
        <div class="font-display font-black text-2xl uppercase tracking-tighter">
            House Rules
        </div>
        <button id="app-menu-close" class="text-gray-400 font-black uppercase text-xs">
            [ Close ]
        </button>
    </div>

    <div class="flex-grow flex flex-col justify-center items-center gap-8 p-12 text-center">
        <a href="/house-rules/" class="font-display font-black text-3xl uppercase tracking-tighter hover:text-brand-orange transition-colors">Open App</a>
        <a href="/house-rules/manual.php" class="font-display font-black text-3xl uppercase tracking-tighter hover:text-brand-orange transition-colors">Manual</a>
        <a href="/house-rules/about.php" class="font-display font-black text-3xl uppercase tracking-tighter hover:text-brand-orange transition-colors">About</a>
        <a href="/house-rules/api.php" class="font-display font-black text-3xl uppercase tracking-tighter hover:text-brand-orange transition-colors">API &amp; MCP</a>

        <div class="mt-8 pt-8 border-t border-white/10 w-full flex flex-col gap-4">
            <a href="/" class="text-xs font-bold uppercase tracking-widest text-gray-400 hover:text-white">Back to TheScovells</a>
            <a href="/tools-database/" class="text-xs font-bold uppercase tracking-widest text-gray-400 hover:text-white">All Tools</a>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const toggle = document.getElementById('app-menu-toggle');
        const close = document.getElementById('app-menu-close');
        const menu = document.getElementById('app-mobile-menu');

        if (toggle && close && menu) {
            toggle.addEventListener('click', () => menu.classList.remove('translate-x-full'));
            close.addEventListener('click', () => menu.classList.add('translate-x-full'));
            menu.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', () => menu.classList.add('translate-x-full'));
            });
        }
    });
</script>
