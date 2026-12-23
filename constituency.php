<?php
// constituency.php - 100% Real Verified Constituency Profile (2024 ECI Results, LS-VS Mapping, Similar Seats & CSV)
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

$all_mps = get_mps('all')['data'];
$query_const = trim($_GET['const'] ?? '');
$query_state = trim($_GET['state'] ?? '');

$mp = kp_find_representative($all_mps, '', $query_const ?: 'Patna Sahib', $query_state);
if (!$mp) {
    $mp = $all_mps[0];
}

$const_en = $mp['constituency_en'] ?? $mp['constituency'];
$const_hi = $mp['constituency'] ?? $const_en;
$state = $mp['state'] ?? 'India';
$category = $mp['category'] ?? 'General';
$hierarchy = kp_get_constituency_hierarchy($mp, true);
$e24 = $mp['election_2024'] ?? null;

$hist = kp_lookup_const_map('data/const_history.json', 'history', $state, $const_en);
$hist_elections = $hist['elections'] ?? [];
$hist_timeline = $hist['timeline'] ?? [];

// 1-Click CSV Download (Strictly real verified 1962-2024 ECI + Affidavit record)
if (isset($_GET['download']) && $_GET['download'] === 'csv') {
    $h24 = $hist_elections['2024'] ?? [];
    $rows = [[
        $const_en,
        $state,
        $category,
        2024,
        '18th Lok Sabha',
        $mp['name'],
        $mp['party_code'] ?? ($mp['party'] ?? ''),
        $e24['winner_votes'] ?? ($h24['winner_votes'] ?? ''),
        $e24['winner_pct'] ?? ($h24['winner_pct'] ?? ''),
        $e24['runner_up'] ?? ($h24['runner_up'] ?? ''),
        $e24['runner_up_party'] ?? ($h24['runner_party'] ?? ''),
        $e24['runner_up_votes'] ?? ($h24['runner_votes'] ?? ''),
        $e24['margin_votes'] ?? ($h24['margin_votes'] ?? ''),
        $e24['margin_pct'] ?? ($h24['margin_pct'] ?? ''),
        $e24['poll_pct'] ?? ($h24['turnout_pct'] ?? ''),
        $h24['nota_votes'] ?? '',
        $h24['nota_pct'] ?? '',
        $mp['assets_cr'] ?? '',
        $mp['criminal_cases'] ?? '',
        $mp['education'] ?? ''
    ]];
    foreach ($hist_elections as $yr => $er) {
        if ((string)$yr === '2024') continue;
        $rows[] = [
            $const_en,
            $state,
            $category,
            (int)$yr,
            'Historical General Election',
            $er['winner'] ?? '',
            $er['winner_party'] ?? '',
            $er['winner_votes'] ?? '',
            $er['winner_pct'] ?? '',
            $er['runner_up'] ?? '',
            $er['runner_party'] ?? '',
            $er['runner_votes'] ?? '',
            $er['margin_votes'] ?? '',
            $er['margin_pct'] ?? '',
            $er['turnout_pct'] ?? '',
            $er['nota_votes'] ?? '',
            $er['nota_pct'] ?? '',
            '', '', ''
        ];
    }
    kp_send_csv(
        'knowpolitics-' . $const_en . '-history-1962-2024.csv',
        ['Constituency', 'State', 'Category', 'Year', 'Lok Sabha', 'Winner', 'Party', 'Winner Votes', 'Vote Share %', 'Runner-Up', 'Runner-Up Party', 'Runner-Up Votes', 'Margin Votes', 'Margin %', 'Turnout %', 'NOTA Votes', 'NOTA %', 'Assets (Cr)', 'Criminal Cases', 'Education'],
        $rows
    );
}

// Similar Seats (same state & category, or comparable 2024 margin)
$similar_seats = [];
foreach ($all_mps as $cand) {
    $c_name = $cand['constituency_en'] ?? $cand['constituency'];
    if (strcasecmp($c_name, $const_en) === 0 && strcasecmp($cand['state'], $state) === 0) continue;
    $score_sim = 0;
    if (strcasecmp($cand['state'], $state) === 0) $score_sim += 3;
    if (strcasecmp($cand['category'] ?? 'General', $category) === 0) $score_sim += 2;
    if (!empty($cand['election_2024']) && $e24) {
        if (abs((float)$cand['election_2024']['margin_pct'] - (float)$e24['margin_pct']) <= 5) $score_sim += 2;
    }
    if ($score_sim >= 3) {
        $cand['_sim'] = $score_sim;
        $similar_seats[] = $cand;
    }
}
usort($similar_seats, fn($a, $b) => $b['_sim'] <=> $a['_sim']);
$similar_seats = array_slice($similar_seats, 0, 6);

