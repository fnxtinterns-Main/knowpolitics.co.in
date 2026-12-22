<?php
// states.php - All India Interactive Map & State Directory
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

$states = json_decode(file_get_contents(__DIR__ . '/data/states_india.json'), true);
$map_data = json_decode(file_get_contents(__DIR__ . '/data/india_map_paths.json'), true);

// Selected state (default to Bihar or from URL query)
$selected_slug = isset($_GET['state']) ? strtolower(trim($_GET['state'])) : 'bihar';

// Find selected state info using centralized state slug resolver
$current_state_info = null;
$lookup_slug = kp_normalize_state_slug($selected_slug);
foreach ($states as $s) {
    if ($s['id'] === $lookup_slug || strtolower($s['code']) === $lookup_slug || kp_normalize_state_slug($s['name']) === $lookup_slug) {
        $current_state_info = $s;
        break;
    }
}
if (!$current_state_info) {
    $current_state_info = $states[3]; // Bihar default
}

$state_name = $current_state_info['name'];

// Fetch MPs for this state
$state_mps = get_mps($state_name)['data'];

// Fetch Rajya Sabha MPs for this state
$state_rs = get_rs_mps($state_name)['data'];

// Fetch MLAs for this state
$state_mlas = get_mlas($state_name)['data'];

// Compute real 36-State SVG Map heatmap aggregates strictly from verified MP & RS records
$all_india_mps = get_mps('all')['data'];
$all_india_rs = get_rs_mps('all')['data'];
$state_map_stats = [];
foreach ($all_india_mps as $mpItem) {
    $stSlug = kp_normalize_state_slug($mpItem['state'] ?? '');
    if ($stSlug === '') continue;
    if (!isset($state_map_stats[$stSlug])) {
        $state_map_stats[$stSlug] = ['ls' => 0, 'rs' => 0, 'turnout_sum' => 0, 'turnout_cnt' => 0, 'score_sum' => 0, 'score_cnt' => 0, 'clean_cnt' => 0, 'aff_cnt' => 0, 'parties' => []];
    }
    $state_map_stats[$stSlug]['ls']++;
    $mm = kp_rep_metrics($mpItem, true);
    if (!empty($mpItem['election_2024']['poll_pct']) && $mpItem['election_2024']['poll_pct'] > 0) {
        $state_map_stats[$stSlug]['turnout_sum'] += (float)$mpItem['election_2024']['poll_pct'];
        $state_map_stats[$stSlug]['turnout_cnt']++;
    }
    if ($mm['score'] !== null) {
        $state_map_stats[$stSlug]['score_sum'] += $mm['score'];
        $state_map_stats[$stSlug]['score_cnt']++;
    }
    if ($mm['criminal_cases'] !== null) {
        $state_map_stats[$stSlug]['aff_cnt']++;
        if ((int)$mm['criminal_cases'] === 0) $state_map_stats[$stSlug]['clean_cnt']++;
    }
    $pc = strtoupper(trim((string)($mpItem['party_code'] ?? $mpItem['party'] ?? 'IND')));
    if ($pc !== '') {
        $state_map_stats[$stSlug]['parties'][$pc] = ($state_map_stats[$stSlug]['parties'][$pc] ?? 0) + 1;
    }
}
foreach ($all_india_rs as $rsItem) {
    $stSlug = kp_normalize_state_slug($rsItem['state'] ?? '');
    if ($stSlug !== '' && isset($state_map_stats[$stSlug])) {
        $state_map_stats[$stSlug]['rs']++;
    }
}

// View tab: all / mps / rs / mlas
$active_tab = isset($_GET['tab']) ? strtolower(trim($_GET['tab'])) : 'all';
if (!in_array($active_tab, ['all', 'mps', 'rs', 'mlas'], true)) {
    $active_tab = 'all';
}

include __DIR__ . '/includes/header.php';
?>

