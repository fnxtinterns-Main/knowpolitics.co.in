<?php
// compare.php - Head-to-Head 2 or 3 Candidates Comparison Engine + CSV Export
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

$all_mps = get_mps('all')['data'];
$all_mlas = get_mlas('all')['data'];

$catalog = [];
foreach ($all_mps as $m) {
    $mc = $m['constituency_en'] ?? $m['constituency'];
    $catalog[] = [
        'key' => 'mp:' . $m['name'] . '|' . $mc,
        'type' => 'mp',
        'label' => $m['name'] . ' — ' . $mc . ' (MP, ' . $m['state'] . ')',
        'data' => $m
    ];
}
foreach ($all_mlas as $m) {
    $mc = $m['constituency_en'] ?? $m['constituency'];
    $catalog[] = [
        'key' => 'mla:' . $m['name'] . '|' . $mc,
        'type' => 'mla',
        'label' => $m['name'] . ' — ' . $m['constituency'] . ' (MLA, ' . $m['state'] . ')',
        'data' => $m
    ];
}

if (!function_exists('kp_find_in_catalog')) {
function kp_find_in_catalog($catalog, $query_name, $query_type, $default_idx) {
    if ($query_name !== '') {
        $filtered = $query_type
            ? array_values(array_filter($catalog, fn($c) => $c['type'] === $query_type))
            : $catalog;
        $data_list = array_map(fn($c) => $c['data'], $filtered);
        $qConst = '';
        if (strpos($query_name, '|') !== false) {
            list($query_name, $qConst) = explode('|', $query_name, 2);
        }
        $matched = kp_find_representative($data_list, $query_name, $qConst);
        if ($matched) {
            foreach ($filtered as $c) {
                if ($c['data'] === $matched) return $c;
            }
        }
    }
    return ($default_idx !== null && isset($catalog[$default_idx])) ? $catalog[$default_idx] : null;
}
}

$r1_raw = trim($_GET['rep1'] ?? '');
$r2_raw = trim($_GET['rep2'] ?? '');
$r3_raw = trim($_GET['rep3'] ?? '');
$r1_type = strtolower(trim($_GET['rep1_type'] ?? ''));
$r2_type = strtolower(trim($_GET['rep2_type'] ?? ''));
$r3_type = strtolower(trim($_GET['rep3_type'] ?? ''));

if (strpos($r1_raw, ':') !== false) { list($r1_type, $r1_raw) = explode(':', $r1_raw, 2); }
if (strpos($r2_raw, ':') !== false) { list($r2_type, $r2_raw) = explode(':', $r2_raw, 2); }
if (strpos($r3_raw, ':') !== false) { list($r3_type, $r3_raw) = explode(':', $r3_raw, 2); }

$rep1_item = kp_find_in_catalog($catalog, $r1_raw, $r1_type, 10) ?? $catalog[0];
$rep2_item = kp_find_in_catalog($catalog, $r2_raw, $r2_type, 27) ?? $catalog[1];
$rep3_item = ($r3_raw !== '') ? kp_find_in_catalog($catalog, $r3_raw, $r3_type, null) : null;

$selected = [
    ['item' => $rep1_item, 'color' => '#E3771C', 'border' => 'border-brandOrange', 'bg' => 'bg-brandOrange'],
    ['item' => $rep2_item, 'color' => '#152B5D', 'border' => 'border-brandNavy', 'bg' => 'bg-brandNavy'],
];
if ($rep3_item) {
    $selected[] = ['item' => $rep3_item, 'color' => '#2D643D', 'border' => 'border-brandGreen', 'bg' => 'bg-brandGreen'];
}

foreach ($selected as &$s) {
    $s['metrics'] = kp_rep_metrics($s['item']['data'], $s['item']['type'] === 'mp');
}
unset($s);