$page_title = "{$const_en} ({$state}) — Verified Constituency Profile & 2024 ECI Result | KNOW POLITICS";
include __DIR__ . '/includes/header.php';
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<main class="flex-grow bg-offwhite py-8 sm:py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <!-- Header & Selector -->
        <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 text-xs text-textMuted font-bold uppercase tracking-wider mb-2">
                        <a href="./" class="hover:text-brandTeal"><?php echo __t('nav_home'); ?></a>
                        <span>/</span>
                        <a href="states" class="hover:text-brandTeal">Constituencies</a>
                        <span>/</span>
                        <span class="text-slateNavy"><?php echo htmlspecialchars($const_en); ?></span>
                    </div>
                    <h1 class="text-2xl sm:text-4xl font-black text-slateNavy tracking-tight">
                        🏛️ <?php echo htmlspecialchars($const_en); ?> <?php echo ($const_hi !== $const_en) ? '(' . htmlspecialchars($const_hi) . ')' : ''; ?>
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-600 mt-1">
                        100% Verified ECI Constituency Dossier • <strong><?php echo htmlspecialchars($state); ?></strong> (<?php echo htmlspecialchars($category); ?>)
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 print:hidden">
                    <?php
                    $grouped_mps = [];
                    foreach ($all_mps as $opt) {
                        $grouped_mps[$opt['state']][] = $opt;
                    }
                    ksort($grouped_mps);
                    ?>
                    <form method="GET" action="constituency" class="flex gap-2 w-full sm:w-auto">
                        <input type="hidden" name="lang" value="<?php echo htmlspecialchars($current_lang); ?>">
                        <select name="const" onchange="this.form.submit()" class="flex-1 sm:w-72 bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold text-slateNavy">
                            <?php foreach ($grouped_mps as $stGroup => $stSeats): ?>
                                <optgroup label="<?php echo htmlspecialchars($stGroup); ?> (<?php echo count($stSeats); ?>)">
                                    <?php foreach ($stSeats as $opt):
                                        $oc = $opt['constituency_en'] ?? $opt['constituency'];
                                    ?>
                                        <option value="<?php echo htmlspecialchars($oc); ?>" <?php echo strcasecmp($oc, $const_en) === 0 ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($oc . ' — ' . ($opt['party_code'] ?? '')); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                    </form>
                    <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-black px-4 py-2.5 rounded-xl shadow-sm transition-all">
                        🖨️ <?php echo ($current_lang === 'hi') ? 'A4 फैक्ट शीट प्रिंट' : 'Print A4 Fact Sheet'; ?>
                    </button>
                    <a href="constituency?const=<?php echo urlencode($const_en); ?>&download=csv" class="inline-flex items-center gap-1.5 bg-brandOrange hover:bg-brandOrangeDark text-white text-xs font-black px-4 py-2.5 rounded-xl shadow-sm transition-all">
                        ⬇ <?php echo ($current_lang === 'hi') ? 'सत्यापित CSV डाउनलोड' : 'Download Verified CSV'; ?>
                    </a>
                    <a href="report-card?type=mp&name=<?php echo urlencode($mp['name']); ?>&const=<?php echo urlencode($const_en); ?>" class="inline-flex items-center gap-1.5 bg-brandNavy hover:bg-brandNavyDark text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm transition-all">
                        <?php echo ($current_lang === 'hi') ? 'सांसद रिपोर्ट कार्ड →' : 'MP Report Card →'; ?>
                    </a>
                </div>
            </div>
        </div>

        <!-- Verified 2024 ECI Election Result -->
        <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4 pb-3 border-b border-slate-100">
                <div>
                    <h2 class="text-lg font-black text-slateNavy">🗳️ 2024 General Election Result (18th Lok Sabha)</h2>
                    <p class="text-xs text-slate-500">Official Election Commission of India (ECI) Vote Count &amp; Margin</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-black">
                    <?php echo $e24 ? '✓ Verified ECI Record' : 'ECI Sync Pending for this State'; ?>
                </span>
            </div>

            <?php if ($e24): ?>
                <?php if (!empty($e24['unopposed'])): ?>
                    <div class="p-5 rounded-2xl bg-emerald-50 border border-emerald-200 text-sm font-bold text-emerald-900 mb-4">
                        <?php echo htmlspecialchars($mp['name']); ?> (<?php echo htmlspecialchars($mp['party_code'] ?? ''); ?>) was declared <strong>Elected Unopposed</strong> by the Election Commission of India in the 2024 General Election.
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200">
                            <div class="text-[10px] font-black uppercase text-emerald-700">Winner (<?php echo htmlspecialchars($mp['party_code'] ?? ''); ?>)</div>
                            <div class="text-base font-black text-slateNavy mt-0.5"><?php echo htmlspecialchars($mp['name']); ?></div>
                            <div class="text-xs font-bold text-emerald-800 mt-1"><?php echo number_format((int)$e24['winner_votes']); ?> votes (<?php echo $e24['winner_pct']; ?>%)</div>
                        </div>
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                            <div class="text-[10px] font-black uppercase text-slate-500">Runner-Up (<?php echo htmlspecialchars($e24['runner_up_party']); ?>)</div>
                            <div class="text-base font-black text-slateNavy mt-0.5"><?php echo htmlspecialchars($e24['runner_up']); ?></div>
                            <div class="text-xs font-bold text-slate-600 mt-1"><?php echo number_format((int)$e24['runner_up_votes']); ?> votes (<?php echo $e24['runner_up_pct']; ?>%)</div>
                        </div>
                        <div class="p-4 rounded-2xl bg-orange-50 border border-orange-200">
                            <div class="text-[10px] font-black uppercase text-brandOrange">Victory Margin</div>
                            <div class="text-2xl font-black text-slateNavy mt-0.5"><?php echo number_format((int)$e24['margin_votes']); ?></div>
                            <div class="text-xs font-bold text-brandOrange mt-1">+<?php echo $e24['margin_pct']; ?>% lead</div>
                        </div>
                        <div class="p-4 rounded-2xl bg-blue-50 border border-blue-200">
                            <div class="text-[10px] font-black uppercase text-blue-800">Voter Turnout</div>
                            <div class="text-2xl font-black text-slateNavy mt-0.5"><?php echo $e24['poll_pct'] ? ($e24['poll_pct'] . '%') : 'ECI Record'; ?></div>
                            <div class="text-xs font-bold text-blue-800 mt-1">2024 General Election</div>
                        </div>
                    </div>
                    <div class="h-60"><canvas id="constVoteChart"></canvas></div>
                <?php endif; ?>
            <?php else: ?>
                <div class="p-6 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-600 flex flex-wrap items-center justify-between gap-3">
                    <span>Sitting MP: <strong><?php echo htmlspecialchars($mp['name']); ?></strong> (<?php echo htmlspecialchars($mp['party']); ?>). Detailed ECI vote counts for <?php echo htmlspecialchars($state); ?> can be verified directly on the official ECI Results archive.</span>
                    <a href="https://results.eci.gov.in" target="_blank" rel="noopener noreferrer" class="font-black text-brandOrange hover:underline">Open ECI Results ↗</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Historical 1962–2019 & 2024 Swing, NOTA & Multi-Election Analysis -->
        <?php
        $nota24 = $hist_elections['2024'] ?? null;
        $swings = (int)($hist['swing_count'] ?? 0);
        $domParty = $hist['dominant_party'] ?? null;
        $swingLabel = ($swings >= 5) ? 'Bellwether Swing Seat' : (($swings >= 2) ? 'Competitive Seat' : 'Stronghold Seat');
        $swing24 = kp_compute_seat_swing($hist_elections);
        $statePortals = kp_get_state_portals($state);
        $trendElecs = $hist_elections;
        ksort($trendElecs);
        $chartElecs = array_values(array_filter($trendElecs, fn($er) => !empty($er['winner_pct'])));
        ?>
        <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div>
                    <h2 class="text-lg font-black text-slateNavy">📜 Historical Election Timeline (1962–2019 &amp; 2024), Swing &amp; NOTA Analysis</h2>
                    <p class="text-xs text-slate-500">Multi-decade ECI historical winners, party switches, NOTA share &amp; turnout shifts for <?php echo htmlspecialchars($const_en); ?></p>
                </div>
                <div class="flex flex-wrap gap-2 text-xs font-bold">
                    <a href="https://eci.gov.in/statistical-reports/" target="_blank" rel="noopener noreferrer" class="px-3 py-1 rounded-full bg-slate-100 text-brandNavy hover:bg-slate-200">ECI Statistical Reports ↗</a>
                    <?php if (!empty($hist['wiki_url'])): ?>
                        <a href="<?php echo htmlspecialchars($hist['wiki_url']); ?>" target="_blank" rel="noopener noreferrer" class="px-3 py-1 rounded-full bg-orange-50 text-brandOrange hover:bg-orange-100">Archive Reference ↗</a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($swing24): ?>
                <div class="p-4 sm:p-5 rounded-2xl bg-gradient-to-r from-slate-900 to-brandNavy text-white">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <span class="text-[11px] font-black uppercase tracking-wider text-amber-300">📊 2019 → 2024 ECI Electoral Shift Analysis</span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black <?php echo $swing24['held'] ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-orange-500/20 text-amber-200 border border-orange-400/30'; ?>">
                            <?php echo htmlspecialchars($swing24['verdict_label']); ?>
                        </span>
                    </div>
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                        <div class="p-3 rounded-xl bg-white/10 border border-white/10">
                            <div class="text-[10px] font-bold uppercase text-slate-300">Winner Party Vote Swing</div>
                            <?php if ($swing24['winner_share_swing'] !== null):
                                $ws = $swing24['winner_share_swing'];
                            ?>
                                <div class="text-xl font-black mt-0.5 <?php echo $ws >= 0 ? 'text-emerald-300' : 'text-rose-300'; ?>">
                                    <?php echo ($ws >= 0 ? '+' : '') . $ws; ?>% pts
                                </div>
                                <div class="text-[10px] text-slate-300">2019 vs 2024 vote share</div>
                            <?php else: ?>
                                <div class="text-base font-black mt-0.5 text-amber-200">New Winner</div>
                                <div class="text-[10px] text-slate-300">Party flipped vs 2019</div>
                            <?php endif; ?>
                        </div>
                        <div class="p-3 rounded-xl bg-white/10 border border-white/10">
                            <div class="text-[10px] font-bold uppercase text-slate-300">Margin Shift (2019→2024)</div>
                            <?php if ($swing24['margin_pct_shift'] !== null):
                                $ms = $swing24['margin_pct_shift'];
                            ?>
                                <div class="text-xl font-black mt-0.5 <?php echo $ms >= 0 ? 'text-emerald-300' : 'text-amber-300'; ?>">
                                    <?php echo ($ms >= 0 ? '+' : '') . $ms; ?>% pts
                                </div>
                                <div class="text-[10px] text-slate-300">
                                    <?php echo $swing24['margin_votes_shift'] !== null ? (($swing24['margin_votes_shift'] >= 0 ? '+' : '') . number_format($swing24['margin_votes_shift']) . ' votes') : 'Margin change'; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-base font-black mt-0.5 text-slate-300">—</div>
                            <?php endif; ?>
                        </div>
                        <div class="p-3 rounded-xl bg-white/10 border border-white/10">
                            <div class="text-[10px] font-bold uppercase text-slate-300">Voter Turnout Shift</div>
                            <?php if ($swing24['turnout_shift'] !== null):
                                $ts = $swing24['turnout_shift'];
                            ?>
                                <div class="text-xl font-black mt-0.5 <?php echo $ts >= 0 ? 'text-emerald-300' : 'text-rose-300'; ?>">
                                    <?php echo ($ts >= 0 ? '+' : '') . $ts; ?>% pts
                                </div>
                                <div class="text-[10px] text-slate-300">2019 vs 2024 polling %</div>
                            <?php else: ?>
                                <div class="text-base font-black mt-0.5 text-slate-300">—</div>
                            <?php endif; ?>
                        </div>
                        <div class="p-3 rounded-xl bg-white/10 border border-white/10">
                            <div class="text-[10px] font-bold uppercase text-slate-300">NOTA Vote Change</div>
                            <?php if ($swing24['nota_shift'] !== null):
                                $ns = $swing24['nota_shift'];
                            ?>
                                <div class="text-xl font-black mt-0.5 text-cyan-300">
                                    <?php echo ($ns >= 0 ? '+' : '') . $ns; ?>% pts
                                </div>
                                <div class="text-[10px] text-slate-300">2019 → 2024 NOTA share</div>
                            <?php else: ?>
                                <div class="text-base font-black mt-0.5 text-slate-300">—</div>
                                <div class="text-[10px] text-slate-300">2019 NOTA N/A</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                    <div class="text-[10px] font-black uppercase text-slate-500">Elections Archived</div>
                    <div class="text-2xl font-black text-slateNavy mt-1"><?php echo max(count($hist_elections), count($hist_timeline)); ?></div>
                    <div class="text-[11px] text-slate-600 mt-0.5"><?php echo !empty($hist_timeline) ? (htmlspecialchars($hist_timeline[0]['year']) . '–' . htmlspecialchars(end($hist_timeline)['year'])) : 'ECI Records'; ?></div>
                </div>
                <div class="p-4 rounded-2xl bg-orange-50 border border-orange-200">
                    <div class="text-[10px] font-black uppercase text-brandOrange">Party Swing Index</div>
                    <div class="text-2xl font-black text-slateNavy mt-1"><?php echo $swings; ?> switches</div>
                    <div class="text-[11px] font-bold text-brandOrange mt-0.5"><?php echo $swingLabel; ?></div>
                </div>
                <div class="p-4 rounded-2xl bg-blue-50 border border-blue-200">
                    <div class="text-[10px] font-black uppercase text-blue-800">Dominant Party</div>
                    <div class="text-base font-black text-slateNavy mt-1 truncate" title="<?php echo htmlspecialchars((string)$domParty); ?>"><?php echo htmlspecialchars($domParty ?? ($mp['party_code'] ?? '—')); ?></div>
                    <div class="text-[11px] text-blue-800 mt-0.5">Most General Election wins</div>
                </div>
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200">
                    <div class="text-[10px] font-black uppercase text-rose-800">2024 NOTA Tracker</div>
                    <div class="text-2xl font-black text-slateNavy mt-1"><?php echo !empty($nota24['nota_votes']) ? number_format((int)$nota24['nota_votes']) : 'N/A'; ?></div>
                    <div class="text-[11px] text-rose-800 mt-0.5"><?php echo !empty($nota24['nota_pct']) ? ($nota24['nota_pct'] . '% NOTA share') : 'None of the Above'; ?></div>
                </div>
            </div>

            <?php
            $mVotes24 = (int)($e24['margin_votes'] ?? ($nota24['margin_votes'] ?? 0));
            $nVotes24 = (int)($nota24['nota_votes'] ?? 0);
            $mPct24 = isset($e24['margin_pct']) ? (float)$e24['margin_pct'] : (isset($nota24['margin_pct']) ? (float)$nota24['margin_pct'] : null);
            $notaBeatMargin = ($mVotes24 > 0 && $nVotes24 > $mVotes24);
            $isRazorClose = ($mPct24 !== null && $mPct24 > 0 && $mPct24 < 2.0);
            if ($notaBeatMargin || $isRazorClose):
            ?>
                <div class="p-4 rounded-2xl bg-amber-50 border border-amber-300 text-xs text-amber-950 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <?php if ($notaBeatMargin): ?>
                            <strong>🚫 High NOTA Impact Seat:</strong> In 2024, <strong><?php echo number_format($nVotes24); ?> NOTA votes</strong> exceeded the victory margin of <strong><?php echo number_format($mVotes24); ?> votes</strong>.
                        <?php endif; ?>
                        <?php if ($isRazorClose): ?>
                            <span class="<?php echo $notaBeatMargin ? 'ml-2' : ''; ?>"><strong>⚡ Razor-Thin 2024 Margin:</strong> Decided by just <strong><?php echo number_format($mVotes24); ?> votes (<?php echo $mPct24; ?>%)</strong>.</span>
                        <?php endif; ?>
                    </div>
                    <a href="analytics#close-fights" class="font-black text-brandOrange hover:underline flex-shrink-0">View All Close &amp; NOTA Seats ↗</a>
                </div>
            <?php endif; ?>

            <?php if (count($chartElecs) >= 2): ?>
                <div>
                    <h3 class="text-sm font-black text-slateNavy mb-2">📈 Winner Share vs Runner-Up Share &amp; Turnout Trend</h3>
                    <div class="h-64"><canvas id="constHistoryChart"></canvas></div>
                </div>
            <?php endif; ?>

            <?php if (!empty($hist_elections)): ?>
                <div class="overflow-x-auto">
                    <h3 class="text-sm font-black text-slateNavy mb-2">🗂️ Detailed Election Results Archive</h3>
                    <table class="w-full text-xs sm:text-sm min-w-[680px]">
                        <thead>
                            <tr class="border-b border-slate-200 text-left text-[11px] uppercase text-slate-500">
                                <th class="py-2.5 pr-3">Year</th>
                                <th class="py-2.5 pr-3">Winner</th>
                                <th class="py-2.5 pr-3">Party</th>
                                <th class="py-2.5 pr-3">Votes (%)</th>
                                <th class="py-2.5 pr-3">Runner-Up</th>
                                <th class="py-2.5 pr-3">Margin</th>
                                <th class="py-2.5 pr-3">Turnout</th>
                                <th class="py-2.5">NOTA</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($hist_elections as $yr => $er): ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="py-2.5 pr-3 font-black text-brandNavy"><?php echo (int)$yr; ?></td>
                                    <td class="py-2.5 pr-3 font-bold text-slateNavy"><?php echo htmlspecialchars($er['winner'] ?? '—'); ?></td>
                                    <td class="py-2.5 pr-3"><span class="px-2 py-0.5 rounded bg-slate-100 font-bold text-[11px] text-slate-700"><?php echo htmlspecialchars($er['winner_party'] ?? '—'); ?></span></td>
                                    <td class="py-2.5 pr-3 font-semibold text-emerald-800"><?php echo !empty($er['winner_votes']) ? number_format((int)$er['winner_votes']) : '—'; ?><?php echo !empty($er['winner_pct']) ? ' (' . $er['winner_pct'] . '%)' : ''; ?></td>
                                    <td class="py-2.5 pr-3 text-slate-600"><?php echo htmlspecialchars($er['runner_up'] ?? '—'); ?><?php echo !empty($er['runner_party']) ? ' (' . htmlspecialchars($er['runner_party']) . ')' : ''; ?></td>
                                    <td class="py-2.5 pr-3 font-bold text-brandOrange"><?php echo !empty($er['margin_votes']) ? number_format((int)$er['margin_votes']) : '—'; ?><?php echo !empty($er['margin_pct']) ? ' (+' . $er['margin_pct'] . '%)' : ''; ?></td>
                                    <td class="py-2.5 pr-3 text-slate-600"><?php echo !empty($er['turnout_pct']) ? ($er['turnout_pct'] . '%') : '—'; ?></td>
                                    <td class="py-2.5 text-rose-700 font-semibold"><?php echo !empty($er['nota_votes']) ? (number_format((int)$er['nota_votes']) . (!empty($er['nota_pct']) ? ' (' . $er['nota_pct'] . '%)' : '')) : '—'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if (!empty($hist_timeline)): ?>
                <div>
                    <h3 class="text-sm font-black text-slateNavy mb-2">🏛️ Sitting MPs Chronology (<?php echo htmlspecialchars($hist_timeline[0]['year'] ?? '1962'); ?>–<?php echo htmlspecialchars(end($hist_timeline)['year'] ?? '2024'); ?>)</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2.5">
                        <?php foreach ($hist_timeline as $tl): ?>
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="text-[11px] font-black text-brandOrange"><?php echo htmlspecialchars($tl['year']); ?></div>
                                <div class="text-xs font-extrabold text-slateNavy truncate" title="<?php echo htmlspecialchars($tl['member']); ?>"><?php echo htmlspecialchars($tl['member']); ?></div>
                                <div class="text-[11px] text-slate-500 truncate"><?php echo htmlspecialchars($tl['party']); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Voter & Civic Rights Hub -->
        <div class="bg-gradient-to-r from-brandNavyDark via-brandNavy to-slate-900 text-white rounded-3xl p-6 shadow-md print:hidden">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <span class="text-[10px] font-black uppercase tracking-wider text-brandOrange">Voter Empowerment &amp; Civic Portals</span>
                    <h2 class="text-lg font-black mt-0.5">🗳️ Voter Checklist &amp; Official Services for <?php echo htmlspecialchars($const_en); ?></h2>
                    <p class="text-xs text-slate-300 mt-1">Verify your name in the electoral roll, inspect Panchayat works, or check MPLADS projects before voting.</p>
                </div>
                <div class="flex flex-wrap gap-2 text-xs">
                    <a href="https://electoralsearch.eci.gov.in" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 font-bold transition-all">Voter Roll Search ↗</a>
                    <a href="https://voters.eci.gov.in" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 font-bold transition-all">Form-6 / Voter ID ↗</a>
                    <a href="https://egramswaraj.gov.in" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 font-bold transition-all">e-GramSwaraj ↗</a>
                    <a href="https://nregarep.nic.in" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 font-bold transition-all">MGNREGA Works ↗</a>
                    <a href="https://pmayg.nic.in" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 font-bold transition-all">PM-Awas Yojana ↗</a>
                    <a href="https://ejalshakti.gov.in/jjmreport/JJMByState.aspx" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 font-bold transition-all">Jal Jeevan Water ↗</a>
                    <a href="<?php echo htmlspecialchars($statePortals['citizen_portal_url'] ?? 'https://igod.gov.in'); ?>" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 font-bold transition-all"><?php echo htmlspecialchars($statePortals['citizen_portal_name'] ?? 'State / District Portal'); ?> ↗</a>
                    <a href="<?php echo htmlspecialchars($statePortals['rti_url']); ?>" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 font-bold transition-all"><?php echo htmlspecialchars($statePortals['rti_name']); ?> ↗</a>
                    <a href="<?php echo htmlspecialchars($statePortals['grievance_url']); ?>" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl bg-brandOrange hover:bg-brandOrangeDark font-black transition-all"><?php echo htmlspecialchars($statePortals['grievance_name']); ?> ↗</a>
                </div>
            </div>
        </div>

        <!-- Similar Seats -->
        <?php if (!empty($similar_seats)): ?>
            <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm print:hidden">
                <h2 class="text-lg font-black text-slateNavy mb-1">🔗 Similar Constituencies in <?php echo htmlspecialchars($state); ?></h2>
                <p class="text-xs text-slate-500 mb-4">Matched by State, Reservation Category (<?php echo htmlspecialchars($category); ?>), and 2024 margin</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach ($similar_seats as $sim):
                        $sc = $sim['constituency_en'] ?? $sim['constituency'];
                    ?>
                        <a href="constituency?const=<?php echo urlencode($sc); ?>" class="p-4 rounded-2xl bg-slate-50 hover:bg-orange-50/70 border border-slate-200 hover:border-brandOrange transition-all flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-black text-slateNavy truncate"><?php echo htmlspecialchars($sc); ?></div>
                                <div class="text-xs text-slate-500 truncate"><?php echo htmlspecialchars($sim['name']); ?> • <?php echo htmlspecialchars($sim['party_code'] ?? ''); ?></div>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-[11px] font-bold text-brandOrange flex-shrink-0">
                                <?php echo htmlspecialchars($sim['category'] ?? 'General'); ?> →
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</main>

