<?php
$app_slug = 'house-rules';
$page_title = 'API & MCP Documentation - House Rules';
require_once __DIR__ . '/header.php';
?>

<main class="flex-grow">
    <section class="px-6 py-16 md:py-24 max-w-5xl mx-auto space-y-12">
        <div class="space-y-4">
            <span class="inline-block bg-brand-orange text-white text-xs font-black uppercase tracking-widest px-3 py-1">REST API &amp; Model Context Protocol (MCP)</span>
            <h2 class="font-display font-black text-4xl md:text-6xl tracking-tighter uppercase leading-none">
                API &amp; MCP Docs
            </h2>
            <p class="text-lg text-gray-700 font-medium max-w-3xl">
                House Rules exposes both a workspace-scoped RESTful JSON API (<code class="bg-gray-200 px-2 py-0.5 text-sm">/house-rules/api/v1/</code>) and a JSON-RPC 2.0 MCP server (<code class="bg-gray-200 px-2 py-0.5 text-sm">/house-rules/api/mcp.php</code>) so AI agents and pipelines can query live brand context on demand.
            </p>
        </div>

        <div class="bg-brand-dark text-brand-light p-6 md:p-8 messy-border space-y-3">
            <h3 class="font-display font-black text-xl uppercase text-brand-orange">Authentication &amp; Workspace Scoping</h3>
            <ul class="space-y-2 text-sm text-gray-300 list-disc list-inside">
                <li><strong>Per-User API Key:</strong> Every House Rules user receives a unique <code class="text-white">hr_sk_...</code> key in <em>Workspace &amp; Settings</em>.</li>
                <li><strong>Headers:</strong> Pass <code class="text-white">Authorization: Bearer &lt;api_key&gt;</code> (or <code class="text-white">X-API-Key</code>) and optional <code class="text-white">X-Workspace-Id: &lt;id&gt;</code> to select a workspace you belong to.</li>
                <li><strong>Web Session Isolation:</strong> Browser sessions use <code class="text-white">house_rules_session</code> scoped strictly to <code class="text-white">/house-rules/</code>.</li>
            </ul>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white p-6 messy-border space-y-2">
                <h4 class="font-display font-black uppercase text-brand-orange">MCP Server (JSON-RPC 2.0)</h4>
                <code class="block text-xs bg-gray-100 p-2">POST https://scovell.xyz/house-rules/api/mcp.php</code>
                <p class="text-xs text-gray-600">Supports <code class="bg-gray-100 px-1">initialize</code>, <code class="bg-gray-100 px-1">tools/list</code>, and <code class="bg-gray-100 px-1">tools/call</code> for querying workspace-scoped brand primers, colors, pairings, logos, typography, distinctive assets, and Tone of Voice.</p>
            </div>
            <div class="bg-white p-6 messy-border space-y-2">
                <h4 class="font-display font-black uppercase text-brand-orange">REST API v1</h4>
                <code class="block text-xs bg-gray-100 p-2">GET https://scovell.xyz/house-rules/api/v1/brands</code>
                <code class="block text-xs bg-gray-100 p-2">GET https://scovell.xyz/house-rules/api/v1/brand/{uuid}/context</code>
                <p class="text-xs text-gray-600">Fetch workspace brand catalogs, full machine-readable brand guidelines JSON, color pairings, and compiled system prompts.</p>
            </div>
        </div>

        <div class="bg-white p-6 messy-border-alt space-y-3">
            <h3 class="font-display font-black text-xl uppercase">MCP Client Config Snippet</h3>
            <pre class="bg-brand-dark text-green-300 text-xs p-4 overflow-x-auto"><code>{
  "mcpServers": {
    "house-rules": {
      "url": "https://scovell.xyz/house-rules/api/mcp.php",
      "headers": {
        "Authorization": "Bearer YOUR_HOUSE_RULES_API_KEY",
        "X-Workspace-Id": "1"
      }
    }
  }
}</code></pre>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>
