<?php
/**
 * House Rules - Model Context Protocol (MCP) & Agent API Documentation
 */

$pageTitle = 'MCP Server & Agent Integration Guide';

$mcpEndpoint = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'scovell.xyz') . BASE_PATH . '/api/mcp.php';
$restEndpoint = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'scovell.xyz') . BASE_PATH . '/api/v1';
$userApiKey = $currentUser['api_key'] ?? 'hr_sk_...';

include __DIR__ . '/header.php';
?>

<div class="space-y-8 max-w-6xl">

    <!-- Top Hero Banner -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-10 shadow-2xl relative overflow-hidden space-y-4">
        <div class="absolute top-0 right-0 w-96 h-96 bg-gradient-to-bl from-cyan-500/10 via-indigo-500/10 to-transparent rounded-full blur-3xl pointer-events-none"></div>

        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 relative z-10">
            <div class="space-y-2 max-w-2xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-mono bg-cyan-950/80 text-cyan-400 border border-cyan-800/80">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 shadow-sm shadow-emerald-400"></span>
                    <span>MCP JSON-RPC 2.0 &bull; Spec 2024-11-05</span>
                </div>
                <h1 class="text-2xl md:text-3xl font-extrabold text-white tracking-tight">
                    Model Context Protocol (MCP) Server
                </h1>
                <p class="text-xs md:text-sm text-slate-300 leading-relaxed">
                    House Rules exposes a high-performance **Model Context Protocol (MCP)** server, allowing AI coding assistants (Claude Desktop, Cursor, Google Antigravity, and autonomous agent frameworks) to dynamically query real-time brand constraints, tone of voice pillars, competitor red lines, and visual assets during generation tasks.
                </p>
            </div>

            <!-- Endpoint Quick Copy Badge -->
            <div class="p-4 rounded-2xl bg-slate-950/90 border border-slate-800 space-y-2 flex-shrink-0 lg:w-80">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Server Endpoint URL</span>
                <div class="flex items-center gap-1.5">
                    <input type="text" readonly id="mcp-endpoint-input" value="<?php echo e($mcpEndpoint); ?>" class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-cyan-400 font-mono text-[11px] select-all">
                    <button onclick="HouseRulesApp.copyToClipboard(document.getElementById('mcp-endpoint-input').value, this)" class="px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold transition flex-shrink-0">
                        Copy
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Active User Authentication Card -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-800 pb-4">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-emerald-500 to-cyan-600 flex items-center justify-center font-bold text-white shadow-md shadow-emerald-500/20">
                    🔑
                </div>
                <div>
                    <h2 class="text-base font-bold text-white">Your Authentication Key</h2>
                    <p class="text-xs text-slate-400">Authenticated to <span class="font-mono text-emerald-400"><?php echo e($currentUser['email']); ?></span> &bull; All MCP calls require this key.</p>
                </div>
            </div>
            <a href="<?php echo BASE_PATH; ?>/?view=settings" class="text-xs text-cyan-400 hover:underline">
                Manage in Settings &rarr;
            </a>
        </div>

        <div class="space-y-2">
            <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider">Bearer API Key</label>
            <div class="flex items-center gap-2">
                <input type="text" readonly id="user-apikey-display" value="<?php echo e($userApiKey); ?>" class="w-full px-4 py-3 rounded-2xl bg-slate-950 border border-slate-800 text-cyan-400 text-xs font-mono select-all">
                <button onclick="HouseRulesApp.copyToClipboard(document.getElementById('user-apikey-display').value, this)" class="px-5 py-3 rounded-2xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-bold transition flex-shrink-0">
                    Copy Key
                </button>
            </div>
        </div>
    </div>

    <!-- Quick Client Setup Tabs -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
        <div class="border-b border-slate-800 pb-4">
            <h2 class="text-lg font-bold text-white">1. Client Connection Configurations</h2>
            <p class="text-xs text-slate-400 mt-1">Copy and paste these snippets into your AI tool's configuration file.</p>
        </div>

        <!-- Tab Controls -->
        <div class="flex flex-wrap gap-2 border-b border-slate-800/80 pb-3">
            <button onclick="switchMcpTab('claude')" id="tab-btn-claude" class="px-4 py-2 rounded-xl text-xs font-bold transition bg-cyan-500/10 text-cyan-400 border border-cyan-500/30">
                Claude Desktop
            </button>
            <button onclick="switchMcpTab('cursor')" id="tab-btn-cursor" class="px-4 py-2 rounded-xl text-xs font-bold transition text-slate-400 hover:text-slate-200 hover:bg-slate-800">
                Cursor IDE
            </button>
            <button onclick="switchMcpTab('antigravity')" id="tab-btn-antigravity" class="px-4 py-2 rounded-xl text-xs font-bold transition text-slate-400 hover:text-slate-200 hover:bg-slate-800">
                Google Antigravity
            </button>
            <button onclick="switchMcpTab('python')" id="tab-btn-python" class="px-4 py-2 rounded-xl text-xs font-bold transition text-slate-400 hover:text-slate-200 hover:bg-slate-800">
                Python / LangChain
            </button>
            <button onclick="switchMcpTab('curl')" id="tab-btn-curl" class="px-4 py-2 rounded-xl text-xs font-bold transition text-slate-400 hover:text-slate-200 hover:bg-slate-800">
                cURL / JSON-RPC
            </button>
        </div>

        <!-- Tab 1: Claude Desktop -->
        <div id="tab-pane-claude" class="space-y-3 mcp-tab-pane">
            <div class="flex items-center justify-between text-xs">
                <span class="text-slate-400">Add to <code class="text-slate-300">claude_desktop_config.json</code>:</span>
                <button onclick="HouseRulesApp.copyToClipboard(document.getElementById('code-claude').innerText, this)" class="text-cyan-400 hover:underline font-bold">Copy JSON</button>
            </div>
            <pre id="code-claude" class="p-4 bg-slate-950 rounded-2xl border border-slate-800 text-xs font-mono text-slate-300 leading-relaxed overflow-x-auto">{
  "mcpServers": {
    "house-rules": {
      "url": "<?php echo e($mcpEndpoint); ?>",
      "headers": {
        "Authorization": "Bearer <?php echo e($userApiKey); ?>",
        "X-Workspace-Id": "<?php echo (int)($activeWorkspaceId ?? 1); ?>"
      }
    }
  }
}</pre>
        </div>

        <!-- Tab 2: Cursor IDE -->
        <div id="tab-pane-cursor" class="space-y-3 mcp-tab-pane hidden">
            <div class="flex items-center justify-between text-xs">
                <span class="text-slate-400">Add to Cursor MCP Settings or <code class="text-slate-300">.cursor/mcp.json</code>:</span>
                <button onclick="HouseRulesApp.copyToClipboard(document.getElementById('code-cursor').innerText, this)" class="text-cyan-400 hover:underline font-bold">Copy JSON</button>
            </div>
            <pre id="code-cursor" class="p-4 bg-slate-950 rounded-2xl border border-slate-800 text-xs font-mono text-slate-300 leading-relaxed overflow-x-auto">{
  "mcpServers": {
    "house-rules": {
      "url": "<?php echo e($mcpEndpoint); ?>",
      "headers": {
        "Authorization": "Bearer <?php echo e($userApiKey); ?>",
        "X-Workspace-Id": "<?php echo (int)($activeWorkspaceId ?? 1); ?>"
      }
    }
  }
}</pre>
        </div>

        <!-- Tab 3: Google Antigravity -->
        <div id="tab-pane-antigravity" class="space-y-3 mcp-tab-pane hidden">
            <div class="flex items-center justify-between text-xs">
                <span class="text-slate-400">Add to your project's <code class="text-slate-300">antigravity.json</code> MCP definition:</span>
                <button onclick="HouseRulesApp.copyToClipboard(document.getElementById('code-antigravity').innerText, this)" class="text-cyan-400 hover:underline font-bold">Copy JSON</button>
            </div>
            <pre id="code-antigravity" class="p-4 bg-slate-950 rounded-2xl border border-slate-800 text-xs font-mono text-slate-300 leading-relaxed overflow-x-auto">{
  "servers": {
    "house-rules": {
      "type": "http",
      "url": "<?php echo e($mcpEndpoint); ?>",
      "headers": {
        "Authorization": "Bearer <?php echo e($userApiKey); ?>",
        "X-Workspace-Id": "<?php echo (int)($activeWorkspaceId ?? 1); ?>"
      }
    }
  }
}</pre>
        </div>

        <!-- Tab 4: Python -->
        <div id="tab-pane-python" class="space-y-3 mcp-tab-pane hidden">
            <div class="flex items-center justify-between text-xs">
                <span class="text-slate-400">Query House Rules guidelines in Python:</span>
                <button onclick="HouseRulesApp.copyToClipboard(document.getElementById('code-python').innerText, this)" class="text-cyan-400 hover:underline font-bold">Copy Code</button>
            </div>
            <pre id="code-python" class="p-4 bg-slate-950 rounded-2xl border border-slate-800 text-xs font-mono text-slate-300 leading-relaxed overflow-x-auto">import requests

