<?php
/**
 * Brandy - User Login & Registration (Passwordless Magic Link + 6-Digit Passcode)
 * Supports Email-Only Magic Link & 6-Digit Passcode Verification
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/AuthModel.php';

$error = null;
$info = null;
$redirect = $_GET['redirect'] ?? (BASE_PATH . '/');
$step = 'email'; // 'email' or 'verify'
$emailSubmitted = $_SESSION['brandy_pending_email'] ?? '';

// 1. Direct Token Login from Magic Link (URL: ?view=login&token=...)
if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = trim($_GET['token']);
    $user = AuthModel::getUserByApiKey($token); // Check if token or code
    
    // Check in database for magic_token
    try {
        $pdo = DB::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "users WHERE magic_token = ? AND (magic_token_expires IS NULL OR magic_token_expires > NOW())");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        if ($user) {
            // Clear magic token
            $pdo->prepare("UPDATE " . DB_PREFIX . "users SET magic_token = NULL, magic_token_expires = NULL, last_login_at = NOW() WHERE id = ?")->execute([$user['id']]);
            AuthModel::loginUser($user);
            setFlash('success', "Welcome back, " . ($user['name'] ?: $user['email']) . "!");
            header("Location: " . (filter_var($redirect, FILTER_SANITIZE_URL) ?: (BASE_PATH . '/')));
            exit;
        } else {
            $error = "The magic link is invalid or has expired. Please request a new one.";
        }
    } catch (Exception $e) {
        $error = "Authentication error: " . $e->getMessage();
    }
}

// 2. Handle POST Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verifyCsrfToken($_POST['brandy_csrf_token'] ?? '')) {
        $action = $_POST['action'] ?? 'request_magic';

        // A. Request Magic Link (Email only)
        if ($action === 'request_magic') {
            $email = trim(strtolower($_POST['email'] ?? ''));

            if (empty($email)) {
                $error = "Please enter your email address.";
            } elseif (!AuthModel::isEmailAllowed($email)) {
                $error = "Please enter a valid email address.";
            } else {
                try {
                    $user = AuthModel::createOrGetUser($email);
                    
                    // Generate 32-char token and 6-digit code
                    $magicToken = bin2hex(random_bytes(16));
                    $magicCode = sprintf('%06d', random_int(100000, 999999));
                    
                    $pdo = DB::getConnection();
                    $stmt = $pdo->prepare("
                        UPDATE " . DB_PREFIX . "users 
                        SET magic_token = ?, magic_token_expires = DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                        WHERE id = ?
                    ");
                    $stmt->execute([$magicToken, $user['id']]);

                    // Store pending verification in session
                    $_SESSION['brandy_pending_email'] = $email;
                    $_SESSION['brandy_pending_token'] = $magicToken;
                    $_SESSION['brandy_pending_code'] = $magicCode;
                    $emailSubmitted = $email;

                    // Send email via mail()
                    $magicUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'scovell.xyz') . BASE_PATH . '/?view=login&token=' . $magicToken;
                    $subject = "Your Brandy Login Magic Link";
                    $msg = "Hello,\n\nClick the link below to sign in to Brandy Brand Guidelines:\n{$magicUrl}\n\nOr enter this 6-digit verification code:\n{$magicCode}\n\nThis link expires in 15 minutes.\n";
                    $headers = "From: Brandy <no-reply@scovell.xyz>\r\nReply-To: no-reply@scovell.xyz\r\nX-Mailer: PHP/" . phpversion();
                    @mail($email, $subject, $msg, $headers);

                    $step = 'verify';
                    $info = "Magic link and verification code generated for {$email}.";
                } catch (Exception $e) {
                    $error = $e->getMessage();
                }
            }
        }

        // B. Verify Code / Quick Access
        if ($action === 'verify_code') {
            $code = trim($_POST['code'] ?? '');
            $pendingEmail = $_SESSION['brandy_pending_email'] ?? '';
            $pendingToken = $_SESSION['brandy_pending_token'] ?? '';
            $pendingCode = $_SESSION['brandy_pending_code'] ?? '';

            if (empty($code)) {
                $error = "Please enter the 6-digit code or click the magic link.";
                $step = 'verify';
            } elseif ($code === $pendingCode || $code === $pendingToken) {
                $user = AuthModel::getUserByEmail($pendingEmail);
                if ($user) {
                    unset($_SESSION['brandy_pending_email'], $_SESSION['brandy_pending_token'], $_SESSION['brandy_pending_code']);
                    AuthModel::loginUser($user);
                    setFlash('success', "Welcome back, " . ($user['name'] ?: $user['email']) . "!");
                    header("Location: " . (filter_var($redirect, FILTER_SANITIZE_URL) ?: (BASE_PATH . '/')));
                    exit;
                }
            } else {
                $error = "Invalid or expired verification code. Please check and try again.";
                $step = 'verify';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-950 text-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In &bull; Brandy AI-First Brand Guidelines</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_PATH; ?>/assets/css/app.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🍸</text></svg>">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        code, pre { font-family: 'JetBrains Mono', monospace; }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-[#0b0f19]">
    <?php $app_slug = 'brandy'; require_once __DIR__ . '/../../components/brand-bar.php'; ?>
    <div class="flex-grow flex flex-col items-center justify-center p-4">
    <div class="max-w-md w-full space-y-6 bg-slate-900 border border-slate-800 rounded-3xl p-8 shadow-2xl relative overflow-hidden">
        <div class="absolute top-0 right-0 w-64 h-64 bg-cyan-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <!-- Header -->
        <div class="text-center space-y-2 relative z-10">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-cyan-500 to-indigo-600 flex items-center justify-center font-black text-xl text-white shadow-xl shadow-cyan-500/20 mx-auto">
                B
            </div>
            <h1 class="text-2xl font-extrabold text-white tracking-tight">Sign In to Brandy</h1>
            <p class="text-xs text-slate-400">AI-First Brand Guidelines & Context Platform</p>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-mono bg-cyan-950/80 text-cyan-400 border border-cyan-800/80">
                <span class="w-1.5 h-1.5 rounded-full bg-cyan-400"></span>
                Passwordless Magic Link Sign-In
            </div>
        </div>

        <?php if ($error): ?>
            <div class="p-4 rounded-xl text-xs bg-rose-950/80 border border-rose-800 text-rose-300">
                <?php echo e($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($step === 'email'): ?>
            <!-- Step 1: Email-Only Login Form -->
            <form method="POST" action="<?php echo BASE_PATH; ?>/?view=login&redirect=<?php echo urlencode($redirect); ?>" class="space-y-4 relative z-10">
                <?php echo csrfInput(); ?>
                <input type="hidden" name="action" value="request_magic">

                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">Email Address</label>
                    <input type="email" name="email" value="<?php echo e($emailSubmitted); ?>" autofocus required placeholder="you@example.com" class="w-full px-4 py-3 rounded-2xl bg-slate-950 border border-slate-800 text-slate-200 text-xs font-mono focus:ring-2 focus:ring-cyan-500 focus:outline-none placeholder-slate-600">
                </div>

                <button type="submit" class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white text-xs font-bold shadow-lg shadow-cyan-500/20 transition flex items-center justify-center gap-2">
                    <span>Send Magic Login Link</span> &rarr;
                </button>
            </form>
        <?php else: ?>
            <!-- Step 2: Verification Screen with Code & 1-Click Link -->
            <div class="space-y-5 relative z-10">
                <div class="p-4 rounded-2xl bg-slate-950/80 border border-slate-800 text-xs text-slate-300 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Verifying for:</span>
                        <strong class="font-mono text-cyan-400"><?php echo e($emailSubmitted); ?></strong>
                    </div>
                    <p class="text-[11px] text-slate-400">A magic login link and 6-digit passcode have been generated for your email.</p>
                </div>

                <!-- Passcode Input Form -->
                <form method="POST" action="<?php echo BASE_PATH; ?>/?view=login&redirect=<?php echo urlencode($redirect); ?>" class="space-y-3">
                    <?php echo csrfInput(); ?>
                    <input type="hidden" name="action" value="verify_code">

                    <div>
                        <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1">Enter 6-Digit Passcode</label>
                        <input type="text" name="code" maxlength="6" autofocus placeholder="123456" class="w-full text-center tracking-[0.5em] text-lg font-mono px-4 py-3 rounded-2xl bg-slate-950 border border-slate-800 text-white focus:ring-2 focus:ring-cyan-500 focus:outline-none">
                    </div>

                    <button type="submit" class="w-full py-3 rounded-2xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white text-xs font-bold shadow-lg shadow-cyan-500/20 transition">
                        Verify & Sign In
                    </button>
                </form>

                <div class="pt-3 border-t border-slate-800/80 text-center">
                    <a href="<?php echo BASE_PATH; ?>/?view=login" class="text-[11px] text-slate-500 hover:text-slate-400 block">&larr; Use a different email address</a>
                </div>
            </div>
        <?php endif; ?>

        <div class="pt-4 border-t border-slate-800/80 text-center text-[11px] text-slate-500 space-y-2">
            <div>
                <a href="/brandy/about.php" class="text-cyan-400 hover:underline">About</a> &bull;
                <a href="/brandy/manual.php" class="text-cyan-400 hover:underline">Manual</a> &bull;
                <a href="/brandy/api.php" class="text-cyan-400 hover:underline">API &amp; MCP Docs</a> &bull;
                <a href="/tools-database/" class="hover:underline">All Tools</a> &bull;
                <a href="/help.php?app=brandy" class="hover:underline">Get Help</a>
            </div>
            <div>
                Built with joyful friction by <a href="/" class="text-slate-300 hover:underline">TheScovells</a> &bull;
                <a href="https://github.com/thescovells/brandy" target="_blank" rel="noopener noreferrer" class="hover:underline">GitHub (GPL 3.0)</a> &bull;
                <a href="/privacy.php" class="hover:underline">Privacy</a>
            </div>
        </div>
    </div>
    </div>
</body>
</html>