<main class="flex-grow bg-offwhite py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Page Title & Stats Overview -->
        <div class="mb-8">
            <div class="flex items-center gap-2 text-xs text-textMuted font-bold uppercase tracking-wider mb-2">
                <a href="index.php?lang=<?php echo $current_lang; ?>" class="hover:text-brandTeal"><?php echo __t('nav_home'); ?></a>
                <span>/</span>
                <span class="text-slateNavy">Interactive India Map</span>
            </div>
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div>
                    <h1 class="text-3xl sm:text-4xl font-extrabold text-slateNavy tracking-tight">
                        Explore India: State Representatives & Report Cards
                    </h1>
                    <p class="text-sm text-slate-600 mt-1">
                        Select any of India's 28 States or 8 Union Territories to view all MPs, MLAs, and their performance scorecards.
                    </p>
                </div>
                
                <!-- National Aggregates -->
                <div class="flex flex-wrap gap-2 text-xs font-bold">
                    <span class="bg-white border border-slate-300 px-3 py-1.5 rounded-xl shadow-sm text-slateNavy">
                        🇮🇳 543 Lok Sabha Seats
                    </span>
                    <span class="bg-white border border-slate-300 px-3 py-1.5 rounded-xl shadow-sm text-slateNavy">
                        🏛️ 4,123 Assembly Seats
                    </span>
                    <span class="bg-white border border-slate-300 px-3 py-1.5 rounded-xl shadow-sm text-brandTeal">
                        36 States & UTs
                    </span>
                </div>
            </div>
        </div>

        <!-- INTERACTIVE INDIA MAP & STATE SELECTOR ROW -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 mb-10 items-start">
            
            <!-- Left: Interactive Vector Map -->
            <div class="lg:col-span-7 bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-brandOrange animate-pulse"></span>
                        <h2 class="text-lg font-black text-slateNavy uppercase tracking-wider">
                            <?php echo ($current_lang === 'hi') ? 'भारत मानचित्र हीटमैप' : 'Interactive India Map'; ?>
                        </h2>
                    </div>
                    <span class="text-xs text-slate-500 font-medium"><?php echo ($current_lang === 'hi') ? 'डेटा देखने के लिए राज्य पर क्लिक करें' : 'Click any state to load data'; ?></span>
                </div>

                <!-- National 36-State SVG Heatmap Layer Switcher -->
                <div class="flex flex-wrap items-center gap-1.5 mb-3 text-[11px] font-bold">
                    <button type="button" onclick="setIndiaMapLayer('default', this)" class="imap-btn px-2.5 py-1 rounded-lg bg-brandNavy text-white shadow-sm">🗺️ Default</button>
                    <button type="button" onclick="setIndiaMapLayer('turnout', this)" class="imap-btn px-2.5 py-1 rounded-lg bg-slate-100 text-slateNavy border border-slate-300">🗳️ 2024 Turnout %</button>
                    <button type="button" onclick="setIndiaMapLayer('score', this)" class="imap-btn px-2.5 py-1 rounded-lg bg-slate-100 text-slateNavy border border-slate-300">🏆 Avg Score</button>
                    <button type="button" onclick="setIndiaMapLayer('clean', this)" class="imap-btn px-2.5 py-1 rounded-lg bg-slate-100 text-slateNavy border border-slate-300">⚖️ Clean MPs %</button>
                    <button type="button" onclick="setIndiaMapLayer('party', this)" class="imap-btn px-2.5 py-1 rounded-lg bg-slate-100 text-slateNavy border border-slate-300">🎨 Leading Party</button>
                </div>
                <div id="india-map-legend" class="hidden mb-3 px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-[11px] font-semibold text-slate-600 flex flex-wrap items-center gap-3"></div>

                <!-- Interactive SVG Map of India (Current Official Survey of India Post-2019 Map) -->
                <div class="relative w-full aspect-[800/900] max-h-[620px] mx-auto flex items-center justify-center p-2 bg-slate-50/80 rounded-2xl border border-slate-200 overflow-hidden shadow-inner">
                    <svg viewBox="<?php echo htmlspecialchars($map_data['viewBox'] ?? '0 0 800 900'); ?>" class="w-full h-full drop-shadow select-none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <filter id="state-hover-glow" x="-20%" y="-20%" width="140%" height="140%">
                                <feDropShadow dx="0" dy="2" stdDeviation="3" flood-color="#E3771C" flood-opacity="0.4"/>
                            </filter>
                        </defs>
                        
                        <!-- ALL 36 INDIAN STATES & UTs AS OFFICIAL SURVEY OF INDIA VECTOR PATHS -->
                        <g id="india-states">
                            <?php 
                            $state_palette = [
                                'ladakh' => '#dcfce7',
                                'jammu-and-kashmir' => '#f3e8ff',
                                'himachal-pradesh' => '#fef08a',
                                'punjab' => '#fed7aa',
                                'uttarakhand' => '#e0e7ff',
                                'haryana' => '#fce7f3',
                                'delhi' => '#ef4444',
                                'rajasthan' => '#fef9c3',
                                'uttar-pradesh' => '#ffedd5',
                                'bihar' => '#fee2e2',
                                'jharkhand' => '#dcfce7',
                                'west-bengal' => '#e0f2fe',
                                'sikkim' => '#fef08a',
                                'assam' => '#fef08a',
                                'arunachal-pradesh' => '#f3e8ff',
                                'nagaland' => '#fbcfe8',
                                'manipur' => '#fed7aa',
                                'mizoram' => '#dcfce7',
                                'tripura' => '#fed7aa',
                                'meghalaya' => '#e0e7ff',
                                'gujarat' => '#bae6fd',
                                'madhya-pradesh' => '#fef08a',
                                'chhattisgarh' => '#f3e8ff',
                                'odisha' => '#fef9c3',
                                'maharashtra' => '#fed7aa',
                                'goa' => '#f472b6',
                                'karnataka' => '#fef08a',
                                'telangana' => '#fce7f3',
                                'andhra-pradesh' => '#fed7aa',
                                'tamil-nadu' => '#dcfce7',
                                'kerala' => '#bae6fd',
                                'andaman-and-nicobar' => '#bae6fd',
                                'lakshadweep' => '#bae6fd',
                                'puducherry' => '#f43f5e',
                                'chandigarh' => '#ef4444',
                                'dadra-and-nagar-haveli' => '#bae6fd'
                            ];

                            foreach ($map_data['states'] as $st): 
                                $is_selected = ($st['slug'] === $current_state_info['id']);
                                $base_color = $state_palette[$st['slug']] ?? '#f1f5f9';
                                $ms = $state_map_stats[$st['slug']] ?? null;
                                $avgTurn = ($ms && $ms['turnout_cnt'] > 0) ? round($ms['turnout_sum'] / $ms['turnout_cnt'], 1) : null;
                                $avgScore = ($ms && $ms['score_cnt'] > 0) ? round($ms['score_sum'] / $ms['score_cnt'], 1) : null;
                                $cleanPct = ($ms && $ms['aff_cnt'] > 0) ? round(($ms['clean_cnt'] / $ms['aff_cnt']) * 100, 1) : null;
                                $leadParty = '—';
                                if ($ms && !empty($ms['parties'])) {
                                    arsort($ms['parties']);
                                    $leadParty = array_key_first($ms['parties']);
                                }

                                $turnFill = $avgTurn === null ? '#e2e8f0' : ($avgTurn >= 75 ? '#065f46' : ($avgTurn >= 65 ? '#10b981' : ($avgTurn >= 55 ? '#fde047' : '#fb923c')));
                                $scoreFill = $avgScore === null ? '#e2e8f0' : ($avgScore >= 80 ? '#15803d' : ($avgScore >= 70 ? '#4ade80' : ($avgScore >= 60 ? '#fde047' : '#fca5a5')));
                                $cleanFill = $cleanPct === null ? '#e2e8f0' : ($cleanPct >= 75 ? '#0f766e' : ($cleanPct >= 50 ? '#38bdf8' : ($cleanPct >= 25 ? '#fbbf24' : '#f87171')));
                                $partyFill = '#cbd5e1';
                                if (strpos($leadParty, 'BJP') !== false) $partyFill = '#fb923c';
                                elseif (strpos($leadParty, 'INC') !== false) $partyFill = '#38bdf8';
                                elseif (strpos($leadParty, 'TMC') !== false || strpos($leadParty, 'AITC') !== false) $partyFill = '#2dd4bf';
                                elseif (strpos($leadParty, 'DMK') !== false || strpos($leadParty, 'CPI') !== false) $partyFill = '#f87171';
                                elseif (strpos($leadParty, 'SP') !== false || strpos($leadParty, 'RJD') !== false || strpos($leadParty, 'JD') !== false) $partyFill = '#4ade80';
                                elseif (strpos($leadParty, 'TDP') !== false || strpos($leadParty, 'SHS') !== false || strpos($leadParty, 'BJD') !== false) $partyFill = '#facc15';

                                $statLine = $ms
                                    ? ("LS: {$ms['ls']} • RS: {$ms['rs']} • Lead: {$leadParty}" . ($avgTurn !== null ? " • Turnout: {$avgTurn}%" : '') . ($avgScore !== null ? " • Score: {$avgScore}" : ''))
                                    : 'Click to view MPs & MLAs';
                                
                                if ($is_selected) {
                                    $fill_style = 'fill="#152B5D" stroke="#0D1C3E" stroke-width="2" filter="url(#state-hover-glow)"';
                                    $extra_class = 'brightness-105';
                                } else {
                                    $fill_style = 'fill="' . $base_color . '" stroke="#475569" stroke-width="0.9"';
                                    $extra_class = 'hover:fill-[#E3771C] hover:stroke-[#0f172a] hover:stroke-[1.8]';
                                }
                            ?>
                                <path 
                                    id="state-<?php echo htmlspecialchars($st['id']); ?>" 
                                    data-id="<?php echo htmlspecialchars($st['slug']); ?>" 
                                    data-name="<?php echo htmlspecialchars($st['name']); ?>"
                                    data-stat="<?php echo htmlspecialchars($statLine); ?>"
                                    data-selected="<?php echo $is_selected ? '1' : '0'; ?>"
                                    data-default-fill="<?php echo $is_selected ? '#152B5D' : $base_color; ?>"
                                    data-turnout-fill="<?php echo $turnFill; ?>"
                                    data-score-fill="<?php echo $scoreFill; ?>"
                                    data-clean-fill="<?php echo $cleanFill; ?>"
                                    data-party-fill="<?php echo $partyFill; ?>"
                                    d="<?php echo $st['d']; ?>" 
                                    <?php echo $fill_style; ?>
                                    class="state-path cursor-pointer transition-all duration-150 stroke-linejoin-round <?php echo $extra_class; ?>"
                                >
                                    <title><?php echo htmlspecialchars($st['name'] . ' — ' . $statLine); ?></title>
                                </path>
                            <?php endforeach; ?>
                        </g>

                        <!-- STATE LABELS LAYER -->
                        <g id="state-labels" class="pointer-events-none select-none">
                            <?php 
                            $hide_small_labels = ['chandigarh', 'puducherry', 'dadra-and-nagar-haveli', 'delhi'];
                            foreach ($map_data['states'] as $st): 
                                if (!empty($st['labelX']) && !empty($st['labelY']) && !in_array($st['slug'], $hide_small_labels)):
                                    $is_selected = ($st['slug'] === $current_state_info['id']);
                                    $text_fill = $is_selected ? '#ffffff' : '#1e293b';
                                    $font_size = in_array($st['slug'], ['goa', 'sikkim', 'tripura']) ? '9' : '10.5';
                            ?>
                                <text 
                                    x="<?php echo $st['labelX']; ?>" 
                                    y="<?php echo $st['labelY']; ?>" 
                                    data-selected="<?php echo $is_selected ? '1' : '0'; ?>"
                                    class="state-code-label"
                                    text-anchor="middle" 
                                    dominant-baseline="central" 
                                    font-family="system-ui, -apple-system, sans-serif" 
                                    font-weight="<?php echo $is_selected ? '900' : '700'; ?>" 
                                    font-size="<?php echo $font_size; ?>" 
                                    fill="<?php echo $text_fill; ?>"
                                    stroke="<?php echo $is_selected ? '#152B5D' : '#ffffff'; ?>"
                                    stroke-width="<?php echo $is_selected ? '0' : '0.5'; ?>"
                                    paint-order="stroke fill"
                                >
                                    <?php echo htmlspecialchars($st['code']); ?>
                                </text>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </g>
                    </svg>

                    <!-- Floating Interactive Hover Tooltip -->
                    <div id="map-tooltip" class="absolute pointer-events-none opacity-0 transition-opacity duration-150 bg-slate-900/95 text-white text-xs font-bold px-3 py-1.5 rounded-lg shadow-xl border border-slate-700 z-30 whitespace-nowrap">
                        <div id="tooltip-name" class="font-black text-brandOrange text-sm"></div>
                        <div id="tooltip-stat" class="text-[11px] text-slate-300 font-medium">Click to view MPs &amp; MLAs</div>
                    </div>
                </div>
            </div>

            <!-- Right: State Selector & Active State Scorecard -->
            <div class="lg:col-span-5 space-y-6">
                
                <!-- Fast Dropdown Selector -->
                <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                    <label class="block text-xs font-black uppercase text-slate-500 tracking-wider mb-2">
                        Select Any State / Union Territory
                    </label>
                    <select id="state-select-dropdown" onchange="window.location.href='states?state=' + this.value;" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm font-bold text-slateNavy focus:outline-none focus:border-brandTeal">
                        <?php foreach ($states as $s): ?>
                            <option value="<?php echo $s['id']; ?>" <?php echo $s['id'] === $current_state_info['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($s['name']); ?> (<?php echo htmlspecialchars($s['name_hi']); ?>) • <?php echo $s['ls_seats']; ?> Lok Sabha
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Active State Dossier Card -->
                <div class="bg-gradient-to-br from-brandNavyDark via-brandNavy to-brandNavyDark text-white rounded-3xl p-6 sm:p-7 shadow-lg space-y-4 border border-brandNavy/60">
                    <div class="flex items-center justify-between">
                        <span class="px-3 py-1 rounded-full text-xs font-black uppercase bg-brandOrange text-white shadow-sm">
                            State Overview
                        </span>
                        <span class="text-xs text-slate-300 font-semibold">Region: <?php echo $current_state_info['region']; ?></span>
                    </div>

                    <div>
                        <h2 class="text-3xl font-black text-white">
                            <?php echo htmlspecialchars($current_state_info['name']); ?>
                        </h2>
                        <p class="text-base font-bold text-amber-200">
                            <?php echo htmlspecialchars($current_state_info['name_hi']); ?> • Capital: <?php echo $current_state_info['capital']; ?>
                        </p>
                    </div>

                    <!-- Metrics Badges -->
                    <div class="grid grid-cols-3 gap-2.5 pt-2">
                        <div class="bg-white/10 p-3 rounded-2xl border border-white/10 text-center">
                            <div class="text-2xl font-black text-white"><?php echo $current_state_info['ls_seats']; ?></div>
                            <div class="text-[10px] font-bold text-slate-300 uppercase">Lok Sabha MPs</div>
                        </div>
                        <div class="bg-white/10 p-3 rounded-2xl border border-white/10 text-center">
                            <div class="text-2xl font-black text-brandOrange"><?php echo count($state_rs); ?></div>
                            <div class="text-[10px] font-bold text-slate-300 uppercase">Rajya Sabha MPs</div>
                        </div>
                        <div class="bg-white/10 p-3 rounded-2xl border border-white/10 text-center">
                            <div class="text-2xl font-black text-white"><?php echo $current_state_info['vs_seats']; ?></div>
                            <div class="text-[10px] font-bold text-slate-300 uppercase">Vidhan Sabha</div>
                        </div>
                    </div>

                    <!-- Quick Action Links -->
                    <div class="pt-2 flex flex-wrap gap-2">
                        <a href="mp?state=<?php echo urlencode($current_state_info['name']); ?>" class="flex-1 text-center bg-brandOrange hover:bg-brandOrangeDark text-white text-xs font-black py-2.5 px-3 rounded-xl transition-all shadow">
                            View All MPs (<?php echo $current_state_info['ls_seats']; ?>)
                        </a>
                        <?php if (count($state_rs) > 0): ?>
                            <a href="rajya-sabha?state=<?php echo urlencode($current_state_info['id']); ?>" class="flex-1 text-center bg-white/15 hover:bg-white/25 text-white text-xs font-bold py-2.5 px-3 rounded-xl transition-all border border-white/15">
                                Rajya Sabha (<?php echo count($state_rs); ?>)
                            </a>
                        <?php endif; ?>
                        <?php if (count($state_mlas) > 0): ?>
                            <a href="mla?state=<?php echo urlencode($current_state_info['name']); ?>" class="flex-1 text-center bg-white/20 hover:bg-white/30 text-white text-xs font-bold py-2.5 px-3 rounded-xl transition-all">
                                View MLAs (<?php echo count($state_mlas); ?>)
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

        </div>

        <!-- INTERACTIVE STATE CONSTITUENCY DRILL-DOWN HEATMAP (PARTY / SCORE / FUND LAYERS) -->
        <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm mb-8">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-5 pb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-xl font-black text-slateNavy">
                        🗺️ <?php echo htmlspecialchars($current_state_info['name']); ?> — Constituency Drill-Down Heatmap
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Switch visualization layers below • Click any seat tile to open its verified Report Card
                    </p>
                </div>
                <div class="flex flex-wrap gap-2 text-xs font-bold">
                    <button type="button" onclick="setHeatmapLayer('party', this)" class="hm-btn px-3.5 py-1.5 rounded-xl bg-brandNavy text-white shadow-sm transition-all">🎨 Party View</button>
                    <button type="button" onclick="setHeatmapLayer('score', this)" class="hm-btn px-3.5 py-1.5 rounded-xl bg-slate-100 text-slateNavy border border-slate-300 transition-all">🏛️ Verified Score</button>
                    <button type="button" onclick="setHeatmapLayer('fund', this)" class="hm-btn px-3.5 py-1.5 rounded-xl bg-slate-100 text-slateNavy border border-slate-300 transition-all">⚖️ Clean Record Heatmap</button>
                </div>
            </div>

            <?php
            $seat_source = !empty($state_mps) ? $state_mps : $state_mlas;
            $seat_is_mp = !empty($state_mps);
            ?>
            <div id="constituency-heatmap-grid" class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8 gap-2.5">
                <?php foreach ($seat_source as $seat):
                    $sm = kp_rep_metrics($seat, $seat_is_mp);
                    $p_code = strtoupper($seat['party_code'] ?? $seat['party'] ?? 'IND');
                    $party_tile = 'bg-slate-100 border-slate-300 text-slateNavy';
                    if (strpos($p_code, 'BJP') !== false) $party_tile = 'bg-orange-100 border-orange-300 text-orange-950';
                    elseif (strpos($p_code, 'INC') !== false) $party_tile = 'bg-sky-100 border-sky-300 text-sky-950';
                    elseif (strpos($p_code, 'JMM') !== false || strpos($p_code, 'JD(U)') !== false) $party_tile = 'bg-emerald-100 border-emerald-300 text-emerald-950';
                    elseif (strpos($p_code, 'RJD') !== false || $p_code === 'SP') $party_tile = 'bg-green-100 border-green-300 text-green-950';
                    elseif (strpos($p_code, 'LJP') !== false || strpos($p_code, 'AJSU') !== false || strpos($p_code, 'TDP') !== false) $party_tile = 'bg-amber-100 border-amber-300 text-amber-950';
                    elseif (strpos($p_code, 'AITC') !== false || strpos($p_code, 'DMK') !== false) $party_tile = 'bg-indigo-100 border-indigo-300 text-indigo-950';

                    $score_val = $sm['score'] ?? 0;
                    $score_tile = ($sm['score'] === null) ? 'bg-slate-100 border-slate-300 text-slate-700' : (($score_val >= 80) ? 'bg-emerald-100 border-emerald-400 text-emerald-950' : (($score_val >= 65) ? 'bg-amber-100 border-amber-300 text-amber-950' : 'bg-rose-100 border-rose-300 text-rose-950'));
                    $cases_val = $sm['criminal_cases'];
                    $fund_tile = ($cases_val === null) ? 'bg-slate-100 border-slate-300 text-slate-700' : (($cases_val === 0) ? 'bg-emerald-100 border-emerald-400 text-emerald-950' : 'bg-rose-100 border-rose-300 text-rose-950');
                    $c_label = $seat['constituency_en'] ?? $seat['constituency'];
                    $seat_url = 'report-card?type=' . ($seat_is_mp ? 'mp' : 'mla') . '&name=' . urlencode($seat['name']) . '&const=' . urlencode($c_label);
                ?>
                    <a
                        href="<?php echo htmlspecialchars($seat_url); ?>"
                        data-party-cls="<?php echo $party_tile; ?>"
                        data-score-cls="<?php echo $score_tile; ?>"
                        data-fund-cls="<?php echo $fund_tile; ?>"
                        data-party-val="<?php echo htmlspecialchars($p_code); ?>"
                        data-score-val="<?php echo $sm['score'] !== null ? ('Score ' . $sm['score']) : 'Pending'; ?>"
                        data-fund-val="<?php echo $cases_val === null ? 'Affidavit N/A' : ($cases_val === 0 ? 'Clean (0)' : $cases_val . ' Case(s)'); ?>"
                        class="hm-tile p-2.5 rounded-xl border text-left transition-all hover:scale-[1.03] shadow-sm <?php echo $party_tile; ?>"
                        title="<?php echo htmlspecialchars($c_label . ' — ' . $seat['name']); ?>"
                    >
                        <div class="text-[10px] font-black opacity-75">#<?php echo htmlspecialchars((string)($seat['no'] ?? $seat['constituency_no'] ?? '')); ?></div>
                        <div class="text-xs font-extrabold truncate"><?php echo htmlspecialchars($c_label); ?></div>
                        <div class="hm-metric text-[10px] font-black mt-0.5 truncate"><?php echo htmlspecialchars($p_code); ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- REPRESENTATIVES OF SELECTED STATE WITH PHOTOS & REPORT CARDS -->
        <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm">
            
            <!-- Tab Controls -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-4 border-b border-slate-200">
                <div>
                    <h3 class="text-2xl font-black text-slateNavy">
                        Elected Representatives from <?php echo htmlspecialchars($current_state_info['name']); ?>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Click on any representative to inspect verified photos, ECI disclosures, and PRS activity.
                    </p>
                </div>

                <!-- Tabs -->
                <div class="flex flex-wrap rounded-xl p-1 bg-slate-100 border border-slate-200">
                    <a href="states.php?state=<?php echo $selected_slug; ?>&tab=all" class="px-4 py-1.5 text-xs font-bold rounded-lg transition-all <?php echo $active_tab==='all'?'bg-white text-slateNavy shadow':'text-slate-600'; ?>">
                        All (<?php echo count($state_mps) + count($state_rs) + count($state_mlas); ?>)
                    </a>
                    <a href="states.php?state=<?php echo $selected_slug; ?>&tab=mps" class="px-4 py-1.5 text-xs font-bold rounded-lg transition-all <?php echo $active_tab==='mps'?'bg-brandTeal text-white shadow':'text-slate-600'; ?>">
                        Lok Sabha (<?php echo count($state_mps); ?>)
                    </a>
                    <?php if (count($state_rs) > 0): ?>
                        <a href="states.php?state=<?php echo $selected_slug; ?>&tab=rs" class="px-4 py-1.5 text-xs font-bold rounded-lg transition-all <?php echo $active_tab==='rs'?'bg-brandOrange text-white shadow':'text-slate-600'; ?>">
                            Rajya Sabha (<?php echo count($state_rs); ?>)
                        </a>
                    <?php endif; ?>
                    <?php if (count($state_mlas) > 0): ?>
                        <a href="states.php?state=<?php echo $selected_slug; ?>&tab=mlas" class="px-4 py-1.5 text-xs font-bold rounded-lg transition-all <?php echo $active_tab==='mlas'?'bg-brandTeal text-white shadow':'text-slate-600'; ?>">
                            MLAs (<?php echo count($state_mlas); ?>)
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- List Grid -->
            <?php 
            $display_reps = [];
            if ($active_tab === 'all') {
                foreach ($state_mps as $m) { $m['_card_type'] = 'mp'; $display_reps[] = $m; }
                foreach ($state_rs as $m) { $m['_card_type'] = 'rs'; $display_reps[] = $m; }
                foreach ($state_mlas as $m) { $m['_card_type'] = 'mla'; $display_reps[] = $m; }
            } elseif ($active_tab === 'mps') {
                foreach ($state_mps as $m) { $m['_card_type'] = 'mp'; $display_reps[] = $m; }
            } elseif ($active_tab === 'rs') {
                foreach ($state_rs as $m) { $m['_card_type'] = 'rs'; $display_reps[] = $m; }
            } else {
                foreach ($state_mlas as $m) { $m['_card_type'] = 'mla'; $display_reps[] = $m; }
            }
            ?>

            <?php
            $per_page = 48;
            $total_reps = count($display_reps);
            $total_pages = max(1, (int)ceil($total_reps / $per_page));
            $page = max(1, min($total_pages, (int)($_GET['page'] ?? 1)));
            $paged_reps = array_slice($display_reps, ($page - 1) * $per_page, $per_page);
            ?>

            <?php if (empty($display_reps)): ?>
                <div class="p-8 text-center text-slate-500">
                    <p class="font-bold">Full database sync for <?php echo htmlspecialchars($current_state_info['name']); ?> in progress.</p>
                    <p class="text-xs mt-1">Browse Bihar and Jharkhand for complete seat-by-seat live data.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    <?php foreach ($paged_reps as $rep):
                        $card_rep = $rep;
                        $card_type = $rep['_card_type'];
                        include __DIR__ . '/includes/rep_card.php';
                    endforeach; ?>
                </div>
                <?php kp_render_pagination('states', ['state' => $selected_slug, 'tab' => $active_tab, 'lang' => $current_lang], $page, $total_pages); ?>
            <?php endif; ?>

        </div>

    </div>
</main>

<script>
function setHeatmapLayer(layer, btn) {
    document.querySelectorAll('.hm-btn').forEach(b => {
        b.classList.remove('bg-brandNavy', 'text-white', 'shadow-sm');
        b.classList.add('bg-slate-100', 'text-slateNavy', 'border', 'border-slate-300');
    });
    btn.classList.remove('bg-slate-100', 'text-slateNavy', 'border', 'border-slate-300');
    btn.classList.add('bg-brandNavy', 'text-white', 'shadow-sm');

    const allCls = ['bg-slate-100','border-slate-300','text-slateNavy','bg-orange-100','border-orange-300','text-orange-950','bg-sky-100','border-sky-300','text-sky-950','bg-emerald-100','border-emerald-300','border-emerald-400','text-emerald-950','bg-green-100','border-green-300','text-green-950','bg-amber-100','border-amber-300','text-amber-950','bg-indigo-100','border-indigo-300','text-indigo-950','bg-rose-100','border-rose-300','text-rose-950'];
    document.querySelectorAll('.hm-tile').forEach(tile => {
        tile.classList.remove(...allCls);
        const cls = tile.dataset[layer + 'Cls'].split(' ');
        tile.classList.add(...cls);
        tile.querySelector('.hm-metric').textContent = tile.dataset[layer + 'Val'];
    });
}

function setIndiaMapLayer(layer, btn) {
    document.querySelectorAll('.imap-btn').forEach(b => {
        b.classList.remove('bg-brandNavy', 'text-white', 'shadow-sm');
        b.classList.add('bg-slate-100', 'text-slateNavy', 'border', 'border-slate-300');
    });
    btn.classList.remove('bg-slate-100', 'text-slateNavy', 'border', 'border-slate-300');
    btn.classList.add('bg-brandNavy', 'text-white', 'shadow-sm');

    const legend = document.getElementById('india-map-legend');
    const legends = {
        default: '',
        turnout: '<span><i class="inline-block w-3 h-3 rounded bg-emerald-900 align-middle mr-1"></i>75%+</span><span><i class="inline-block w-3 h-3 rounded bg-emerald-500 align-middle mr-1"></i>65–74%</span><span><i class="inline-block w-3 h-3 rounded bg-yellow-300 align-middle mr-1"></i>55–64%</span><span><i class="inline-block w-3 h-3 rounded bg-orange-400 align-middle mr-1"></i>&lt;55%</span>',
        score: '<span><i class="inline-block w-3 h-3 rounded bg-green-700 align-middle mr-1"></i>80+</span><span><i class="inline-block w-3 h-3 rounded bg-green-400 align-middle mr-1"></i>70–79</span><span><i class="inline-block w-3 h-3 rounded bg-yellow-300 align-middle mr-1"></i>60–69</span><span><i class="inline-block w-3 h-3 rounded bg-red-300 align-middle mr-1"></i>&lt;60</span>',
        clean: '<span><i class="inline-block w-3 h-3 rounded bg-teal-700 align-middle mr-1"></i>75%+ Clean</span><span><i class="inline-block w-3 h-3 rounded bg-sky-400 align-middle mr-1"></i>50–74%</span><span><i class="inline-block w-3 h-3 rounded bg-amber-400 align-middle mr-1"></i>25–49%</span><span><i class="inline-block w-3 h-3 rounded bg-red-400 align-middle mr-1"></i>&lt;25%</span>',
        party: '<span><i class="inline-block w-3 h-3 rounded bg-orange-400 align-middle mr-1"></i>BJP</span><span><i class="inline-block w-3 h-3 rounded bg-sky-400 align-middle mr-1"></i>INC</span><span><i class="inline-block w-3 h-3 rounded bg-teal-400 align-middle mr-1"></i>AITC</span><span><i class="inline-block w-3 h-3 rounded bg-green-400 align-middle mr-1"></i>SP/RJD/JD</span><span><i class="inline-block w-3 h-3 rounded bg-red-400 align-middle mr-1"></i>DMK/Left</span><span><i class="inline-block w-3 h-3 rounded bg-yellow-400 align-middle mr-1"></i>TDP/Others</span>'
    };
    if (legend) {
        if (legends[layer]) {
            legend.innerHTML = legends[layer];
            legend.classList.remove('hidden');
        } else {
            legend.classList.add('hidden');
        }
    }

    document.querySelectorAll('.state-path').forEach(p => {
        const fill = p.dataset[layer + 'Fill'] || p.dataset.defaultFill;
        if (fill) {
            p.setAttribute('fill', fill);
        }
        if (layer === 'default' && p.dataset.selected === '1') {
            p.setAttribute('stroke', '#0D1C3E');
            p.setAttribute('stroke-width', '2');
        }
    });
    document.querySelectorAll('.state-code-label').forEach(lbl => {
        if (lbl.dataset.selected === '1') {
            lbl.setAttribute('fill', layer === 'default' ? '#ffffff' : '#1e293b');
        }
    });
}

// Handle SVG interactive state hover tooltip and clicks
document.addEventListener('DOMContentLoaded', () => {
    const paths = document.querySelectorAll('.state-path');
    const tooltip = document.getElementById('map-tooltip');
    const tooltipName = document.getElementById('tooltip-name');
    const tooltipStat = document.getElementById('tooltip-stat');
    const mapContainer = tooltip ? tooltip.parentElement : null;

    paths.forEach(p => {
        p.addEventListener('click', () => {
            const stateId = p.getAttribute('data-id');
            if (stateId) {
                window.location.href = 'states?state=' + encodeURIComponent(stateId);
            }
        });

        p.addEventListener('mouseenter', (e) => {
            const name = p.getAttribute('data-name');
            const stat = p.getAttribute('data-stat') || 'Click to view MPs & MLAs';
            if (tooltip && tooltipName) {
                tooltipName.textContent = name;
                if (tooltipStat) tooltipStat.textContent = stat;
                tooltip.classList.remove('opacity-0');
                tooltip.classList.add('opacity-100');
            }
        });

        p.addEventListener('mousemove', (e) => {
            if (tooltip && mapContainer) {
                const rect = mapContainer.getBoundingClientRect();
                const x = e.clientX - rect.left + 14;
                const y = e.clientY - rect.top - 36;
                tooltip.style.left = Math.max(10, Math.min(x, rect.width - 180)) + 'px';
                tooltip.style.top = Math.max(10, y) + 'px';
            }
        });

        p.addEventListener('mouseleave', () => {
            if (tooltip) {
                tooltip.classList.remove('opacity-100');
                tooltip.classList.add('opacity-0');
            }
        });
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
