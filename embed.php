<?php
// embed.php - Lightweight Embeddable Representative Scorecard Widget for News Portals & Blogs
define('KP_EMBED_MODE', true);
require_once __DIR__ . '/config.php';
kp_send_security_headers(true); // Explicitly allow iframe embedding for this widget only
require_once __DIR__ . '/includes/db.php';

$name = trim($_GET['name'] ?? '');
$const = trim($_GET['const'] ?? '');
$type = strtolower(trim($_GET['type'] ?? 'mp'));
if (!in_array($type, ['mp', 'mla', 'rs'], true)) {
    $type = 'mp';
}

$list = ($type === 'mla')
    ? get_mlas('all')['data']
    : (($type === 'rs') ? get_rs_mps('all')['data'] : get_mps('all')['data']);
$rep = kp_find_representative($list, $name, $const) ?? $list[0];
$isRS = ($type === 'rs');
$isMP = ($type === 'mp');
$m = kp_rep_metrics($rep, $isMP || $isRS);
$const_en = $rep['constituency_en'] ?? $rep['constituency'];
$full_url = kp_full_url('report-card?type=' . $type . '&name=' . urlencode($rep['name']) . '&const=' . urlencode($const_en));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="/">
    <title><?php echo htmlspecialchars($rep['name']); ?> — KnowPolitics Embed</title>
    <link rel="stylesheet" href="assets/css/tailwind.min.css">
</head>
<body class="bg-transparent p-2 font-sans antialiased">
    <div class="max-w-md mx-auto bg-white border-2 border-brandNavy/20 rounded-2xl p-4 shadow-sm">
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
            <div class="min-w-0">
                <div class="text-[10px] font-black uppercase tracking-wider text-brandOrange">
                    <?php echo htmlspecialchars($rep['state']); ?> • <?php echo $isRS ? 'Rajya Sabha MP' : ($isMP ? '18th Lok Sabha MP' : 'Vidhan Sabha MLA'); ?>
                </div>
                <div class="text-base font-black text-slateNavy truncate"><?php echo htmlspecialchars($rep['name']); ?></div>
                <div class="text-xs font-bold text-slate-500 truncate">📍 <?php echo htmlspecialchars($const_en); ?> • <?php echo htmlspecialchars($rep['party_code'] ?? $rep['party'] ?? ''); ?></div>
            </div>
            <div class="bg-brandNavy text-white px-3 py-2 rounded-xl text-center flex-shrink-0">
                <div class="text-xl font-black leading-none"><?php echo $m['score'] !== null ? $m['score'] : 'N/A'; ?><span class="text-xs text-brandOrange"><?php echo $m['score'] !== null ? '/100' : ''; ?></span></div>
                <div class="text-[9px] font-bold text-amber-200 mt-0.5">GRADE <?php echo $m['grade']; ?></div>
            </div>
        </div>
        <div class="grid grid-cols-3 gap-2 py-3 text-center">
            <?php if ($isRS): ?>
                <div class="bg-slate-50 p-2 rounded-xl">
                    <div class="text-sm font-black text-brandTeal"><?php echo $m['attendance'] !== null ? ($m['attendance'] . '%') : '—'; ?></div>
                    <div class="text-[10px] font-bold text-slate-500">Attendance</div>
                </div>
                <div class="bg-slate-50 p-2 rounded-xl">
                    <div class="text-sm font-black text-blue-700"><?php echo $m['questions'] !== null ? (int)$m['questions'] : '—'; ?></div>
                    <div class="text-[10px] font-bold text-slate-500">Questions</div>
                </div>
                <div class="bg-slate-50 p-2 rounded-xl">
                    <div class="text-sm font-black text-emerald-700"><?php echo $m['debates'] !== null ? (int)$m['debates'] : '—'; ?></div>
                    <div class="text-[10px] font-bold text-slate-500">Debates</div>
                </div>
            <?php else: ?>
                <?php $eRes = $m['election_result'] ?? null; $eYr = (int)($eRes['election_year'] ?? ($isMP ? 2024 : 2025)); ?>
                <div class="bg-slate-50 p-2 rounded-xl">
                    <div class="text-sm font-black text-brandTeal"><?php echo !empty($eRes['winner_pct']) ? ($eRes['winner_pct'] . '%') : 'ECI'; ?></div>
                    <div class="text-[10px] font-bold text-slate-500"><?php echo $eYr; ?> Vote %</div>
                </div>
                <div class="bg-slate-50 p-2 rounded-xl">
                    <div class="text-sm font-black text-blue-700"><?php echo $m['assets_cr'] !== null ? ('₹' . $m['assets_cr'] . 'Cr') : ($m['questions'] ?? 'PRS'); ?></div>
                    <div class="text-[10px] font-bold text-slate-500"><?php echo $m['assets_cr'] !== null ? 'Assets' : 'Questions'; ?></div>
                </div>
                <div class="bg-slate-50 p-2 rounded-xl">
                    <div class="text-sm font-black text-emerald-700"><?php echo $m['criminal_cases'] === null ? 'Pending' : ($m['criminal_cases'] === 0 ? 'Clean (0)' : $m['criminal_cases'] . ' Cases'); ?></div>
                    <div class="text-[10px] font-bold text-slate-500">ECI Record</div>
                </div>
            <?php endif; ?>
        </div>
        <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-[11px]">
            <span class="font-black text-brandNavy">KNOW POLITICS</span>
            <a href="<?php echo htmlspecialchars($full_url); ?>" target="_blank" rel="noopener noreferrer" class="font-bold text-brandOrange hover:underline">
                Full Dossier & Sources ↗
            </a>
        </div>
    </div>
</body>
</html>
