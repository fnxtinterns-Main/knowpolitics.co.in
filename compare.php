<?php
// compare.php - Head-to-Head 2 or 3 Candidates Comparison Engine + CSV Export
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

$all_mps = get_mps('all')['data'];
$all_mlas = get_mlas('all')['data'];
$all_rs = get_rs_mps('all')['data'];

if (!function_exists('kp_format_compare_item')) {
function kp_format_compare_item($m, $type) {
    $mc = $m['constituency_en'] ?? $m['constituency'];
    $houseTag = $type === 'rs' ? 'RS MP' : ($type === 'mla' ? 'MLA' : 'MP');
    return [
        'key' => $type . ':' . $m['name'] . '|' . $mc,
        'type' => $type,
        'label' => $m['name'] . ' — ' . ($type === 'mla' ? $m['constituency'] : $mc) . " ({$houseTag}, " . $m['state'] . ')',
        'data' => $m
    ];
}
}

if (!function_exists('kp_resolve_compare_item')) {
function kp_resolve_compare_item($raw, $all_mps, $all_mlas, $all_rs, $default_idx) {
    $raw = trim((string)$raw);
    if ($raw !== '') {
        $type = '';
        if (strpos($raw, ':') !== false) {
            list($type, $raw) = explode(':', $raw, 2);
            $type = strtolower(trim($type));
        }
        $qConst = '';
        if (strpos($raw, '|') !== false) {
            list($raw, $qConst) = explode('|', $raw, 2);
        }
        $pools = match ($type) {
            'mp' => [['type' => 'mp', 'list' => $all_mps]],
            'mla' => [['type' => 'mla', 'list' => $all_mlas]],
            'rs' => [['type' => 'rs', 'list' => $all_rs]],
            default => [
                ['type' => 'mp', 'list' => $all_mps],
                ['type' => 'mla', 'list' => $all_mlas],
                ['type' => 'rs', 'list' => $all_rs],
            ],
        };
        foreach ($pools as $pool) {
            $matched = kp_find_representative($pool['list'], $raw, $qConst);
            if ($matched) {
                return kp_format_compare_item($matched, $pool['type']);
            }
        }
    }
    if ($default_idx !== null && isset($all_mps[$default_idx])) {
        return kp_format_compare_item($all_mps[$default_idx], 'mp');
    }
    return null;
}
}

$rep1_item = kp_resolve_compare_item($_GET['rep1'] ?? '', $all_mps, $all_mlas, $all_rs, 10) ?? kp_format_compare_item($all_mps[0], 'mp');
$rep2_item = kp_resolve_compare_item($_GET['rep2'] ?? '', $all_mps, $all_mlas, $all_rs, 27) ?? kp_format_compare_item($all_mps[1], 'mp');
$rep3_item = kp_resolve_compare_item($_GET['rep3'] ?? '', $all_mps, $all_mlas, $all_rs, null);

$selected = [
    ['item' => $rep1_item, 'color' => '#E3771C', 'border' => 'border-brandOrange', 'bg' => 'bg-brandOrange'],
    ['item' => $rep2_item, 'color' => '#152B5D', 'border' => 'border-brandNavy', 'bg' => 'bg-brandNavy'],
];
if ($rep3_item) {
    $selected[] = ['item' => $rep3_item, 'color' => '#2D643D', 'border' => 'border-brandGreen', 'bg' => 'bg-brandGreen'];
}

