<?php
// analytics.php - Live Performance Leaderboards & Party Analytics Hub
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

$scope = isset($_GET['scope']) ? strtolower(trim($_GET['scope'])) : 'mps';
if (!in_array($scope, ['mps', 'bihar-mlas', 'jharkhand-mlas'], true)) {
    $scope = 'mps';
}

if ($scope === 'mps') {
    $raw_list = get_mps('all')['data'];
    $isMP = true;
    $scope_title = ($current_lang === 'hi') ? '18वीं लोकसभा सांसद लीडरबोर्ड' : '18th Lok Sabha MPs Leaderboard';
} elseif ($scope === 'bihar-mlas') {
    $raw_list = get_mlas('bihar')['data'];
    $isMP = false;
    $scope_title = ($current_lang === 'hi') ? 'बिहार विधानसभा (243 MLA) लीडरबोर्ड' : 'Bihar Vidhan Sabha (243 MLAs) Leaderboard';
} else {
    $raw_list = get_mlas('jharkhand')['data'];
    $isMP = false;
    $scope_title = ($current_lang === 'hi') ? 'झारखंड विधानसभा (82 MLA) लीडरबोर्ड' : 'Jharkhand Vidhan Sabha (82 MLAs) Leaderboard';
}

// Score every representative
$scored = [];
$party_stats = [];
foreach ($raw_list as $item) {
    $m = kp_rep_metrics($item, $isMP);
    $scored[] = ['rep' => $item, 'metrics' => $m];

    // Party aggregates (for MPs where party is populated)
    $p_raw = $item['party'] ?? '';
    if ($isMP && $p_raw !== '') {
        if (preg_match('/\(([A-Z0-9-]+)\)/', $p_raw, $pm)) {
            $p_code = $pm[1];
        } else {
            $p_code = mb_substr($p_raw, 0, 12);
        }
        if (!isset($party_stats[$p_code])) {
            $party_stats[$p_code] = ['count' => 0, 'score_sum' => 0, 'fund_sum' => 0];
        }
        $party_stats[$p_code]['count']++;
        $party_stats[$p_code]['score_sum'] += $m['score'];
        $party_stats[$p_code]['fund_sum'] += $m['util_pct'];
    }
}

usort($scored, function($a, $b) { return $b['metrics']['score'] <=> $a['metrics']['score']; });
$top_10 = array_slice($scored, 0, 10);
$bottom_10 = array_slice(array_reverse($scored), 0, 10);

// Top parties by seat count
uasort($party_stats, function($a, $b) { return $b['count'] <=> $a['count']; });
$top_parties = array_slice($party_stats, 0, 8, true);

