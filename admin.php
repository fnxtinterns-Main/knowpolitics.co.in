<?php
// admin.php - Protected Moderation & Verification Panel (/admin)
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

$admin_secret = getenv('ADMIN_PASSWORD') ?: (getenv('ADMIN_IMPORT_TOKEN') ?: '');
$login_error = '';
$notice = '';
$req_method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Logout
if (isset($_GET['logout'])) {
    unset($_SESSION['kp_admin_auth']);
    session_regenerate_id(true);
    header('Location: admin');
    exit;
}

// Handle Login
if ($req_method === 'POST' && isset($_POST['admin_login'])) {
    if (!kp_rate_limit('admin_login', 6, 300)) {
        $login_error = 'Too many failed login attempts. Please wait 5 minutes.';
    } elseif (!kp_verify_csrf($_POST['csrf_token'] ?? '')) {
        $login_error = 'Invalid security token. Please refresh.';
    } elseif ($admin_secret === '') {
        $login_error = 'Admin password is not configured. Set ADMIN_PASSWORD or ADMIN_IMPORT_TOKEN in .env.';
    } elseif (hash_equals($admin_secret, (string)($_POST['password'] ?? ''))) {
        session_regenerate_id(true);
        $_SESSION['kp_admin_auth'] = true;
        header('Location: admin');
        exit;
    } else {
        $login_error = 'Incorrect admin password.';
    }
}

$is_admin = !empty($_SESSION['kp_admin_auth']);

// Handle Moderation Actions
$mudda_file = __DIR__ . '/data/jan_mudda.json';
if ($is_admin && $req_method === 'POST' && isset($_POST['mod_action'])) {
    if (!kp_verify_csrf($_POST['csrf_token'] ?? '')) {
        $notice = 'CSRF check failed.';
    } else {
        $target_id = trim($_POST['issue_id'] ?? '');
        $action = $_POST['mod_action'];
        $res = kp_atomic_json_update($mudda_file, [], function(&$items) use ($target_id, $action) {
            if ($action === 'approve' || $action === 'reject') {
                foreach ($items as &$it) {
                    if (($it['id'] ?? '') === $target_id) {
                        $it['status'] = ($action === 'approve') ? 'approved' : 'rejected';
                        return ['dirty' => true];
                    }
                }
                unset($it);
                return ['dirty' => false];
            }
            if ($action === 'delete') {
                $deleted_photo = '';
                $kept = [];
                foreach ($items as $it) {
                    if (($it['id'] ?? '') === $target_id) {
                        $deleted_photo = (string)($it['photo'] ?? '');
                        continue;
                    }
                    $kept[] = $it;
                }
                if (count($kept) !== count($items)) {
                    $items = $kept;
                    return ['dirty' => true, 'photo' => $deleted_photo];
                }
                return ['dirty' => false];
            }
            return ['dirty' => false];
        });
        if ($res !== null && !empty($res['dirty'])) {
            $del_photo = ltrim((string)($res['photo'] ?? ''), '/\\');
            if ($del_photo !== '' && preg_match('#^uploads/issues/[a-zA-Z0-9._-]+$#', $del_photo)) {
                @unlink(__DIR__ . '/' . $del_photo);
            }
            $notice = "Updated issue {$target_id} ({$action}).";
        } else {
            $notice = ($res === null) ? 'Could not update moderation queue.' : "No matching issue found or invalid action for {$target_id}.";
        }
    }
}

$issues = [];
$feedbacks = [];
if ($is_admin) {
    $issues = file_exists($mudda_file) ? (json_decode(file_get_contents($mudda_file), true) ?: []) : [];
    $audits = kp_load_json_cached('data/citizen_audits.json');
    $feedbacks = array_reverse($audits['feedback'] ?? []);
}