foreach ($selected as &$s) {
    $s['metrics'] = kp_rep_metrics($s['item']['data'], $s['item']['type'] !== 'mla');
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
                <a href="compare?rep1=rs:Mallikarjun Kharge|Karnataka (RS %231)&rep2=rs:JAGAT PRAKASH NADDA|Gujarat (RS %233)" class="px-3 py-1.5 rounded-xl bg-white border border-slate-300 hover:border-brandOrange font-bold text-slateNavy shadow-sm">RS Floor Leaders</a>
                <a href="compare?rep1=<?php echo urlencode($rep1_item['key']); ?>&rep2=<?php echo urlencode($rep2_item['key']); ?><?php echo $rep3_item ? '&rep3=' . urlencode($rep3_item['key']) : ''; ?>&download=csv" class="px-3.5 py-1.5 rounded-xl bg-brandOrange text-white font-black shadow-sm">⬇ Export CSV</a>
            </div>
        </div>

        <!-- 3-Slot Live Search Selector Form (MPs, MLAs & Rajya Sabha MPs) -->
        <form method="GET" action="compare" id="compare-picker-form" class="bg-white border border-slate-200 rounded-3xl p-5 sm:p-6 shadow-sm grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-3 relative">
                <label class="block text-xs font-black uppercase text-brandOrange mb-1.5">Candidate A</label>
                <input type="hidden" name="rep1" id="cmp-val-1" value="<?php echo htmlspecialchars($rep1_item['key']); ?>">
                <input type="text" id="cmp-search-1" autocomplete="off" value="<?php echo htmlspecialchars($rep1_item['label']); ?>" placeholder="Search MP, MLA, or RS MP..." class="cmp-search-input w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-xs font-bold text-slateNavy focus:outline-none focus:border-brandOrange" data-slot="1">
                <div id="cmp-drop-1" class="hidden absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-2xl shadow-2xl z-40 max-h-72 overflow-y-auto"></div>
            </div>

            <div class="md:col-span-3 relative">
                <label class="block text-xs font-black uppercase text-brandNavy mb-1.5">Candidate B</label>
                <input type="hidden" name="rep2" id="cmp-val-2" value="<?php echo htmlspecialchars($rep2_item['key']); ?>">
                <input type="text" id="cmp-search-2" autocomplete="off" value="<?php echo htmlspecialchars($rep2_item['label']); ?>" placeholder="Search MP, MLA, or RS MP..." class="cmp-search-input w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-xs font-bold text-slateNavy focus:outline-none focus:border-brandNavy" data-slot="2">
                <div id="cmp-drop-2" class="hidden absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-2xl shadow-2xl z-40 max-h-72 overflow-y-auto"></div>
            </div>

            <div class="md:col-span-4 relative">
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-black uppercase text-brandGreen">Candidate C (Optional 3rd)</label>
                    <button type="button" id="cmp-clear-3" class="text-[11px] font-bold text-slate-400 hover:text-rose-600 <?php echo $rep3_item ? '' : 'hidden'; ?>">✕ Clear 3rd</button>
                </div>
                <input type="hidden" name="rep3" id="cmp-val-3" value="<?php echo $rep3_item ? htmlspecialchars($rep3_item['key']) : ''; ?>">
                <input type="text" id="cmp-search-3" autocomplete="off" value="<?php echo $rep3_item ? htmlspecialchars($rep3_item['label']) : ''; ?>" placeholder="Optional: type name, seat, or PIN..." class="cmp-search-input w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-xs font-bold text-slateNavy focus:outline-none focus:border-brandGreen" data-slot="3">
                <div id="cmp-drop-3" class="hidden absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-2xl shadow-2xl z-40 max-h-72 overflow-y-auto"></div>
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
                            ['Latest Mandate Vote Share (ECI)', fn($s) => !empty($s['metrics']['election_result']['winner_pct']) ? ($s['metrics']['election_result']['winner_pct'] . '%') : ($s['item']['type'] === 'rs' ? 'Elected by MLAs / Nominated' : 'Pending Sync')],
                            ['Latest Victory Margin', fn($s) => !empty($s['metrics']['election_result']['margin_votes']) ? (number_format((int)$s['metrics']['election_result']['margin_votes']) . ' votes') : ($s['item']['type'] === 'rs' ? ((!empty($s['item']['data']['term_start']) ? $s['item']['data']['term_start'] : '—') . ' → ' . (!empty($s['item']['data']['term_end']) ? $s['item']['data']['term_end'] : '—')) : 'Pending Sync')],
                            ['Attendance (PRS)', fn($s) => $s['metrics']['attendance'] !== null ? ($s['metrics']['attendance'] . '%') : 'See Sansad / PRS'],
                            ['Questions Asked (PRS)', fn($s) => $s['metrics']['questions'] !== null ? $s['metrics']['questions'] : 'See Sansad / PRS'],
                            ['Debates Participated (PRS)', fn($s) => $s['metrics']['debates'] !== null ? $s['metrics']['debates'] : 'See Sansad / PRS'],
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
    const clear3 = document.getElementById('cmp-clear-3');
    const val3 = document.getElementById('cmp-val-3');
    const search3 = document.getElementById('cmp-search-3');
    if (clear3 && val3 && search3) {
        clear3.addEventListener('click', () => {
            val3.value = '';
            search3.value = '';
            clear3.classList.add('hidden');
        });
    }

    const esc = (str) => String(str ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');

    document.querySelectorAll('.cmp-search-input').forEach((input) => {
        const slot = input.dataset.slot;
        const hiddenInput = document.getElementById('cmp-val-' + slot);
        const drop = document.getElementById('cmp-drop-' + slot);
        let timer = null;

        input.addEventListener('focus', () => input.select());
        input.addEventListener('input', () => {
            const q = input.value.trim();
            hiddenInput.value = q;
            if (slot === '3' && clear3) {
                clear3.classList.toggle('hidden', q === '');
            }
            clearTimeout(timer);
            if (q.length < 2) {
                drop.classList.add('hidden');
                drop.innerHTML = '';
                return;
            }
            timer = setTimeout(() => {
                fetch('api/search?q=' + encodeURIComponent(q))
                    .then((r) => r.json())
                    .then((data) => {
                        const list = data.results || [];
                        if (!list.length) {
                            drop.innerHTML = '<div class="px-4 py-3 text-xs text-slate-500">No matching representative found.</div>';
                            drop.classList.remove('hidden');
                            return;
                        }
                        drop.innerHTML = list.map((item) => `
                            <button type="button" class="cmp-pick-btn w-full text-left flex items-center justify-between gap-2 px-3.5 py-2.5 hover:bg-orange-50/70 border-b border-slate-100 last:border-0"
                                data-key="${esc(item.compare_key)}"
                                data-label="${esc(item.name + ' — ' + item.constituency + ' (' + item.type + ', ' + item.state + ')')}">
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold text-slateNavy truncate">${esc(item.name)}</div>
                                    <div class="text-[11px] text-slate-500 truncate">${esc(item.constituency)}, ${esc(item.state)} • ${esc(item.type)}</div>
                                </div>
                                <span class="text-[10px] font-black px-2 py-0.5 rounded bg-slate-100 text-brandNavy flex-shrink-0">${item.score !== null ? esc(item.score + '/100') : esc(item.grade)}</span>
                            </button>
                        `).join('');
                        drop.classList.remove('hidden');
                        drop.querySelectorAll('.cmp-pick-btn').forEach((btn) => {
                            btn.addEventListener('click', () => {
                                hiddenInput.value = btn.dataset.key;
                                input.value = btn.dataset.label;
                                drop.classList.add('hidden');
                                if (slot === '3' && clear3) clear3.classList.remove('hidden');
                            });
                        });
                    })
                    .catch(() => drop.classList.add('hidden'));
            }, 220);
        });

        document.addEventListener('click', (e) => {
            if (!input.contains(e.target) && !drop.contains(e.target)) {
                drop.classList.add('hidden');
            }
        });
    });

    const ctx = document.getElementById('compareChart');
    if (ctx && window.Chart) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Verified Score', 'Vote Share %', 'Attendance %', 'Assets (Cr, capped 100)'],
                datasets: <?php echo json_encode(array_map(function($s) {
                    $m = $s['metrics'];
                    $vp = (float)($m['election_result']['winner_pct'] ?? 0);
                    return [
                        'label' => $s['item']['data']['name'],
                        'data' => [(int)($m['score'] ?? 0), $vp, (int)($m['attendance'] ?? 0), min(100, (float)($m['assets_cr'] ?? 0))],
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