<?php if ($e24 && empty($e24['unopposed'])): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('constVoteChart');
    if (ctx && window.Chart) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: [<?php echo json_encode($mp['name'] . ' (' . ($mp['party_code'] ?? '') . ')'); ?>, <?php echo json_encode($e24['runner_up'] . ' (' . $e24['runner_up_party'] . ')'); ?>],
                datasets: [{
                    label: '2024 Valid Votes (ECI)',
                    data: [<?php echo (int)$e24['winner_votes']; ?>, <?php echo (int)$e24['runner_up_votes']; ?>],
                    backgroundColor: ['#2D643D', '#64748B'],
                    borderRadius: 8
                }]
            },
            options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });
    }
    const hCtx = document.getElementById('constHistoryChart');
    <?php if (count($chartElecs) >= 2): ?>
    if (hCtx && window.Chart) {
        new Chart(hCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_map(fn($er) => (string)$er['year'], $chartElecs)); ?>,
                datasets: [
                    {
                        label: 'Winner Share %',
                        data: <?php echo json_encode(array_map(fn($er) => $er['winner_pct'], $chartElecs)); ?>,
                        borderColor: '#2D643D',
                        backgroundColor: 'rgba(45,100,61,0.12)',
                        fill: true,
                        tension: 0.25
                    },
                    {
                        label: 'Runner-Up Share %',
                        data: <?php echo json_encode(array_map(fn($er) => $er['runner_pct'], $chartElecs)); ?>,
                        borderColor: '#E3771C',
                        tension: 0.25
                    },
                    {
                        label: 'Turnout %',
                        data: <?php echo json_encode(array_map(fn($er) => $er['turnout_pct'], $chartElecs)); ?>,
                        borderColor: '#152B5D',
                        borderDash: [5, 4],
                        tension: 0.25
                    }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, max: 100 } } }
        });
    }
    <?php endif; ?>
});
</script>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
