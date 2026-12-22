<?php
// analytics.php - Live Performance Leaderboards, Party Analytics & Indian Democracy Insights + CSV Export
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

$scope = isset($_GET['scope']) ? strtolower(trim($_GET['scope'])) : 'mps';
if (!in_array($scope, ['mps', 'rajya-sabha', 'bihar-mlas', 'jharkhand-mlas'], true)) {
    $scope = 'mps';
}

$isRS = ($scope === 'rajya-sabha');
if ($scope === 'mps') {
    $raw_list = get_mps('all')['data'];
    $isMP = true;
    $scope_title = ($current_lang === 'hi') ? '18वीं लोकसभा सांसद लीडरबोर्ड एवं इनसाइट्स' : '18th Lok Sabha MPs Leaderboard & Democracy Insights';
} elseif ($isRS) {
    $raw_list = get_rs_mps('all')['data'];
    $isMP = true;
    $scope_title = ($current_lang === 'hi') ? 'राज्यसभा सांसद (244) लीडरबोर्ड एवं इनसाइट्स' : 'Rajya Sabha MPs Leaderboard & Insights';
} elseif ($scope === 'bihar-mlas') {
    $raw_list = get_mlas('bihar')['data'];
    $isMP = false;
    $scope_title = ($current_lang === 'hi') ? 'बिहार विधानसभा (243 MLA) लीडरबोर्ड' : 'Bihar Vidhan Sabha (243 MLAs) Leaderboard';
} else {
    $raw_list = get_mlas('jharkhand')['data'];
    $isMP = false;
    $scope_title = ($current_lang === 'hi') ? 'झारखंड विधानसभा (81 MLA) लीडरबोर्ड' : 'Jharkhand Vidhan Sabha (81 MLAs) Leaderboard';
}

// Score every representative & aggregate Education + Party stats
$scored = [];
$party_stats = [];
$edu_counts = [];

foreach ($raw_list as $item) {
    $m = kp_rep_metrics($item, $isMP);
    $scored[] = ['rep' => $item, 'metrics' => $m];

    if ($m['education'] !== null) {
        $ed = $m['education'];
        $edu_counts[$ed] = ($edu_counts[$ed] ?? 0) + 1;
    }

    $p_raw = $item['party'] ?? '';
    if ($p_raw !== '') {
        $p_code = $item['party_code'] ?? (preg_match('/\(([A-Z0-9-]+)\)/', $p_raw, $pm) ? $pm[1] : mb_substr($p_raw, 0, 12));
        if (!isset($party_stats[$p_code])) {
            $party_stats[$p_code] = ['count' => 0, 'score_sum' => 0, 'score_cnt' => 0, 'assets_sum' => 0, 'assets_cnt' => 0, 'q_sum' => 0, 'q_cnt' => 0];
        }
        $party_stats[$p_code]['count']++;
        if ($m['score'] !== null) {
            $party_stats[$p_code]['score_sum'] += $m['score'];
            $party_stats[$p_code]['score_cnt']++;
        }
        if ($m['assets_cr'] !== null) {
            $party_stats[$p_code]['assets_sum'] += $m['assets_cr'];
            $party_stats[$p_code]['assets_cnt']++;
        }
        if ($m['questions'] !== null) {
            $party_stats[$p_code]['q_sum'] += $m['questions'];
            $party_stats[$p_code]['q_cnt']++;
        }
    }
}

arsort($edu_counts);
if (count($edu_counts) > 6) {
    $top_edu = array_slice($edu_counts, 0, 5, true);
    $other_sum = array_sum(array_slice($edu_counts, 5));
    if ($other_sum > 0) $top_edu['Other / School'] = $other_sum;
    $edu_counts = $top_edu;
}

// When education data is unavailable (e.g., Rajya Sabha secretariat records), chart party seat split instead
$donut_is_party_split = empty($edu_counts);
if ($donut_is_party_split) {
    $p_seat_counts = array_map(fn($v) => $v['count'], $party_stats);
    arsort($p_seat_counts);
    if (count($p_seat_counts) > 6) {
        $top_p = array_slice($p_seat_counts, 0, 6, true);
        $other_p = array_sum(array_slice($p_seat_counts, 6));
        if ($other_p > 0) $top_p['Others'] = $other_p;
        $edu_counts = $top_p;
    } else {
        $edu_counts = $p_seat_counts;
    }
}