$page_title = 'Admin Moderation Panel | KNOW POLITICS';
include __DIR__ . '/includes/header.php';
?>
<main class="flex-grow bg-offwhite py-10">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">

        <?php if (!$is_admin): ?>
            <div class="max-w-md mx-auto bg-white border border-slate-200 rounded-3xl p-8 shadow-sm">
                <span class="px-3 py-1 rounded-full bg-red-50 text-red-800 border border-red-200 text-xs font-black uppercase">Restricted Access</span>
                <h1 class="text-2xl font-black text-slateNavy mt-3 mb-1">Admin Moderation Login</h1>
                <p class="text-xs text-slate-500 mb-6">Protected by rate-limiting, CSRF, and strict session hardening.</p>

                <?php if ($login_error !== ''): ?>
                    <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-bold text-rose-800">
                        <?php echo htmlspecialchars($login_error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="admin" class="space-y-4">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(kp_csrf_token()); ?>">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-600 mb-1.5">Admin Password</label>
                        <input type="password" name="password" required autocomplete="current-password" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-semibold focus:outline-none focus:border-brandOrange">
                    </div>
                    <button type="submit" name="admin_login" value="1" class="w-full bg-brandNavy hover:bg-brandNavyDark text-white font-black text-sm py-3 rounded-xl shadow transition-all">
                        Sign In to Moderation Desk
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-3xl font-black text-slateNavy">🛡️ Editorial & Moderation Panel</h1>
                    <p class="text-xs text-slate-500">Approve/reject citizen Jan-Mudda reports & review submitted data corrections</p>
                </div>
                <a href="admin?logout=1" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold hover:bg-slate-900">Sign Out</a>
            </div>

            <?php if ($notice !== ''): ?>
                <div class="mb-6 p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs font-bold text-emerald-800">
                    <?php echo htmlspecialchars($notice); ?>
                </div>
            <?php endif; ?>

            <!-- Jan-Mudda Moderation Queue -->
            <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm mb-8">
                <h2 class="text-xl font-black text-slateNavy mb-4">📢 Citizen Jan-Mudda Queue (<?php echo count($issues); ?>)</h2>
                <?php if (empty($issues)): ?>
                    <p class="text-sm text-slate-500">No citizen issues submitted yet.</p>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach (array_reverse($issues) as $it): ?>
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex flex-col md:flex-row justify-between gap-4">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2 text-xs">
                                        <span class="px-2 py-0.5 rounded font-black uppercase <?php echo ($it['status'] ?? '') === 'approved' ? 'bg-emerald-100 text-emerald-800' : (($it['status'] ?? '') === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800'); ?>">
                                            <?php echo htmlspecialchars($it['status'] ?? 'pending'); ?>
                                        </span>
                                        <span class="font-bold text-brandNavy"><?php echo htmlspecialchars($it['constituency'] ?? ''); ?> (<?php echo htmlspecialchars($it['state'] ?? ''); ?>)</span>
                                        <span class="text-slate-400">• <?php echo htmlspecialchars($it['category'] ?? ''); ?></span>
                                    </div>
                                    <h3 class="font-extrabold text-slateNavy text-base"><?php echo htmlspecialchars($it['title'] ?? ''); ?></h3>
                                    <p class="text-xs text-slate-600"><?php echo htmlspecialchars($it['details'] ?? ''); ?></p>
                                    <?php if (!empty($it['photo'])): ?>
                                        <a href="<?php echo htmlspecialchars($it['photo']); ?>" target="_blank" rel="noopener noreferrer" class="inline-block text-xs font-bold text-brandOrange hover:underline mt-1">View Uploaded Photo Proof ↗</a>
                                    <?php endif; ?>
                                </div>
                                <form method="POST" action="admin" class="flex items-center gap-2 flex-shrink-0">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(kp_csrf_token()); ?>">
                                    <input type="hidden" name="issue_id" value="<?php echo htmlspecialchars($it['id'] ?? ''); ?>">
                                    <button type="submit" name="mod_action" value="approve" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700">Approve</button>
                                    <button type="submit" name="mod_action" value="reject" class="px-3 py-1.5 rounded-lg bg-amber-600 text-white text-xs font-bold hover:bg-amber-700">Reject</button>
                                    <button type="submit" name="mod_action" value="delete" class="px-3 py-1.5 rounded-lg bg-rose-600 text-white text-xs font-bold hover:bg-rose-700">Delete</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Submitted Data Corrections -->
            <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm">
                <h2 class="text-xl font-black text-slateNavy mb-4">✏️ Submitted Data Corrections (<?php echo count($feedbacks); ?>)</h2>
                <?php if (empty($feedbacks)): ?>
                    <p class="text-sm text-slate-500">No data correction requests logged yet.</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($feedbacks as $fb): ?>
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                                <div class="font-bold text-slateNavy">
                                    <?php echo htmlspecialchars($fb['submitted_by'] ?? 'Citizen'); ?>
                                    <?php if (!empty($fb['representative'])): ?>
                                        • Re: <span class="text-brandOrange"><?php echo htmlspecialchars($fb['representative']); ?></span>
                                    <?php endif; ?>
                                    <span class="text-slate-400 font-normal ml-2"><?php echo htmlspecialchars($fb['created_at'] ?? ''); ?></span>
                                </div>
                                <p class="text-slate-700"><?php echo htmlspecialchars($fb['details'] ?? ''); ?></p>
                                <?php if (!empty($fb['source_url']) && preg_match('#^https?://#i', (string)$fb['source_url'])): ?>
                                    <a href="<?php echo htmlspecialchars($fb['source_url']); ?>" target="_blank" rel="noopener noreferrer" class="text-brandTeal font-bold hover:underline">Source URL ↗</a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
