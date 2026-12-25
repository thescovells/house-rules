<?php
/**
 * House Rules - Workspace & System Configuration
 * Multi-tenant workspace isolation:
 * - Workspace Owner/Admin: Create/delete brands, edit workspace Gemini API keys, manage workspace members & invite code
 * - Members: View & edit brand guidelines, view/regenerate personal API key
 */

$pageTitle = 'Workspace & Settings';

require_once __DIR__ . '/../includes/GeminiService.php';
require_once __DIR__ . '/../includes/AuthModel.php';
require_once __DIR__ . '/../includes/WorkspaceModel.php';

$gemini = new GeminiService(null, null, $activeWorkspaceId);
$apiTestResult = null;
$isAdmin = $isWorkspaceAdmin;

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($_POST['house_rules_csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    // 1. Save Gemini Settings (Workspace Admin Only)
    if ($action === 'save_gemini_settings') {
        if (!$isAdmin) {
            setFlash('error', 'Unauthorized: Workspace Admin privileges required to update AI settings.');
            header("Location: " . BASE_PATH . "/?view=settings");
            exit;
        }

        $apiKey = trim($_POST['gemini_api_key'] ?? '');
        $model = trim($_POST['gemini_model'] ?? DEFAULT_GEMINI_MODEL);

        DB::setSetting('gemini_api_key', $apiKey, $activeWorkspaceId);
        DB::setSetting('gemini_model', $model, $activeWorkspaceId);

        setFlash('success', 'Workspace Gemini API settings saved!');
        header("Location: " . BASE_PATH . "/?view=settings");
        exit;
    }

    // 2. Test Gemini API (Workspace Admin Only)
    if ($action === 'test_gemini') {
        if (!$isAdmin) {
            setFlash('error', 'Unauthorized: Workspace Admin privileges required.');
            header("Location: " . BASE_PATH . "/?view=settings");
            exit;
        }
        $apiTestResult = $gemini->testConnection();
    }

    // 3. Regenerate Personal API Key (Any User for their own key)
    if ($action === 'regenerate_user_key' && $currentUser) {
        $newKey = AuthModel::regenerateApiKey((int)$currentUser['id']);
        $currentUser['api_key'] = $newKey;
        setFlash('success', 'Your personal API key has been regenerated.');
        header("Location: " . BASE_PATH . "/?view=settings");
        exit;
    }

    // 4. Regenerate Workspace Invite Code (Workspace Admin Only)
    if ($action === 'regenerate_invite_code') {
        if (!$isAdmin) {
            setFlash('error', 'Unauthorized: Workspace Admin privileges required.');
            header("Location: " . BASE_PATH . "/?view=settings");
            exit;
        }
        $newCode = WorkspaceModel::regenerateInviteCode($activeWorkspaceId);
        setFlash('success', "Workspace invite code regenerated: {$newCode}");
        header("Location: " . BASE_PATH . "/?view=settings");
        exit;
    }

    // 5. Create New Brand (Workspace Admin Only)
    if ($action === 'create_brand') {
        if (!$isAdmin) {
            setFlash('error', 'Unauthorized: Only Workspace Admins can create new brand profiles.');
            header("Location: " . BASE_PATH . "/?view=settings");
            exit;
        }

        $name = trim($_POST['name'] ?? '');
        $tagline = trim($_POST['tagline'] ?? '');
        $type = $_POST['type'] ?? 'client';

        if (!empty($name)) {
            $newId = BrandModel::createBrand([
                'name' => $name,
                'tagline' => $tagline,
                'type' => $type,
                'system_prompt_primer' => "You are generating content and assets for {$name}.",
                'competitor_watchouts' => "### Competitor Constraints\n- Explicitly avoid competitor-owned colors and catchphrases."
            ], $activeWorkspaceId);

            $_SESSION['house_rules_active_brand'] = $newId;
            setFlash('success', "New brand '{$name}' created successfully!");
            header("Location: " . BASE_PATH . "/?view=dashboard");
            exit;
        } else {
            setFlash('error', 'Brand name is required.');
        }
    }

    // 6. Delete Brand Completely (Workspace Admin Only)
    if ($action === 'delete_brand') {
        if (!$isAdmin) {
            setFlash('error', 'Unauthorized: Only Workspace Admins can delete brand profiles.');
            header("Location: " . BASE_PATH . "/?view=settings");
            exit;
        }

        $delId = (int)$_POST['brand_id'];
        $brandToDelete = BrandModel::getById($delId, $activeWorkspaceId);
        if ($brandToDelete) {
            $brandName = $brandToDelete['name'];
            BrandModel::deleteBrand($delId, $activeWorkspaceId);
            $remaining = BrandModel::getAll($activeWorkspaceId);
            if (!empty($remaining)) {
                $_SESSION['house_rules_active_brand'] = $remaining[0]['id'];
            } else {
                unset($_SESSION['house_rules_active_brand']);
            }
            setFlash('success', "Brand profile '{$brandName}' and all associated assets have been deleted.");
        }
        header("Location: " . BASE_PATH . "/?view=settings");
        exit;
    }

    // 7. Update Workspace Member Role (Workspace Admin Only)
    if ($action === 'update_member_role') {
        if (!$isAdmin) {
            setFlash('error', 'Unauthorized: Workspace Admin privileges required to manage roles.');
            header("Location: " . BASE_PATH . "/?view=settings");
            exit;
        }

        $targetUserId = (int)$_POST['user_id'];
        $newRole = $_POST['role'] ?? 'member';

        try {
            WorkspaceModel::updateMemberRole($activeWorkspaceId, $targetUserId, $newRole);
            setFlash('success', 'Workspace member permissions updated.');
        } catch (Exception $e) {
            setFlash('error', $e->getMessage());
        }
        header("Location: " . BASE_PATH . "/?view=settings");
        exit;
    }

    // 8. Remove Member from Workspace (Workspace Admin Only)
    if ($action === 'remove_member') {
        if (!$isAdmin) {
            setFlash('error', 'Unauthorized: Workspace Admin privileges required to remove members.');
            header("Location: " . BASE_PATH . "/?view=settings");
            exit;
        }

        $delUserId = (int)$_POST['user_id'];
        if ($delUserId === (int)($currentUser['id'] ?? 0)) {
            setFlash('error', 'You cannot remove yourself from the active workspace.');
        } else {
            try {
                WorkspaceModel::removeMember($activeWorkspaceId, $delUserId);
                setFlash('success', 'Member removed from workspace.');
            } catch (Exception $e) {
                setFlash('error', $e->getMessage());
            }
        }
        header("Location: " . BASE_PATH . "/?view=settings");
        exit;
    }
}

$geminiKey = DB::getSetting('gemini_api_key', '', $activeWorkspaceId);
$geminiModel = DB::getSetting('gemini_model', DEFAULT_GEMINI_MODEL, $activeWorkspaceId);
$allBrands = BrandModel::getAll($activeWorkspaceId);
$workspaceMembers = WorkspaceModel::getWorkspaceMembers($activeWorkspaceId);
$currentWorkspace = WorkspaceModel::getWorkspaceById($activeWorkspaceId);
$myMembership = WorkspaceModel::getUserMembership($activeWorkspaceId, (int)$currentUser['id']);
$myRole = $myMembership['role'] ?? 'member';

include __DIR__ . '/header.php';
?>

<div class="space-y-8 max-w-5xl">

    <!-- Workspace & Role Banner -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-cyan-500 to-indigo-600 flex items-center justify-center font-bold text-white shadow-md shadow-cyan-500/20">
                    🏢
                </div>
                <div>
                    <div class="flex items-center space-x-2">
                        <h2 class="text-base font-bold text-white"><?php echo e($currentWorkspace['name'] ?? 'Workspace'); ?></h2>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase font-mono <?php echo $isAdmin ? 'bg-indigo-950 text-indigo-300 border border-indigo-800' : 'bg-emerald-950 text-emerald-300 border border-emerald-800'; ?>">
                            <?php echo e(ucfirst($myRole)); ?>
                        </span>
                    </div>
                    <p class="text-xs text-slate-400 font-mono">Workspace #<?php echo $activeWorkspaceId; ?> &bull; <?php echo e($currentUser['email']); ?></p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <div class="px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 flex items-center gap-2">
                    <span class="text-[10px] uppercase font-bold text-slate-500">Invite Code:</span>
                    <code class="text-xs font-mono text-cyan-400"><?php echo e($currentWorkspace['invite_code'] ?? ''); ?></code>
                    <button type="button" onclick="HouseRulesApp.copyToClipboard('<?php echo e($currentWorkspace['invite_code'] ?? ''); ?>', this)" class="text-[11px] text-cyan-400 hover:underline font-bold">Copy</button>
                </div>
                <?php if ($isAdmin): ?>
                    <form method="POST" onsubmit="return confirm('Regenerate workspace invite code? The previous code will stop working.');">
                        <?php echo csrfInput(); ?>
                        <input type="hidden" name="action" value="regenerate_invite_code">
                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-slate-300 border border-slate-700 transition">Rotate</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- User API Key & Agent Authentication Card -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-800 pb-4">
            <div class="flex items-center space-x-3">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-emerald-500 to-cyan-600 flex items-center justify-center font-bold text-white shadow-md shadow-emerald-500/20">
                    🔑
                </div>
                <div>
                    <h2 class="text-lg font-bold text-white">Your Agent API Key (REST &amp; MCP Access)</h2>
                    <p class="text-xs text-slate-400">Scoped strictly to your workspace memberships. Pass <code class="text-cyan-400">X-Workspace-Id: <?php echo $activeWorkspaceId; ?></code> to target this workspace.</p>
                </div>
            </div>
            <form method="POST" onsubmit="return confirm('Regenerate your API key? Any existing agent configurations using the old key will need to be updated.');">
                <?php echo csrfInput(); ?>
                <input type="hidden" name="action" value="regenerate_user_key">
                <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-slate-300 border border-slate-700 transition">
                    Regenerate Key
                </button>
            </form>
        </div>

        <div class="space-y-3">
            <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider">Your Active API Key</label>
            <div class="flex items-center gap-2">
                <input type="text" readonly id="settings-apikey-input" value="<?php echo e($currentUser['api_key'] ?? ''); ?>" class="w-full px-4 py-3 rounded-2xl bg-slate-950 border border-slate-800 text-cyan-400 text-xs font-mono select-all">
                <button onclick="HouseRulesApp.copyToClipboard(document.getElementById('settings-apikey-input').value, this)" class="px-5 py-3 rounded-2xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-bold transition flex-shrink-0">
                    Copy Key
                </button>
            </div>
        </div>

        <!-- MCP Configuration Snippet -->
        <div class="p-4 rounded-2xl bg-slate-950/80 border border-slate-800 space-y-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-white font-mono uppercase">Claude Desktop / Cursor MCP Configuration:</span>
                <button onclick="HouseRulesApp.copyToClipboard(document.getElementById('mcp-config-json').innerText, this)" class="text-xs text-cyan-400 hover:underline">Copy Config JSON</button>
            </div>
            <pre id="mcp-config-json" class="p-3 bg-slate-900 rounded-xl border border-slate-800 text-[11px] font-mono text-slate-300 leading-relaxed overflow-x-auto">{
  "mcpServers": {
    "house-rules": {
      "url": "https://scovell.xyz<?php echo BASE_PATH; ?>/api/mcp.php",
      "headers": {
        "Authorization": "Bearer <?php echo e($currentUser['api_key'] ?? 'hr_sk_...'); ?>",
        "X-Workspace-Id": "<?php echo $activeWorkspaceId; ?>"
      }
    }
  }
}</pre>
        </div>
    </div>

    <!-- Gemini AI Configuration (Workspace Admin Only) -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
            <div class="flex items-center space-x-3">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-cyan-500 to-indigo-600 flex items-center justify-center font-bold text-white shadow-md shadow-cyan-500/20">
                    AI
                </div>
                <div>
                    <h2 class="text-lg font-bold text-white">Workspace Google Gemini Model &amp; API Key</h2>
                    <p class="text-xs text-slate-400">Powers multi-agent document and PDF guideline parsing for this workspace.</p>
                </div>
            </div>
            <?php if ($isAdmin): ?>
                <?php if (!empty($geminiKey)): ?>
                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-950 text-emerald-400 border border-emerald-800">
                        API Key Active
                    </span>
                <?php else: ?>
                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-amber-950 text-amber-400 border border-amber-800">
                        Demo Mode (Mock Extractions)
                    </span>
                <?php endif; ?>
            <?php else: ?>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-mono bg-slate-800 text-slate-400 border border-slate-700">
                    Managed by Workspace Admin
                </span>
            <?php endif; ?>
        </div>

        <?php if ($apiTestResult): ?>
            <div class="p-4 rounded-xl text-xs <?php echo $apiTestResult['success'] ? 'bg-emerald-950/80 border border-emerald-800 text-emerald-300' : 'bg-rose-950/80 border border-rose-800 text-rose-300'; ?>">
                <?php echo e($apiTestResult['message'] ?? $apiTestResult['error'] ?? ''); ?>
            </div>
        <?php endif; ?>

        <?php if ($isAdmin): ?>
            <form method="POST" action="<?php echo BASE_PATH; ?>/?view=settings" class="space-y-4">
                <?php echo csrfInput(); ?>
                <input type="hidden" name="action" value="save_gemini_settings">

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">Gemini API Key</label>
                        <input type="password" name="gemini_api_key" value="<?php echo e($geminiKey); ?>" placeholder="AIzaSy..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono focus:ring-2 focus:ring-cyan-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">Gemini Model</label>
                        <select name="gemini_model" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs focus:ring-2 focus:ring-cyan-500 focus:outline-none">
                            <option value="gemini-3.7-flash" <?php echo $geminiModel === 'gemini-3.7-flash' ? 'selected' : ''; ?>>Gemini 3.7 Flash (Recommended)</option>
                            <option value="gemini-3.5-flash" <?php echo $geminiModel === 'gemini-3.5-flash' ? 'selected' : ''; ?>>Gemini 3.5 Flash</option>
                            <option value="gemini-3.1-pro" <?php echo $geminiModel === 'gemini-3.1-pro' ? 'selected' : ''; ?>>Gemini 3.1 Pro</option>
                            <option value="gemini-2.5-pro" <?php echo $geminiModel === 'gemini-2.5-pro' ? 'selected' : ''; ?>>Gemini 2.5 Pro</option>
                            <option value="gemini-2.5-flash" <?php echo $geminiModel === 'gemini-2.5-flash' ? 'selected' : ''; ?>>Gemini 2.5 Flash</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2">
                    <p class="text-[11px] text-slate-500">Get your key from Google AI Studio (aistudio.google.com).</p>
                    <div class="flex gap-2">
                        <button type="submit" name="action" value="test_gemini" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold border border-slate-700 transition">
                            Test Connection
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white text-xs font-bold shadow-lg shadow-cyan-500/20">
                            Save Settings
                        </button>
                    </div>
                </div>
            </form>
        <?php else: ?>
            <div class="grid grid-cols-2 gap-4 text-xs">
                <div class="p-3.5 rounded-xl bg-slate-950 border border-slate-800">
                    <span class="text-slate-500 block mb-1">Active Model</span>
                    <span class="font-mono text-cyan-400"><?php echo e($geminiModel); ?></span>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-950 border border-slate-800">
                    <span class="text-slate-500 block mb-1">Status</span>
                    <span class="text-slate-300"><?php echo !empty($geminiKey) ? 'Configured & Active' : 'Demo Mode'; ?></span>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Brand Profile Management (Workspace-Scoped) -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
            <div>
                <h2 class="text-lg font-bold text-white">Workspace Brand Profiles</h2>
                <p class="text-xs text-slate-400">Manage client and agency brand profiles isolated to <?php echo e($currentWorkspace['name'] ?? 'this workspace'); ?>.</p>
            </div>
            <?php if ($isAdmin): ?>
                <button onclick="document.getElementById('new-brand-modal').classList.remove('hidden')" class="px-4 py-2 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-bold transition flex items-center gap-1.5 shadow-md shadow-cyan-500/20">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                    Create New Brand
                </button>
            <?php endif; ?>
        </div>

        <div class="divide-y divide-slate-800">
            <?php foreach ($allBrands as $b):
                $isCurrent = ((int)$b['id'] === $activeBrandId);
            ?>
                <div class="py-4 flex items-center justify-between">
                    <div>
                        <div class="flex items-center space-x-2">
                            <h3 class="text-sm font-bold text-white"><?php echo e($b['name']); ?></h3>
                            <span class="px-2 py-0.5 rounded text-[10px] uppercase font-mono <?php echo $b['type'] === 'agency' ? 'bg-indigo-950 text-indigo-300' : 'bg-slate-800 text-slate-400'; ?>">
                                <?php echo e($b['type']); ?>
                            </span>
                            <?php if ($isCurrent): ?>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-cyan-950 text-cyan-400 border border-cyan-800">Active</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-xs text-slate-400 mt-0.5 font-mono text-[11px]">UUID: <?php echo e($b['uuid']); ?></p>
                    </div>

                    <div class="flex items-center gap-3">
                        <?php if (!$isCurrent): ?>
                            <a href="<?php echo BASE_PATH; ?>/?switch_brand=<?php echo (int)$b['id']; ?>" class="text-xs text-cyan-400 hover:underline">Switch to Brand</a>
                        <?php endif; ?>
                        <?php if ($isAdmin): ?>
                            <form method="POST" onsubmit="return confirm('Completely delete brand profile <?php echo addslashes($b['name']); ?> and ALL associated assets? This action cannot be undone.');">
                                <?php echo csrfInput(); ?>
                                <input type="hidden" name="action" value="delete_brand">
                                <input type="hidden" name="brand_id" value="<?php echo (int)$b['id']; ?>">
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-950/60 hover:bg-rose-900 border border-rose-800/80 text-rose-300 text-xs transition">
                                    Delete Brand
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Workspace Team & Roles -->
    <?php if (!empty($workspaceMembers)): ?>
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 md:p-8 shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div>
                    <h2 class="text-base font-bold text-white">Workspace Members &amp; Roles</h2>
                    <p class="text-xs text-slate-400">Share your invite code (<code class="text-cyan-400"><?php echo e($currentWorkspace['invite_code'] ?? ''); ?></code>) so teammates can join this workspace.</p>
                </div>
                <span class="text-xs font-mono text-cyan-400"><?php echo count($workspaceMembers); ?> Members</span>
            </div>

            <div class="divide-y divide-slate-800 text-xs">
                <?php foreach ($workspaceMembers as $u):
                    $isSelf = ((int)$u['id'] === (int)($currentUser['id'] ?? 0));
                ?>
                    <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center space-x-2">
                                <span class="font-bold text-white"><?php echo e($u['name'] ?: $u['email']); ?></span>
                                <span class="text-slate-400 font-mono">(<?php echo e($u['email']); ?>)</span>
                                <?php if ($isSelf): ?>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] bg-slate-800 text-cyan-400 font-mono">You</span>
                                <?php endif; ?>
                            </div>
                            <span class="text-[10px] text-slate-500 block mt-0.5">Last active: <?php echo e($u['last_login_at'] ?? 'Never'); ?></span>
                        </div>

                        <div class="flex items-center gap-3">
                            <?php if ($isAdmin && !$isSelf): ?>
                                <form method="POST" class="flex items-center gap-2">
                                    <?php echo csrfInput(); ?>
                                    <input type="hidden" name="action" value="update_member_role">
                                    <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                                    <select name="role" onchange="this.form.submit()" class="bg-slate-950 border border-slate-800 rounded-lg px-2.5 py-1 text-xs text-slate-300 font-mono focus:ring-1 focus:ring-cyan-500">
                                        <option value="member" <?php echo $u['role'] === 'member' ? 'selected' : ''; ?>>Editor (Member)</option>
                                        <option value="admin" <?php echo $u['role'] === 'admin' ? 'selected' : ''; ?>>Workspace Admin</option>
                                        <option value="owner" <?php echo $u['role'] === 'owner' ? 'selected' : ''; ?>>Workspace Owner</option>
                                    </select>
                                </form>

                                <form method="POST" onsubmit="return confirm('Remove <?php echo addslashes($u['email']); ?> from this workspace?');">
                                    <?php echo csrfInput(); ?>
                                    <input type="hidden" name="action" value="remove_member">
                                    <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                                    <button type="submit" class="p-1.5 rounded-lg text-slate-500 hover:text-rose-400 hover:bg-rose-950/40 transition" title="Remove Member">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono uppercase <?php echo in_array($u['role'], ['owner', 'admin'], true) ? 'bg-indigo-950 text-indigo-300 border border-indigo-800' : 'bg-emerald-950 text-emerald-300 border border-emerald-800'; ?>">
                                    <?php echo e(ucfirst($u['role'])); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

</div>

<!-- Modal: Create New Brand (Workspace Admin Only) -->
<?php if ($isAdmin): ?>
    <div id="new-brand-modal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 max-w-md w-full shadow-2xl space-y-4">
            <h3 class="text-lg font-bold text-white">Create Brand Profile</h3>
            <form method="POST" action="<?php echo BASE_PATH; ?>/?view=settings" class="space-y-3">
                <?php echo csrfInput(); ?>
                <input type="hidden" name="action" value="create_brand">

                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Brand Name</label>
                    <input type="text" name="name" required placeholder="e.g. Acme Corp" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Type</label>
                    <select name="type" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
                        <option value="client">Client</option>
                        <option value="agency">Agency</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1">Tagline</label>
                    <input type="text" name="tagline" placeholder="e.g. Precision Engineering for Modern Cloud" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 text-xs">
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                    <button type="button" onclick="document.getElementById('new-brand-modal').classList.add('hidden')" class="px-3 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-medium">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-cyan-500 text-slate-950 text-xs font-bold">Create Brand</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
