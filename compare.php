<?php
// compare.php - Head-to-Head "Neta vs Neta" Comparison Engine
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

$all_mps = get_mps('all')['data'];
$all_mlas = get_mlas('all')['data'];

// Build unified selectable catalog
$catalog = [];
foreach ($all_mps as $m) {
    $catalog[] = [
        'key' => 'mp:' . $m['name'],
        'type' => 'mp',
        'label' => $m['name'] . ' — ' . ($m['constituency_en'] ?? $m['constituency']) . ' (MP, ' . $m['state'] . ')',
        'data' => $m
    ];
}
foreach ($all_mlas as $m) {
    $catalog[] = [
        'key' => 'mla:' . $m['name'],
        'type' => 'mla',
        'label' => $m['name'] . ' — ' . $m['constituency'] . ' (MLA, ' . $m['state'] . ')',
        'data' => $m
    ];
}

function kp_find_in_catalog($catalog, $query_name, $query_type, $default_idx) {
    if ($query_name !== '') {
        $filtered = $query_type
            ? array_values(array_filter($catalog, fn($c) => $c['type'] === $query_type))
            : $catalog;
        $data_list = array_map(fn($c) => $c['data'], $filtered);
        $matched = kp_find_representative($data_list, $query_name);
        if ($matched) {
            foreach ($filtered as $c) {
                if ($c['data'] === $matched) return $c;
            }
        }
    }
    return $catalog[$default_idx] ?? $catalog[0];
}

// Parse GET params (supports either rep1=mp:Name or rep1=Name&rep1_type=mp)
$r1_raw = trim($_GET['rep1'] ?? '');
$r2_raw = trim($_GET['rep2'] ?? '');
$r1_type = strtolower(trim($_GET['rep1_type'] ?? ''));
$r2_type = strtolower(trim($_GET['rep2_type'] ?? ''));

if (strpos($r1_raw, ':') !== false) { list($r1_type, $r1_raw) = explode(':', $r1_raw, 2); }
if (strpos($r2_raw, ':') !== false) { list($r2_type, $r2_raw) = explode(':', $r2_raw, 2); }

$rep1_item = kp_find_in_catalog($catalog, $r1_raw, $r1_type, 10); // Default: Chirag Paswan (Hajipur)
$rep2_item = kp_find_in_catalog($catalog, $r2_raw, $r2_type, 27); // Default: Ravi Shankar Prasad (Patna Sahib)

$r1 = $rep1_item['data'];
$r2 = $rep2_item['data'];
$m1 = kp_rep_metrics($r1, $rep1_item['type'] === 'mp');
$m2 = kp_rep_metrics($r2, $rep2_item['type'] === 'mp');