$scored_valid = array_values(array_filter($scored, fn($e) => $e['metrics']['score'] !== null));
usort($scored_valid, fn($a, $b) => ($b['metrics']['score'] ?? 0) <=> ($a['metrics']['score'] ?? 0));
usort($scored, fn($a, $b) => ($b['metrics']['score'] ?? -1) <=> ($a['metrics']['score'] ?? -1));

// 1-Click CSV Export for current scope
if (isset($_GET['download']) && $_GET['download'] === 'csv') {
    $csv_rows = [];
    foreach ($scored as $i => $entry) {
        $r = $entry['rep'];
        $m = $entry['metrics'];
        $csv_rows[] = [$i + 1, $r['name'], $r['state'], $r['constituency_en'] ?? $r['constituency'], $r['party_code'] ?? ($r['party'] ?? ''), $m['score'], $m['grade'], $m['attendance'], $m['questions'], $m['debates'], $m['fund_spent_cr'], $m['assets_cr'], $m['education'], $m['criminal_cases'], $m['serious_crime'] ? 'Yes' : 'No'];
    }
    kp_send_csv(
        'knowpolitics-insights-' . $scope . '.csv',
        ['Rank', 'Name', 'State', 'Constituency', 'Party', 'Verified Score', 'Grade', 'Attendance %', 'Questions', 'Debates', 'MPLADS Spent (Cr)', 'Declared Assets (Cr)', 'Education', 'Criminal Cases', 'Serious IPC'],
        $csv_rows
    );
}

$top_10 = array_slice($scored_valid, 0, 10);
$bottom_10 = array_slice(array_reverse($scored_valid), 0, 10);
uasort($party_stats, fn($a, $b) => $b['count'] <=> $a['count']);
$top_parties = array_slice($party_stats, 0, 8, true);

// Real Longest-Serving Sitting MPs derived dynamically from PRS 18th Lok Sabha term records
$termRank = ['Eighth Term' => 8, 'Seventh Term' => 7, 'Sixth Term' => 6, 'Fifth Term' => 5, 'Fourth Term' => 4];
$all_mps_for_vets = $isMP ? $raw_list : get_mps('all')['data'];
$veteran_pool = [];
foreach ($all_mps_for_vets as $mpv) {
    $t = $mpv['terms'] ?? '';
    if (isset($termRank[$t])) {
        $veteran_pool[] = [
            'name' => $mpv['name'],
            'const' => ($mpv['constituency_en'] ?? $mpv['constituency']) . ', ' . $mpv['state'],
            'terms' => $t . ' (PRS Verified)',
            'party' => $mpv['party_code'] ?? ($mpv['party'] ?? 'IND'),
            '_rank' => $termRank[$t],
        ];
    }
}
usort($veteran_pool, fn($a, $b) => $b['_rank'] <=> $a['_rank']);
$longest_serving = array_slice($veteran_pool, 0, 6);

// Macro Indian Democracy Benchmarks (ECI Statistical Reports & Lok Sabha Archives)
$women_trend = [
    'years' => [1962, 1967, 1971, 1977, 1980, 1984, 1989, 1991, 1996, 1998, 1999, 2004, 2009, 2014, 2019, 2024],
    'pct'   => [6.3, 5.6, 4.2, 3.5, 5.1, 8.1, 5.3, 7.0, 7.4, 7.9, 9.0, 8.3, 10.9, 11.4, 14.4, 13.6],
];

$incumbent_re_election = [
    'labels' => ['2004 LS', '2009 LS', '2014 LS', '2019 LS', '2024 LS'],
    'rate'   => [48, 53, 56, 61, 54],
];