HOUSE_RULES_MCP_URL = "<?php echo e($mcpEndpoint); ?>"
API_KEY = "<?php echo e($userApiKey); ?>"

payload = {
    "jsonrpc": "2.0",
    "id": 1,
    "method": "tools/call",
    "params": {
        "name": "get_brand_context",
        "arguments": {
            "brand_identifier": "Aether Systems",
            "task": "copywriting",
            "task_instructions": "Write 3 headline variations for the homepage hero."
        }
    }
}

response = requests.post(
    HOUSE_RULES_MCP_URL,
    headers={"Authorization": f"Bearer {API_KEY}", "Content-Type": "application/json"},
    json=payload
)

print(response.json()["result"]["content"][0]["text"])</pre>
        </div>

        <!-- Tab 5: cURL -->
        <div id="tab-pane-curl" class="space-y-3 mcp-tab-pane hidden">
            <div class="flex items-center justify-between text-xs">
                <span class="text-slate-400">Direct JSON-RPC cURL call:</span>
                <button onclick="HouseRulesApp.copyToClipboard(document.getElementById('code-curl').innerText, this)" class="text-cyan-400 hover:underline font-bold">Copy cURL</button>
            </div>
            <pre id="code-curl" class="p-4 bg-slate-950 rounded-2xl border border-slate-800 text-xs font-mono text-slate-300 leading-relaxed overflow-x-auto">curl -X POST "<?php echo e($mcpEndpoint); ?>" \
  -H "Authorization: Bearer <?php echo e($userApiKey); ?>" \
  -H "Content-Type: application/json" \
  -d '{
    "jsonrpc": "2.0",
    "id": 1,
    "method": "tools/call",
    "params": {
      "name": "get_brand_context",
      "arguments": {
        "brand_identifier": "1",
        "task": "full"
      }
    }
  }'</pre>
        </div>
    </div>

    <!-- Available MCP Tools Reference -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
        <div class="border-b border-slate-800 pb-4">
            <h2 class="text-lg font-bold text-white">2. Tools & Capabilities Catalog</h2>
            <p class="text-xs text-slate-400 mt-1">These tools are automatically registered in the LLM's context window upon initialization.</p>
        </div>

        <div class="space-y-6">

            <!-- Tool 1: list_brands -->
            <div class="p-5 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <span class="px-2 py-0.5 rounded bg-cyan-950 text-cyan-400 border border-cyan-800 font-mono text-xs font-bold">tool</span>
                        <h3 class="text-sm font-bold text-white font-mono">list_brands</h3>
                    </div>
                    <span class="text-xs text-slate-500 font-mono">No arguments required</span>
                </div>
                <p class="text-xs text-slate-300 leading-relaxed">
                    Returns a list of all active brand profiles in the system with their UUIDs, display names, taglines, and types (client or agency).
                </p>
                <div class="p-3 bg-slate-900 rounded-xl border border-slate-800 text-[11px] font-mono text-slate-400">
                    <span class="text-slate-500 uppercase block text-[10px] mb-1">Returned Schema</span>
                    [ { "id": 1, "uuid": "...", "name": "Aether Systems", "type": "client", "tagline": "..." } ]
                </div>
            </div>

            <!-- Tool 2: get_brand_context -->
            <div class="p-5 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <span class="px-2 py-0.5 rounded bg-emerald-950 text-emerald-400 border border-emerald-800 font-mono text-xs font-bold">tool</span>
                        <h3 class="text-sm font-bold text-white font-mono">get_brand_context</h3>
                    </div>
                    <span class="text-xs text-emerald-400 font-mono">Primary Prompt Tool</span>
                </div>
                <p class="text-xs text-slate-300 leading-relaxed">
                    Retrieves task-tailored brand constraints, tone of voice pillars with descriptions, anti-brand competitor red lines, color pairings, typography hierarchy, and benchmark exemplars formatted as ready-to-inject markdown.
                </p>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                    <div class="p-3 bg-slate-900 rounded-xl border border-slate-800">
                        <span class="text-slate-500 block text-[10px] uppercase font-mono">brand_identifier</span>
                        <span class="font-mono text-slate-300 text-[11px]">Brand UUID, ID, or Name</span>
                    </div>
                    <div class="p-3 bg-slate-900 rounded-xl border border-slate-800">
                        <span class="text-slate-500 block text-[10px] uppercase font-mono">task</span>
                        <span class="font-mono text-cyan-400 text-[11px]">copywriting | ui_design | image_gen | strategy | full</span>
                    </div>
                    <div class="p-3 bg-slate-900 rounded-xl border border-slate-800">
                        <span class="text-slate-500 block text-[10px] uppercase font-mono">task_instructions</span>
                        <span class="font-mono text-slate-300 text-[11px]">Optional custom directive</span>
                    </div>
                </div>
            </div>

            <!-- Tool 3: get_brand_assets -->
            <div class="p-5 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <span class="px-2 py-0.5 rounded bg-indigo-950 text-indigo-400 border border-indigo-800 font-mono text-xs font-bold">tool</span>
                        <h3 class="text-sm font-bold text-white font-mono">get_brand_assets</h3>
                    </div>
                    <span class="text-xs text-slate-500 font-mono">Asset Query Tool</span>
                </div>
                <p class="text-xs text-slate-300 leading-relaxed">
                    Queries exact logos (SVG/PNG), HEX and RGB colors, typography fonts, distinctive asset fame/uniqueness scores, downloadable templates, and semantic icon sets.
                </p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                    <div class="p-3 bg-slate-900 rounded-xl border border-slate-800">
                        <span class="text-slate-500 block text-[10px] uppercase font-mono">brand_identifier</span>
                        <span class="font-mono text-slate-300 text-[11px]">UUID, ID, or Name</span>
                    </div>
                    <div class="p-3 bg-slate-900 rounded-xl border border-slate-800">
                        <span class="text-slate-500 block text-[10px] uppercase font-mono">asset_type</span>
                        <span class="font-mono text-indigo-400 text-[11px]">all | logo | color | typography | distinctive_asset | icon | template</span>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Live Interactive MCP Tester Sandbox -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
            <div>
                <h2 class="text-lg font-bold text-white">3. Live MCP Tool Tester & Sandbox</h2>
                <p class="text-xs text-slate-400 mt-1">Execute live JSON-RPC calls directly against your server endpoint.</p>
            </div>
            <span class="text-xs px-2.5 py-1 rounded-full bg-emerald-950 text-emerald-400 border border-emerald-800 font-mono">
                Live Test Console
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Select Tool</label>
                <select id="sandbox-tool" onchange="updateSandboxForm()" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
                    <option value="list_brands">list_brands</option>
                    <option value="get_brand_context" selected>get_brand_context</option>
                    <option value="get_brand_assets">get_brand_assets</option>
                </select>
            </div>
            <div id="sandbox-brand-field">
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Brand Identifier</label>
                <input type="text" id="sandbox-brand" value="<?php echo e($currentBrand['uuid'] ?? '1'); ?>" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono">
            </div>
            <div id="sandbox-task-field">
                <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Task Mode</label>
                <select id="sandbox-task" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
                    <option value="copywriting">copywriting</option>
                    <option value="ui_design">ui_design</option>
                    <option value="image_gen">image_gen</option>
                    <option value="strategy">strategy</option>
                    <option value="full" selected>full</option>
                </select>
            </div>
        </div>

        <div class="flex justify-end">
            <button onclick="runLiveMcpTest()" id="btn-run-mcp" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white text-xs font-bold shadow-lg shadow-cyan-500/20 transition flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                Execute Live MCP Call
            </button>
        </div>

        <!-- Output Console -->
        <div class="space-y-2">
            <div class="flex items-center justify-between text-xs">
                <span class="font-mono text-slate-400">Response Payload (JSON-RPC):</span>
                <span id="sandbox-status" class="font-mono text-[11px] text-slate-500">Ready</span>
            </div>
            <pre id="sandbox-response" class="p-4 bg-slate-950 rounded-2xl border border-slate-800 text-xs font-mono text-slate-300 max-h-80 overflow-y-auto leading-relaxed">// Output will display here after execution</pre>
        </div>
    </div>