include __DIR__ . '/includes/header.php';
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<main class="flex-grow bg-offwhite py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Header -->
        <div class="mb-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs text-textMuted font-bold uppercase tracking-wider mb-2">
                    <a href="./" class="hover:text-brandTeal"><?php echo __t('nav_home'); ?></a>
                    <span>/</span>
                    <span class="text-slateNavy">⚔️ <?php echo ($current_lang === 'hi') ? 'नेता बनाम नेता तुलना' : 'Neta vs Neta Comparison'; ?></span>
                </div>
                <h1 class="text-3xl sm:text-4xl font-black text-slateNavy tracking-tight">
                    ⚔️ <?php echo ($current_lang === 'hi') ? 'दो जनप्रतिनिधियों की सीधी तुलना करें' : 'Compare Representatives Head-to-Head'; ?>
                </h1>
                <p class="text-sm text-slate-600 mt-1">
                    Compare Attendance, Parliamentary Questions, MPLADS/MLALADS Fund Utilization, Assets & Citizens Score side-by-side.
                </p>
            </div>
            <!-- Popular Matchups -->
            <div class="flex flex-wrap gap-2 text-xs">
                <a href="compare?rep1=mp:चिराग&rep2=mp:रवि शंकर" class="px-3 py-1.5 rounded-xl bg-white border border-slate-300 hover:border-brandOrange font-bold text-slateNavy shadow-sm">Hajipur vs Patna Sahib</a>
                <a href="compare?rep1=mp:संजय सेठ&rep2=mp:निशिकान्त" class="px-3 py-1.5 rounded-xl bg-white border border-slate-300 hover:border-brandOrange font-bold text-slateNavy shadow-sm">Ranchi vs Godda</a>
            </div>
        </div>

        <!-- Selector Form -->
        <form method="GET" action="compare" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm mb-8 grid grid-cols-1 md:grid-cols-11 gap-4 items-end">
            <div class="md:col-span-5">
                <label class="block text-xs font-black uppercase text-brandOrange mb-1.5">Representative A</label>
                <select name="rep1" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm font-bold text-slateNavy focus:outline-none focus:border-brandOrange">
                    <?php foreach ($catalog as $c): ?>
                        <option value="<?php echo htmlspecialchars($c['key']); ?>" <?php echo ($c['key'] === $rep1_item['key']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['label']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="md:col-span-1 text-center font-black text-xl text-slate-400 pb-2">VS</div>

            <div class="md:col-span-5 flex gap-3 items-end">
                <div class="flex-1">
                    <label class="block text-xs font-black uppercase text-brandNavy mb-1.5">Representative B</label>
                    <select name="rep2" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm font-bold text-slateNavy focus:outline-none focus:border-brandNavy">
                        <?php foreach ($catalog as $c): ?>
                            <option value="<?php echo htmlspecialchars($c['key']); ?>" <?php echo ($c['key'] === $rep2_item['key']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['label']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="bg-brandOrange hover:bg-brandOrangeDark text-white font-black text-sm px-6 py-3 rounded-xl shadow transition-all flex-shrink-0">
                    Compare
                </button>
            </div>
        </form>

        <!-- Head-to-Head Hero Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <?php foreach ([[$r1, $m1, $rep1_item['type'], 'border-brandOrange', 'bg-brandOrange'], [$r2, $m2, $rep2_item['type'], 'border-brandNavy', 'bg-brandNavy']] as $idx => $pair):
                list($r, $m, $rtype, $bdr, $bg) = $pair;
                $other_score = ($idx === 0) ? $m2['score'] : $m1['score'];
                $is_winner = $m['score'] > $other_score;
            ?>
                <div class="bg-white border-2 <?php echo $bdr; ?> rounded-3xl p-6 shadow-sm flex items-center justify-between gap-4 relative">
                    <?php if ($is_winner): ?>
                        <span class="absolute -top-3 right-6 px-3 py-1 rounded-full bg-emerald-600 text-white text-[11px] font-black shadow">🏆 HIGHER CITIZENS SCORE</span>
                    <?php endif; ?>
                    <div class="flex items-center gap-4 min-w-0">
                        <?php if (!empty($r['image'])): ?>
                            <img src="<?php echo htmlspecialchars($r['image']); ?>" alt="" class="w-16 h-20 rounded-2xl object-cover border-2 border-slate-200 flex-shrink-0">
                        <?php else: ?>
                            <div class="w-16 h-20 rounded-2xl <?php echo $bg; ?> text-white font-black text-2xl flex items-center justify-center flex-shrink-0">
                                <?php echo htmlspecialchars(kp_avatar_initials($r['name'])); ?>
                            </div>
                        <?php endif; ?>
                        <div class="min-w-0">
                            <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded bg-slate-100 text-slate-700"><?php echo strtoupper($rtype); ?> • <?php echo htmlspecialchars($r['state']); ?></span>
                            <h2 class="text-xl font-black text-slateNavy truncate mt-1"><?php echo htmlspecialchars($r['name']); ?></h2>
                            <div class="text-xs font-bold text-brandTeal truncate">📍 <?php echo htmlspecialchars($r['constituency_en'] ?? $r['constituency']); ?></div>
                            <a href="report-card?type=<?php echo $rtype; ?>&name=<?php echo urlencode($r['name']); ?>" class="inline-block mt-2 text-xs font-bold text-brandNavy hover:underline">Full Report Card →</a>
                        </div>
                    </div>
                    <div class="text-center flex-shrink-0 bg-slate-50 px-4 py-3 rounded-2xl border border-slate-200">
                        <div class="text-3xl font-black text-slateNavy"><?php echo $m['score']; ?></div>
                        <div class="text-[10px] font-black text-brandOrange uppercase">Grade <?php echo $m['grade']; ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Comparison Table + Chart -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 bg-white border border-slate-200 rounded-3xl p-6 shadow-sm overflow-x-auto">
                <h3 class="text-lg font-black text-slateNavy mb-4">📋 Metric-by-Metric Breakdown</h3>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <th class="text-left py-3">Parameter</th>
                            <th class="text-center py-3 text-brandOrange"><?php echo htmlspecialchars($r1['name']); ?></th>
                            <th class="text-center py-3 text-brandNavy"><?php echo htmlspecialchars($r2['name']); ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-semibold">
                        <?php
                        $rows = [
                            ['Citizens Score', $m1['score'] . '/100', $m2['score'] . '/100', $m1['score'] <=> $m2['score']],
                            ['Session Attendance', $m1['attendance'] . '%', $m2['attendance'] . '%', $m1['attendance'] <=> $m2['attendance']],
                            ['Questions Asked', $m1['questions'], $m2['questions'], $m1['questions'] <=> $m2['questions']],
                            ['Debates Participated', $m1['debates'], $m2['debates'], $m1['debates'] <=> $m2['debates']],
                            ['Fund Utilization', $m1['util_pct'] . '% (₹' . $m1['spent_cr'] . ' Cr)', $m2['util_pct'] . '% (₹' . $m2['spent_cr'] . ' Cr)', $m1['util_pct'] <=> $m2['util_pct']],
                            ['Pending Criminal Cases', $m1['criminal_cases'], $m2['criminal_cases'], $m2['criminal_cases'] <=> $m1['criminal_cases']],
                            ['Declared Assets', '₹' . $m1['assets_cr'] . ' Cr', '₹' . $m2['assets_cr'] . ' Cr', 0],
                            ['Education', $m1['education'], $m2['education'], 0],
                        ];
                        foreach ($rows as $row):
                        ?>
                            <tr class="hover:bg-slate-50">
                                <td class="py-3 text-slate-600"><?php echo $row[0]; ?></td>
                                <td class="py-3 text-center <?php echo $row[3] > 0 ? 'text-emerald-700 font-black bg-emerald-50/50 rounded-lg' : 'text-slateNavy'; ?>">
                                    <?php echo htmlspecialchars((string)$row[1]); ?> <?php echo $row[3] > 0 ? '✓' : ''; ?>
                                </td>
                                <td class="py-3 text-center <?php echo $row[3] < 0 ? 'text-emerald-700 font-black bg-emerald-50/50 rounded-lg' : 'text-slateNavy'; ?>">
                                    <?php echo htmlspecialchars((string)$row[2]); ?> <?php echo $row[3] < 0 ? '✓' : ''; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="lg:col-span-5 bg-white border border-slate-200 rounded-3xl p-6 shadow-sm">
                <h3 class="text-lg font-black text-slateNavy mb-4">📊 Visual Performance Radar</h3>
                <div class="h-80">
                    <canvas id="compareChart"></canvas>
                </div>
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
                labels: ['Citizens Score', 'Attendance %', 'Fund Util %', 'Questions', 'Debates'],
                datasets: [
                    {
                        label: <?php echo json_encode($r1['name']); ?>,
                        data: [<?php echo $m1['score']; ?>, <?php echo $m1['attendance']; ?>, <?php echo $m1['util_pct']; ?>, <?php echo min(100, $m1['questions']); ?>, <?php echo min(100, $m1['debates']); ?>],
                        backgroundColor: '#E3771C',
                        borderRadius: 6
                    },
                    {
                        label: <?php echo json_encode($r2['name']); ?>,
                        data: [<?php echo $m2['score']; ?>, <?php echo $m2['attendance']; ?>, <?php echo $m2['util_pct']; ?>, <?php echo min(100, $m2['questions']); ?>, <?php echo min(100, $m2['debates']); ?>],
                        backgroundColor: '#152B5D',
                        borderRadius: 6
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

<?php include __DIR__ . '/includes/footer.php'; ?>