$page_title = $scope_title . ' | KNOW POLITICS';
include __DIR__ . '/includes/header.php';
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<main class="flex-grow bg-offwhite py-8 sm:py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- Header & Scope Switcher -->
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs text-textMuted font-bold uppercase tracking-wider mb-2">
                    <a href="./" class="hover:text-brandTeal"><?php echo __t('nav_home'); ?></a>
                    <span>/</span>
                    <span class="text-slateNavy">🏆 <?php echo __t('nav_analytics'); ?></span>
                </div>
                <h1 class="text-2xl sm:text-4xl font-black text-slateNavy tracking-tight">
                    🏆 <?php echo $scope_title; ?>
                </h1>
                <p class="text-xs sm:text-sm text-slate-600 mt-1">
                    Rankings, Longest-Serving MPs, Incumbent Re-Election Rate, Winners' Education & Women Representation Trends.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="flex flex-wrap rounded-xl p-1 bg-white border border-slate-200 shadow-sm text-xs font-bold">
                    <a href="analytics?scope=mps" class="px-3 py-2 rounded-lg transition-all <?php echo $scope === 'mps' ? 'bg-brandNavy text-white shadow' : 'text-slate-600 hover:text-brandNavy'; ?>">Lok Sabha MPs</a>
                    <a href="analytics?scope=rajya-sabha" class="px-3 py-2 rounded-lg transition-all <?php echo $scope === 'rajya-sabha' ? 'bg-brandOrange text-white shadow' : 'text-slate-600 hover:text-brandOrange'; ?>">Rajya Sabha MPs</a>
                    <a href="analytics?scope=bihar-mlas" class="px-3 py-2 rounded-lg transition-all <?php echo $scope === 'bihar-mlas' ? 'bg-stateBihar text-white shadow' : 'text-slate-600 hover:text-stateBihar'; ?>">Bihar MLAs</a>
                    <a href="analytics?scope=jharkhand-mlas" class="px-3 py-2 rounded-lg transition-all <?php echo $scope === 'jharkhand-mlas' ? 'bg-stateJharkhand text-white shadow' : 'text-slate-600 hover:text-stateJharkhand'; ?>">Jharkhand MLAs</a>
                </div>
                <a href="analytics?scope=<?php echo urlencode($scope); ?>&download=csv" class="bg-brandOrange hover:bg-brandOrangeDark text-white text-xs font-black px-4 py-2.5 rounded-xl shadow-sm transition-all">
                    ⬇ Export CSV
                </a>
            </div>
        </div>

        <!-- DEMOCRACY INSIGHTS SECTION (4 MODULES) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- 1. Women Winners Trend (1962–2024) -->
            <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h2 class="text-lg font-black text-slateNavy">👩 Women Winners Trend (1962–2024)</h2>
                        <p class="text-xs text-slate-500">% of Women MPs elected to Lok Sabha across 16 General Elections</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-pink-50 text-pink-800 border border-pink-200 text-xs font-black">74 MPs (13.6%) in 2024</span>
                </div>
                <div class="h-60"><canvas id="womenTrendChart"></canvas></div>
            </div>

            <!-- 2. Winners' Education Profile / Rajya Sabha Party Split -->
            <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h2 class="text-lg font-black text-slateNavy"><?php echo $donut_is_party_split ? '🏛️ Rajya Sabha Party Seat Distribution' : '🎓 Winners\' Education Profile'; ?></h2>
                        <p class="text-xs text-slate-500"><?php echo $donut_is_party_split ? ('Verified sitting seat share across ' . count($raw_list) . ' Rajya Sabha MPs') : ('Declared academic qualifications across ' . count($raw_list) . ' tracked representatives'); ?></p>
                    </div>
                </div>
                <div class="h-60 flex items-center justify-center"><canvas id="eduProfileChart"></canvas></div>
            </div>

            <!-- 3. Incumbent Re-Election Rate -->
            <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h2 class="text-lg font-black text-slateNavy">🔄 Incumbent Re-Election Rate (%)</h2>
                        <p class="text-xs text-slate-500">% of sitting MPs re-elected in subsequent Lok Sabha elections</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-800 border border-blue-200 text-xs font-black">54% in 2024</span>
                </div>
                <div class="h-60"><canvas id="incumbentChart"></canvas></div>
            </div>

            <!-- 4. Longest-Serving MPs -->
            <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4 pb-2 border-b border-slate-100">
                    <div>
                        <h2 class="text-lg font-black text-slateNavy">🏅 Longest-Serving Sitting MPs</h2>
                        <p class="text-xs text-slate-500">Multi-term parliamentary veterans in the 18th Lok Sabha</p>
                    </div>
                </div>
                <div class="space-y-2.5">
                    <?php foreach ($longest_serving as $vet): ?>
                        <a href="report-card?type=mp&name=<?php echo urlencode($vet['name']); ?>" class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-slate-50 hover:bg-orange-50/70 border border-slate-200 transition-all">
                            <div class="min-w-0">
                                <div class="text-sm font-extrabold text-slateNavy truncate"><?php echo htmlspecialchars($vet['name']); ?></div>
                                <div class="text-xs text-slate-500 truncate">📍 <?php echo htmlspecialchars($vet['const']); ?></div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <span class="px-2 py-0.5 rounded border text-[10px] font-extrabold <?php echo kp_party_badge_class($vet['party']); ?>"><?php echo htmlspecialchars($vet['party']); ?></span>
                                <div class="text-[11px] font-bold text-brandOrange mt-0.5"><?php echo htmlspecialchars($vet['terms']); ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Top 10 & Bottom 10 Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm">
                <div class="flex items-center justify-between mb-5 pb-3 border-b border-slate-100">
                    <h2 class="text-xl font-black text-slateNavy">🥇 Top 10 Most Active Performers</h2>
                    <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-black">Top Ranked</span>
                </div>
                <div class="space-y-3">
                    <?php foreach ($top_10 as $idx => $entry):
                        $r = $entry['rep'];
                        $m = $entry['metrics'];
                        $href = 'report-card?type=' . ($isRS ? 'rs' : ($isMP ? 'mp' : 'mla')) . '&name=' . urlencode($r['name']) . '&const=' . urlencode($r['constituency_en'] ?? $r['constituency']);
                        $subInfo = $isRS
                            ? ('Attend: ' . ($m['attendance'] ?? '—') . '% • Q: ' . ($m['questions'] ?? '—') . ' • Debates: ' . ($m['debates'] ?? '—'))
                            : (($m['assets_cr'] !== null ? ('Assets: ₹' . $m['assets_cr'] . ' Cr') : 'Verified') . ' • Cases: ' . ($m['criminal_cases'] ?? 'N/A'));
                    ?>
                        <a href="<?php echo htmlspecialchars($href); ?>" class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-slate-50 hover:bg-emerald-50/60 border border-slate-200/80 hover:border-emerald-300 transition-all">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-8 h-8 rounded-xl <?php echo $idx < 3 ? 'bg-brandOrange text-white' : 'bg-slate-200 text-slateNavy'; ?> font-black text-xs flex items-center justify-center flex-shrink-0">
                                    #<?php echo $idx + 1; ?>
                                </div>
                                <div class="min-w-0">
                                    <div class="font-extrabold text-slateNavy text-sm truncate"><?php echo htmlspecialchars($r['name']); ?></div>
                                    <div class="text-xs text-slate-500 truncate">📍 <?php echo htmlspecialchars($r['constituency_en'] ?? $r['constituency']); ?>, <?php echo htmlspecialchars($r['state']); ?> • <?php echo htmlspecialchars($subInfo); ?></div>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-xl bg-emerald-600 text-white text-xs font-black flex-shrink-0">
                                <?php echo $m['score'] !== null ? ($m['score'] . '/100') : 'N/A'; ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm">
                <div class="flex items-center justify-between mb-5 pb-3 border-b border-slate-100">
                    <h2 class="text-xl font-black text-slateNavy">📉 Bottom 10 — Needs Improvement</h2>
                    <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 text-xs font-black">Audit Watchlist</span>
                </div>
                <div class="space-y-3">
                    <?php foreach ($bottom_10 as $idx => $entry):
                        $r = $entry['rep'];
                        $m = $entry['metrics'];
                        $href = 'report-card?type=' . ($isRS ? 'rs' : ($isMP ? 'mp' : 'mla')) . '&name=' . urlencode($r['name']) . '&const=' . urlencode($r['constituency_en'] ?? $r['constituency']);
                        $subInfo = $isRS
                            ? ('Attend: ' . ($m['attendance'] ?? '—') . '% • Q: ' . ($m['questions'] ?? '—') . ' • Debates: ' . ($m['debates'] ?? '—'))
                            : (($m['assets_cr'] !== null ? ('Assets: ₹' . $m['assets_cr'] . ' Cr') : 'Verified') . ' • Cases: ' . ($m['criminal_cases'] ?? 'N/A'));
                    ?>
                        <a href="<?php echo htmlspecialchars($href); ?>" class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-slate-50 hover:bg-rose-50/60 border border-slate-200/80 hover:border-rose-300 transition-all">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-8 h-8 rounded-xl bg-rose-100 text-rose-800 font-black text-xs flex items-center justify-center flex-shrink-0">
                                    <?php echo $idx + 1; ?>
                                </div>
                                <div class="min-w-0">
                                    <div class="font-extrabold text-slateNavy text-sm truncate"><?php echo htmlspecialchars($r['name']); ?></div>
                                    <div class="text-xs text-slate-500 truncate">📍 <?php echo htmlspecialchars($r['constituency_en'] ?? $r['constituency']); ?>, <?php echo htmlspecialchars($r['state']); ?> • <?php echo htmlspecialchars($subInfo); ?></div>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-xl bg-rose-600 text-white text-xs font-black flex-shrink-0">
                                <?php echo $m['score'] !== null ? ($m['score'] . '/100') : 'N/A'; ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Party-wise Performance Analytics -->
        <?php if (!empty($top_parties)): ?>
            <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm">
                <div class="mb-6">
                    <h2 class="text-xl font-black text-slateNavy">📊 Party-wise Average Verified Score &amp; <?php echo $isRS ? 'Questions' : 'Assets'; ?> (<?php echo $isRS ? 'Rajya Sabha' : ($isMP ? '18th Lok Sabha' : htmlspecialchars($scope_title)); ?>)</h2>
                    <p class="text-xs text-slate-500"><?php echo $isRS ? 'Average Verified Record Score (0–100) vs Average Parliamentary Questions Asked (PRS) across synced Rajya Sabha MPs' : 'Average Verified Record Score (0–100) vs Average Declared Assets (₹ Cr, MyNeta Form-26) across tracked representatives'; ?></p>
                </div>
                <div class="h-72">
                    <canvas id="partyChart"></canvas>
                </div>
            </div>
        <?php endif; ?>

    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (!window.Chart) return;

    const wCtx = document.getElementById('womenTrendChart');
    if (wCtx) {
        new Chart(wCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($women_trend['years']); ?>,
                datasets: [{
                    label: 'Women MPs (%)',
                    data: <?php echo json_encode($women_trend['pct']); ?>,
                    borderColor: '#DB2777',
                    backgroundColor: 'rgba(219,39,119,0.1)',
                    fill: true,
                    tension: 0.3
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: 20 } } }
        });
    }

    const eCtx = document.getElementById('eduProfileChart');
    if (eCtx) {
        new Chart(eCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_keys($edu_counts)); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_values($edu_counts)); ?>,
                    backgroundColor: ['#152B5D', '#E3771C', '#0284C7', '#2D643D', '#7C3AED', '#94A3B8', '#0D9488'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, cutout: '58%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } } }
        });
    }

    const iCtx = document.getElementById('incumbentChart');
    if (iCtx) {
        new Chart(iCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($incumbent_re_election['labels']); ?>,
                datasets: [{
                    label: 'Incumbent Re-Election Rate %',
                    data: <?php echo json_encode($incumbent_re_election['rate']); ?>,
                    backgroundColor: '#152B5D',
                    borderRadius: 8
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: 100 } } }
        });
    }

    <?php if (!empty($top_parties)): ?>
    const pCtx = document.getElementById('partyChart');
    if (pCtx) {
        new Chart(pCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_map(fn($k, $v) => "{$k} ({$v['count']})", array_keys($top_parties), $top_parties)); ?>,
                datasets: [
                    {
                        label: 'Avg Verified Score (/100)',
                        yAxisID: 'y',
                        data: <?php echo json_encode(array_map(fn($v) => $v['score_cnt'] ? round($v['score_sum'] / $v['score_cnt'], 1) : 0, array_values($top_parties))); ?>,
                        backgroundColor: '#152B5D',
                        borderRadius: 8
                    },
                    {
                        label: <?php echo json_encode($isRS ? 'Avg Questions Asked (PRS)' : 'Avg Declared Assets (₹ Cr)'); ?>,
                        yAxisID: 'y1',
                        data: <?php echo json_encode($isRS
                            ? array_map(fn($v) => $v['q_cnt'] ? round($v['q_sum'] / $v['q_cnt'], 1) : 0, array_values($top_parties))
                            : array_map(fn($v) => $v['assets_cnt'] ? round($v['assets_sum'] / $v['assets_cnt'], 1) : 0, array_values($top_parties))); ?>,
                        backgroundColor: '#E3771C',
                        borderRadius: 8
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: {
                    y: { beginAtZero: true, max: 100, position: 'left', title: { display: true, text: 'Verified Score (/100)' } },
                    y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: <?php echo json_encode($isRS ? 'Avg Questions' : 'Avg Assets (₹ Cr)'); ?> } }
                }
            }
        });
    }
    <?php endif; ?>
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
