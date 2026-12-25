<?php
$app_slug = 'house-rules';
$page_title = 'User Manual - House Rules';
require_once __DIR__ . '/header.php';
?>

<main class="flex-grow">
    <section class="px-6 py-16 md:py-24 max-w-5xl mx-auto space-y-12">
        <div class="space-y-4">
            <span class="inline-block bg-brand-dark text-brand-orange text-xs font-black uppercase tracking-widest px-3 py-1">User &amp; Agent Playbook</span>
            <h2 class="font-display font-black text-4xl md:text-6xl tracking-tighter uppercase leading-none">
                User Manual
            </h2>
            <p class="text-xl text-gray-700 font-medium max-w-3xl">
                How to structure your brand guidelines in House Rules, invite teammates to isolated workspaces, ingest existing brand books with Gemini, build AI prompts, and connect MCP agents.
            </p>
        </div>

        <div class="bg-white p-8 messy-border space-y-4">
            <div class="flex items-center gap-4">
                <span class="bg-brand-orange text-white font-display font-black text-xl px-3 py-1">01</span>
                <h3 class="font-display font-black text-2xl uppercase">Sign In &amp; Set Up Your Workspace</h3>
            </div>
            <ul class="space-y-2.5 text-gray-700 text-sm leading-relaxed list-disc list-inside">
                <li><strong>Magic Link + 6-Digit Passcode:</strong> Visit <a href="/house-rules/" class="text-brand-orange underline font-semibold">/house-rules/</a> and enter your email. Every new user automatically receives a private personal workspace (as Owner) with a starter brand profile.</li>
                <li><strong>Team Collaboration:</strong> Share your workspace invite code (e.g., <code class="bg-gray-100 px-1.5 py-0.5 text-xs">HR-XXXXXXXX</code>) from <em>Workspace &amp; Settings</em> or click <strong>+ WS</strong> in the top bar to create or join another team&rsquo;s workspace.</li>
            </ul>
        </div>

        <div class="bg-white p-8 messy-border-alt space-y-4">
            <div class="flex items-center gap-4">
                <span class="bg-brand-dark text-brand-orange font-display font-black text-xl px-3 py-1">02</span>
                <h3 class="font-display font-black text-2xl uppercase">Structure or Ingest Brand Guidelines</h3>
            </div>
            <ul class="space-y-2.5 text-gray-700 text-sm leading-relaxed list-disc list-inside">
                <li><strong>Visual Identity &amp; Pairings:</strong> Add colors with usage domain (<code class="bg-gray-100 px-1">any</code>, <code class="bg-gray-100 px-1">external</code>, <code class="bg-gray-100 px-1">internal_only</code>), define approved background/headline/body pairings, upload SVG/PNG logos, and set typography scales.</li>
                <li><strong>Distinctive Assets Grid:</strong> Score each brand asset on Fame (0&ndash;100) and Uniqueness (0&ndash;100) to map its quadrant strategy.</li>
                <li><strong>AI Ingestion (Optional Gemini Key):</strong> Add a workspace Google AI Studio key in <em>Workspace &amp; Settings</em> to upload brand guideline PDFs or paste raw text and auto-extract structured guidelines.</li>
            </ul>
        </div>

        <div class="bg-white p-8 messy-border space-y-4">
            <div class="flex items-center gap-4">
                <span class="bg-brand-orange text-white font-display font-black text-xl px-3 py-1">03</span>
                <h3 class="font-display font-black text-2xl uppercase">Use Prompt Builder &amp; Connect MCP Agents</h3>
            </div>
            <ul class="space-y-2.5 text-gray-700 text-sm leading-relaxed list-disc list-inside">
                <li><strong>Prompt Builder:</strong> Pick your target output (copy, UI, social, visual brief) to generate a complete, guardrail-enforced system prompt with competitor red lines included.</li>
                <li><strong>MCP Integration:</strong> Copy your personal API key from <em>Workspace &amp; Settings</em> and connect any MCP-compatible AI client to <code class="bg-gray-100 px-1.5 py-0.5 text-xs">https://scovell.xyz/house-rules/api/mcp.php</code> with <code class="bg-gray-100 px-1.5 py-0.5 text-xs">Authorization: Bearer &lt;your-key&gt;</code> and <code class="bg-gray-100 px-1.5 py-0.5 text-xs">X-Workspace-Id: &lt;id&gt;</code>.</li>
            </ul>
        </div>

        <div class="pt-4 flex flex-wrap gap-4">
            <a href="/house-rules/" class="bg-brand-dark text-brand-light px-8 py-4 font-bold text-sm uppercase tracking-widest messy-border hover:bg-brand-orange transition-colors">
                Open House Rules &rarr;
            </a>
            <a href="/house-rules/api.php" class="bg-white text-brand-dark px-8 py-4 font-bold text-sm uppercase tracking-widest messy-border-alt hover:bg-gray-100 transition-colors">
                API &amp; MCP Docs
            </a>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>
