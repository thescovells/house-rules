<?php
$app_slug = 'house-rules';
$page_title = 'About House Rules';
require_once __DIR__ . '/header.php';
?>

<main class="flex-grow">
    <section class="px-6 py-16 md:py-24 max-w-5xl mx-auto space-y-16">
        <div class="space-y-4">
            <span class="inline-block bg-brand-orange text-white text-xs font-black uppercase tracking-widest px-3 py-1">Unscrapable Insights &middot; AI-First Brand Ops</span>
            <h2 class="font-display font-black text-4xl md:text-6xl tracking-tighter uppercase leading-none">
                Brand books shouldn&rsquo;t be <span class="text-brand-orange">dead PDFs.</span>
            </h2>
            <p class="text-xl text-gray-700 font-medium max-w-3xl">
                House Rules turns static brand guidelines into structured, workspace-isolated, machine-readable brand context—complete with Romaniuk Distinctive Asset grids, color pairing rules, Tone of Voice guardrails, an interactive Prompt Builder, REST API, and a native MCP server.
            </p>
        </div>

        <!-- The Unscrapable Insight -->
        <div class="bg-brand-dark text-brand-light p-8 md:p-10 messy-border space-y-4">
            <h3 class="text-xs font-black uppercase tracking-[0.2em] text-brand-orange">The Unscrapable Insight</h3>
            <p class="text-2xl md:text-3xl font-display font-bold leading-snug">
                &ldquo;Companies spend six figures crafting a 120-page brand book PDF, then every human and AI tool ignores it and produces generic slop. Brand guidelines only work when they are structured, queryable, and piped directly into the tools where copy and visuals get made.&rdquo;
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="bg-white p-6 messy-border space-y-3">
                <div class="text-brand-orange font-display font-black text-4xl">01</div>
                <h4 class="font-display font-bold text-xl uppercase">Structured Visual Identity &amp; Pairings</h4>
                <p class="text-gray-700 text-sm leading-relaxed">
                    Store exact hex/RGB palettes, WCAG-safe background/headline/body color pairings, logos (light/dark/symbol with clear-space rules), and typography tokens ready for both designers and code generators.
                </p>
            </div>

            <div class="bg-white p-6 messy-border-alt space-y-3">
                <div class="text-brand-orange font-display font-black text-4xl">02</div>
                <h4 class="font-display font-bold text-xl uppercase">Romaniuk Distinctive Assets Grid</h4>
                <p class="text-gray-700 text-sm leading-relaxed">
                    Plot brand assets by Fame vs. Uniqueness (Jenni Romaniuk&rsquo;s Distinctive Asset Grid) and tag each asset as Capitalize, Maintain, Invest, or Avoid so teams protect what truly makes a brand recognizable.
                </p>
            </div>

            <div class="bg-white p-6 messy-border space-y-3">
                <div class="text-brand-orange font-display font-black text-4xl">03</div>
                <h4 class="font-display font-bold text-xl uppercase">Prompt Builder &amp; Gemini PDF Ingest</h4>
                <p class="text-gray-700 text-sm leading-relaxed">
                    Assemble copy-ready AI system prompts combining Tone of Voice Do/Don&rsquo;ts, competitor red lines, and visual rules—or upload an existing brand guideline PDF/document to extract structured rules via Gemini.
                </p>
            </div>

            <div class="bg-white p-6 messy-border-alt space-y-3">
                <div class="text-brand-orange font-display font-black text-4xl">04</div>
                <h4 class="font-display font-bold text-xl uppercase">Multi-Tenant Workspaces &amp; MCP Server</h4>
                <p class="text-gray-700 text-sm leading-relaxed">
                    Isolate client and agency brands inside invite-code workspaces and connect Claude, Cursor, Antigravity, or custom agents directly to <code class="bg-gray-100 px-1.5 py-0.5 text-xs">/house-rules/api/mcp.php</code> or <code class="bg-gray-100 px-1.5 py-0.5 text-xs">/house-rules/api/v1/</code> using per-user Bearer API keys.
                </p>
            </div>
        </div>

        <div class="pt-4 flex flex-wrap gap-4">
            <a href="/house-rules/" class="bg-brand-dark text-brand-light px-8 py-4 font-bold text-sm uppercase tracking-widest messy-border hover:bg-brand-orange transition-colors">
                Launch House Rules &rarr;
            </a>
            <a href="/house-rules/manual.php" class="bg-white text-brand-dark px-8 py-4 font-bold text-sm uppercase tracking-widest messy-border-alt hover:bg-gray-100 transition-colors">
                Read User Manual
            </a>
            <a href="https://github.com/thescovells/house-rules" target="_blank" rel="noopener noreferrer" class="bg-white text-brand-dark px-8 py-4 font-bold text-sm uppercase tracking-widest border-2 border-brand-dark hover:bg-brand-dark hover:text-white transition-colors">
                View Source on GitHub
            </a>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>