// 1-Click CSV Download
if (isset($_GET['download']) && $_GET['download'] === 'csv') {
    $csv_rows = [];
    foreach ($selected as $s) {
        $d = $s['item']['data'];
        $m = $s['metrics'];
        $csv_rows[] = [$d['name'], strtoupper($s['item']['type']), $d['state'], $d['constituency_en'] ?? $d['constituency'], $d['party'] ?? '', $m['score'], $m['grade'], $m['attendance'], $m['questions'], $m['debates'], $m['election_result']['winner_pct'] ?? '', $m['assets_cr'], $m['criminal_cases'], $m['education']];
    }
    kp_send_csv(
        'knowpolitics-comparison.csv',
        ['Name', 'House', 'State', 'Constituency', 'Party', 'Verified Score', 'Grade', 'Attendance %', 'Questions', 'Debates', 'Latest Vote %', 'Declared Assets (Cr)', 'Pending Criminal Cases', 'Education'],
        $csv_rows
    );
}

$page_title = 'Compare 2–3 Representatives (Assets, Cases, Education & Score) | KNOW POLITICS';
include __DIR__ . '/includes/header.php';
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<main class="flex-grow bg-offwhite py-8 sm:py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs text-textMuted font-bold uppercase tracking-wider mb-2">
                    <a href="./" class="hover:text-brandTeal"><?php echo __t('nav_home'); ?></a>
                    <span>/</span>
                    <span class="text-slateNavy">⚔️ <?php echo ($current_lang === 'hi') ? '2–3 नेताओं की तुलना' : 'Compare 2–3 Candidates'; ?></span>
                </div>
                <h1 class="text-2xl sm:text-4xl font-black text-slateNavy tracking-tight">
                    ⚔️ <?php echo ($current_lang === 'hi') ? '2 या 3 जनप्रतिनिधियों की सीधी तुलना करें' : 'Compare 2–3 Representatives Side-by-Side'; ?>
                </h1>
                <p class="text-xs sm:text-sm text-slate-600 mt-1">
                    Compare Assets, Criminal Cases, Education, Attendance, Questions, 2024 Vote Share &amp; Verified Score.
                </p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                <a href="compare?rep1=mp:चिराग&rep2=mp:रवि शंकर&rep3=mp:मीसा" class="px-3 py-1.5 rounded-xl bg-white border border-slate-300 hover:border-brandOrange font-bold text-slateNavy shadow-sm">3-Way Bihar Matchup</a>
                <a href="compare?rep1=<?php echo urlencode($rep1_item['key']); ?>&rep2=<?php echo urlencode($rep2_item['key']); ?><?php echo $rep3_item ? '&rep3=' . urlencode($rep3_item['key']) : ''; ?>&download=csv" class="px-3.5 py-1.5 rounded-xl bg-brandOrange text-white font-black shadow-sm">⬇ Export CSV</a>
            </div>
        </div>

        <!-- 3-Slot Selector Form -->
        <form method="GET" action="compare" class="bg-white border border-slate-200 rounded-3xl p-5 sm:p-6 shadow-sm grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-3">
                <label class="block text-xs font-black uppercase text-brandOrange mb-1.5">Candidate A</label>
                <select name="rep1" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-xs font-bold text-slateNavy">
                    <?php foreach ($catalog as $c): ?>
                        <option value="<?php echo htmlspecialchars($c['key']); ?>" <?php echo ($c['key'] === $rep1_item['key']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['label']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="md:col-span-3">
                <label class="block text-xs font-black uppercase text-brandNavy mb-1.5">Candidate B</label>
                <select name="rep2" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-xs font-bold text-slateNavy">
                    <?php foreach ($catalog as $c): ?>
                        <option value="<?php echo htmlspecialchars($c['key']); ?>" <?php echo ($c['key'] === $rep2_item['key']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['label']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="md:col-span-4">
                <label class="block text-xs font-black uppercase text-brandGreen mb-1.5">Candidate C (Optional 3rd)</label>
                <select name="rep3" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-xs font-bold text-slateNavy">
                    <option value="">-- None (2-Way Compare) --</option>
                    <?php foreach ($catalog as $c): ?>
                        <option value="<?php echo htmlspecialchars($c['key']); ?>" <?php echo ($rep3_item && $c['key'] === $rep3_item['key']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['label']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="md:col-span-2">
                <button type="submit" class="w-full bg-brandOrange hover:bg-brandOrangeDark text-white font-black text-sm py-2.5 rounded-xl shadow transition-all">
                    Compare Now
                </button>
            </div>
        </form>

        <!-- Head-to-Head Hero Cards -->
        <?php
        $valid_scores = array_values(array_filter(array_map(fn($s) => $s['metrics']['score'], $selected), fn($v) => $v !== null));
        $top_score = $valid_scores ? max($valid_scores) : null;
        ?>
        <div class="grid grid-cols-1 <?php echo count($selected) === 3 ? 'md:grid-cols-3' : 'md:grid-cols-2'; ?> gap-6">
            <?php foreach ($selected as $s):
                $r = $s['item']['data'];
                $m = $s['metrics'];
                $rtype = $s['item']['type'];
            ?>
                <div class="bg-white border-2 <?php echo $s['border']; ?> rounded-3xl p-5 shadow-sm flex items-center justify-between gap-3 relative">
                    <?php if ($m['score'] !== null && $m['score'] === $top_score): ?>
                        <span class="absolute -top-3 right-5 px-2.5 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-black shadow">🏆 TOP SCORE</span>
                    <?php endif; ?>
                    <div class="flex items-center gap-3 min-w-0">
                        <?php if (!empty($r['image'])): ?>
                            <img src="<?php echo htmlspecialchars($r['image']); ?>" alt="" loading="lazy" class="w-14 h-16 rounded-2xl object-cover border-2 border-slate-200 flex-shrink-0">
                        <?php else: ?>
                            <div class="w-14 h-16 rounded-2xl <?php echo $s['bg']; ?> text-white font-black text-xl flex items-center justify-center flex-shrink-0">
                                <?php echo htmlspecialchars(kp_avatar_initials($r['name'])); ?>
                            </div>
                        <?php endif; ?>
                        <div class="min-w-0">
                            <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded bg-slate-100 text-slate-700"><?php echo strtoupper($rtype); ?> • <?php echo htmlspecialchars($r['state']); ?></span>
                            <h2 class="text-base font-black text-slateNavy truncate mt-1"><?php echo htmlspecialchars($r['name']); ?></h2>
                            <div class="text-xs font-bold text-brandTeal truncate">📍 <?php echo htmlspecialchars($r['constituency_en'] ?? $r['constituency']); ?></div>
                            <a href="report-card?type=<?php echo $rtype; ?>&name=<?php echo urlencode($r['name']); ?>&const=<?php echo urlencode($r['constituency_en'] ?? $r['constituency']); ?>" class="inline-block mt-1 text-[11px] font-bold text-brandNavy hover:underline">Full Report Card →</a>
                        </div>
                    </div>
                    <div class="text-center flex-shrink-0 bg-slate-50 px-3 py-2 rounded-2xl border border-slate-200">
                        <div class="text-2xl font-black text-slateNavy"><?php echo $m['score'] !== null ? $m['score'] : 'N/A'; ?></div>
                        <div class="text-[10px] font-black text-brandOrange uppercase">Grade <?php echo $m['grade']; ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Comparison Table + Chart -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 bg-white border border-slate-200 rounded-3xl p-6 shadow-sm overflow-x-auto">
                <h3 class="text-lg font-black text-slateNavy mb-4">📋 Parameter-by-Parameter Comparison</h3>
                <table class="w-full text-xs sm:text-sm min-w-[540px]">
                    <thead>
                        <tr class="border-b border-slate-200 text-[11px] uppercase text-slate-500">
                            <th class="text-left py-3">Parameter</th>
                            <?php foreach ($selected as $s): ?>
                                <th class="text-center py-3 text-slateNavy"><?php echo htmlspecialchars($s['item']['data']['name']); ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-semibold">
                        <?php
                        $affDetAll = kp_load_json_cached('data/affidavit_details.json');
                        $params = [
                            ['Verified Record Score', fn($s) => $s['metrics']['score'] !== null ? ($s['metrics']['score'] . '/100') : 'Pending Sync'],
                            ['Latest Mandate Vote Share (ECI)', fn($s) => !empty($s['metrics']['election_result']['winner_pct']) ? ($s['metrics']['election_result']['winner_pct'] . '%') : 'Pending Sync'],
                            ['Latest Victory Margin', fn($s) => !empty($s['metrics']['election_result']['margin_votes']) ? (number_format((int)$s['metrics']['election_result']['margin_votes']) . ' votes') : 'Pending Sync'],
                            ['Questions Asked (PRS)', fn($s) => $s['metrics']['questions'] !== null ? $s['metrics']['questions'] : 'See Sansad / PRS'],
                            ['MPLADS Expenditure (MoSPI)', fn($s) => $s['metrics']['fund_spent_cr'] !== null ? ('₹' . $s['metrics']['fund_spent_cr'] . ' Cr' . (!empty($s['metrics']['fund_allocated_cr']) ? ' / ₹' . $s['metrics']['fund_allocated_cr'] . ' Cr' : '')) : 'N/A'],
                            ['Pending Criminal Cases (ECI)', fn($s) => $s['metrics']['criminal_cases'] === null ? 'Pending Sync' : ($s['metrics']['criminal_cases'] === 0 ? 'Clean (0)' : $s['metrics']['criminal_cases'] . ' Case(s)' . (!empty($s['metrics']['serious_crime']) ? ' [Serious]' : ''))],
                            ['Declared Assets (MyNeta)', fn($s) => $s['metrics']['assets_cr'] !== null ? ('₹' . $s['metrics']['assets_cr'] . ' Cr') : 'Pending Sync'],
                            ['Liabilities (MyNeta)', fn($s) => $s['metrics']['liabilities_cr'] !== null ? ('₹' . $s['metrics']['liabilities_cr'] . ' Cr') : 'Pending Sync'],
                            ['Self Profession (Form-26)', fn($s) => ($affDetAll[$s['metrics']['myneta_url']]['profession'] ?? '') ?: '—'],
                            ['Education (ECI Form-26)', fn($s) => $s['metrics']['education'] ?? 'Pending Sync'],
                        ];
                        foreach ($params as $p):
                        ?>
                            <tr class="hover:bg-slate-50">
                                <td class="py-3 text-slate-600"><?php echo $p[0]; ?></td>
                                <?php foreach ($selected as $s): ?>
                                    <td class="py-3 text-center text-slateNavy"><?php echo htmlspecialchars((string)$p[1]($s)); ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="lg:col-span-5 bg-white border border-slate-200 rounded-3xl p-6 shadow-sm">
                <h3 class="text-lg font-black text-slateNavy mb-4">📊 Visual Performance Comparison</h3>
                <div class="h-80"><canvas id="compareChart"></canvas></div>
            </div>
        </div>

    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('compareChart');
    if (ctx && window.Chart) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Verified Score', 'Vote Share %', 'Assets (Cr, capped 100)'],
                datasets: <?php echo json_encode(array_map(function($s) {
                    $m = $s['metrics'];
                    $vp = (float)($m['election_result']['winner_pct'] ?? 0);
                    return [
                        'label' => $s['item']['data']['name'],
                        'data' => [(int)($m['score'] ?? 0), $vp, min(100, (float)($m['assets_cr'] ?? 0))],
                        'backgroundColor' => $s['color'],
                        'borderRadius' => 6
                    ];
                }, $selected)); ?>
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, max: 100 } } }
        });
    }
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