include __DIR__ . '/includes/header.php';
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<main class="flex-grow bg-offwhite py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Header & Scope Switcher -->
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
            <div>
                <div class="flex items-center gap-2 text-xs text-textMuted font-bold uppercase tracking-wider mb-2">
                    <a href="./" class="hover:text-brandTeal"><?php echo __t('nav_home'); ?></a>
                    <span>/</span>
                    <span class="text-slateNavy">🏆 <?php echo __t('nav_analytics'); ?></span>
                </div>
                <h1 class="text-3xl sm:text-4xl font-black text-slateNavy tracking-tight">
                    🏆 <?php echo $scope_title; ?>
                </h1>
                <p class="text-sm text-slate-600 mt-1">
                    Data-driven rankings based on Attendance (30%), Fund Utilization (35%), Legislative Activity (25%), and Clean Record (10%).
                </p>
            </div>

            <div class="flex rounded-xl p-1 bg-white border border-slate-200 shadow-sm text-xs font-bold">
                <a href="analytics?scope=mps" class="px-4 py-2 rounded-lg transition-all <?php echo $scope === 'mps' ? 'bg-brandNavy text-white shadow' : 'text-slate-600 hover:text-brandNavy'; ?>">Lok Sabha MPs</a>
                <a href="analytics?scope=bihar-mlas" class="px-4 py-2 rounded-lg transition-all <?php echo $scope === 'bihar-mlas' ? 'bg-stateBihar text-white shadow' : 'text-slate-600 hover:text-stateBihar'; ?>">Bihar MLAs</a>
                <a href="analytics?scope=jharkhand-mlas" class="px-4 py-2 rounded-lg transition-all <?php echo $scope === 'jharkhand-mlas' ? 'bg-stateJharkhand text-white shadow' : 'text-slate-600 hover:text-stateJharkhand'; ?>">Jharkhand MLAs</a>
            </div>
        </div>

        <!-- Top 10 & Bottom 10 Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-10">

            <!-- TOP 10 PERFORMERS -->
            <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm">
                <div class="flex items-center justify-between mb-5 pb-3 border-b border-slate-100">
                    <h2 class="text-xl font-black text-slateNavy">🥇 Top 10 Most Active Performers</h2>
                    <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-black">Top Ranked</span>
                </div>
                <div class="space-y-3">
                    <?php foreach ($top_10 as $idx => $entry):
                        $r = $entry['rep'];
                        $m = $entry['metrics'];
                        $href = 'report-card?type=' . ($isMP ? 'mp' : 'mla') . '&name=' . urlencode($r['name']) . '&const=' . urlencode($r['constituency_en'] ?? $r['constituency']);
                    ?>
                        <a href="<?php echo htmlspecialchars($href); ?>" class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-slate-50 hover:bg-emerald-50/60 border border-slate-200/80 hover:border-emerald-300 transition-all">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-8 h-8 rounded-xl <?php echo $idx < 3 ? 'bg-brandOrange text-white' : 'bg-slate-200 text-slateNavy'; ?> font-black text-xs flex items-center justify-center flex-shrink-0">
                                    #<?php echo $idx + 1; ?>
                                </div>
                                <div class="min-w-0">
                                    <div class="font-extrabold text-slateNavy text-sm truncate"><?php echo htmlspecialchars($r['name']); ?></div>
                                    <div class="text-xs text-slate-500 truncate">📍 <?php echo htmlspecialchars($r['constituency_en'] ?? $r['constituency']); ?>, <?php echo htmlspecialchars($r['state']); ?> • Att: <?php echo $m['attendance']; ?>% • Funds: <?php echo $m['util_pct']; ?>%</div>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-xl bg-emerald-600 text-white text-xs font-black flex-shrink-0">
                                <?php echo $m['score']; ?>/100
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- BOTTOM 10 NEEDS IMPROVEMENT -->
            <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm">
                <div class="flex items-center justify-between mb-5 pb-3 border-b border-slate-100">
                    <h2 class="text-xl font-black text-slateNavy">📉 Bottom 10 — Needs Improvement</h2>
                    <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 text-xs font-black">Audit Watchlist</span>
                </div>
                <div class="space-y-3">
                    <?php foreach ($bottom_10 as $idx => $entry):
                        $r = $entry['rep'];
                        $m = $entry['metrics'];
                        $href = 'report-card?type=' . ($isMP ? 'mp' : 'mla') . '&name=' . urlencode($r['name']) . '&const=' . urlencode($r['constituency_en'] ?? $r['constituency']);
                    ?>
                        <a href="<?php echo htmlspecialchars($href); ?>" class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-slate-50 hover:bg-rose-50/60 border border-slate-200/80 hover:border-rose-300 transition-all">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-8 h-8 rounded-xl bg-rose-100 text-rose-800 font-black text-xs flex items-center justify-center flex-shrink-0">
                                    <?php echo $idx + 1; ?>
                                </div>
                                <div class="min-w-0">
                                    <div class="font-extrabold text-slateNavy text-sm truncate"><?php echo htmlspecialchars($r['name']); ?></div>
                                    <div class="text-xs text-slate-500 truncate">📍 <?php echo htmlspecialchars($r['constituency_en'] ?? $r['constituency']); ?>, <?php echo htmlspecialchars($r['state']); ?> • Att: <?php echo $m['attendance']; ?>% • Funds: <?php echo $m['util_pct']; ?>%</div>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-xl bg-rose-600 text-white text-xs font-black flex-shrink-0">
                                <?php echo $m['score']; ?>/100
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>

        <!-- Party-wise Performance Analytics (Shown for MPs) -->
        <?php if (!empty($top_parties)): ?>
            <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm">
                <div class="mb-6">
                    <h2 class="text-xl font-black text-slateNavy">📊 Party-wise Average Performance Score (18th Lok Sabha)</h2>
                    <p class="text-xs text-slate-500">Average Citizens Score & Fund Utilization % across tracked MPs by Political Party</p>
                </div>
                <div class="h-72">
                    <canvas id="partyChart"></canvas>
                </div>
            </div>
        <?php endif; ?>

    </div>
</main>

<?php if (!empty($top_parties)): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('partyChart');
    if (ctx && window.Chart) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_map(function($k, $v) { return "{$k} ({$v['count']})"; }, array_keys($top_parties), $top_parties)); ?>,
                datasets: [
                    {
                        label: 'Avg Citizens Score',
                        data: <?php echo json_encode(array_map(function($v) { return round($v['score_sum'] / max(1, $v['count']), 1); }, array_values($top_parties))); ?>,
                        backgroundColor: '#152B5D',
                        borderRadius: 8
                    },
                    {
                        label: 'Avg Fund Utilization %',
                        data: <?php echo json_encode(array_map(function($v) { return round($v['fund_sum'] / max(1, $v['count']), 1); }, array_values($top_parties))); ?>,
                        backgroundColor: '#E3771C',
                        borderRadius: 8
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: { y: { beginAtZero: true, max: 100 } }
            }
        });
    }
});
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