</div>

<script>
function switchMcpTab(tabId) {
    document.querySelectorAll('.mcp-tab-pane').forEach(el => el.classList.add('hidden'));
    document.getElementById('tab-pane-' + tabId).classList.remove('hidden');

    const tabs = ['claude', 'cursor', 'antigravity', 'python', 'curl'];
    tabs.forEach(t => {
        const btn = document.getElementById('tab-btn-' + t);
        if (t === tabId) {
            btn.className = 'px-4 py-2 rounded-xl text-xs font-bold transition bg-cyan-500/10 text-cyan-400 border border-cyan-500/30';
        } else {
            btn.className = 'px-4 py-2 rounded-xl text-xs font-bold transition text-slate-400 hover:text-slate-200 hover:bg-slate-800';
        }
    });
}

function updateSandboxForm() {
    const tool = document.getElementById('sandbox-tool').value;
    const brandField = document.getElementById('sandbox-brand-field');
    const taskField = document.getElementById('sandbox-task-field');

    if (tool === 'list_brands') {
        brandField.classList.add('hidden');
        taskField.classList.add('hidden');
    } else if (tool === 'get_brand_assets') {
        brandField.classList.remove('hidden');
        taskField.classList.add('hidden');
    } else {
        brandField.classList.remove('hidden');
        taskField.classList.remove('hidden');
    }
}

async function runLiveMcpTest() {
    const tool = document.getElementById('sandbox-tool').value;
    const brand = document.getElementById('sandbox-brand').value;
    const task = document.getElementById('sandbox-task').value;
    const statusEl = document.getElementById('sandbox-status');
    const responseEl = document.getElementById('sandbox-response');
    const btn = document.getElementById('btn-run-mcp');

    statusEl.innerText = 'Calling MCP endpoint...';
    statusEl.className = 'font-mono text-[11px] text-cyan-400';
    btn.disabled = true;

    const payload = {
        jsonrpc: "2.0",
        id: Date.now(),
        method: "tools/call",
        params: {
            name: tool,
            arguments: {}
        }
    };

    if (tool === 'get_brand_context') {
        payload.params.arguments.brand_identifier = brand;
        payload.params.arguments.task = task;
    } else if (tool === 'get_brand_assets') {
        payload.params.arguments.brand_identifier = brand;
        payload.params.arguments.asset_type = "all";
    }

    try {
        const res = await fetch("<?php echo e($mcpEndpoint); ?>", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': 'Bearer <?php echo e($userApiKey); ?>',
                'X-Workspace-Id': '<?php echo (int)($activeWorkspaceId ?? 1); ?>'
            },
            body: JSON.stringify(payload)
        });

        const data = await res.json();
        responseEl.innerText = JSON.stringify(data, null, 2);
        statusEl.innerText = `Status: ${res.status} OK`;
        statusEl.className = 'font-mono text-[11px] text-emerald-400';
    } catch (err) {
        responseEl.innerText = `Error: ${err.message}`;
        statusEl.innerText = 'Failed';
        statusEl.className = 'font-mono text-[11px] text-rose-400';
    } finally {
        btn.disabled = false;
    }
}
</script>

<?php include __DIR__ . '/footer.php'; ?>
