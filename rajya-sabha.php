<?php
// rajya-sabha.php - Rajya Sabha (Council of States) Members Directory + CSV Export
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

$state_filter = isset($_GET['state']) ? strtolower(trim($_GET['state'])) : 'all';
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';

$rs_result = get_rs_mps($state_filter, $search_query);
$filtered_rs = $rs_result['data'];

// 1-Click CSV Export
if (isset($_GET['download']) && $_GET['download'] === 'csv') {
    $csv_rows = [];
    foreach ($filtered_rs as $r) {
        $csv_rows[] = [
            $r['no'],
            $r['name'],
            $r['state'],
            $r['party'],
            $r['field'] ?? '',
            $r['term_start'] ?? '',
            $r['term_end'] ?? '',
        ];
    }
    kp_send_csv(
        'knowpolitics-rajya-sabha-mps.csv',
        ['Seat #', 'Member Name', 'State / UT / Nominated', 'Party', 'Nominated Field', 'Term Start', 'Term End'],
        $csv_rows
    );
}

$per_page = 48;
$total_items = count($filtered_rs);
$total_pages = max(1, (int)ceil($total_items / $per_page));
$page = max(1, min($total_pages, (int)($_GET['page'] ?? 1)));
$paged_rs = array_slice($filtered_rs, ($page - 1) * $per_page, $per_page);

$all_rs_list = get_rs_mps('all')['data'];
$all_count = count($all_rs_list);
$all_rs_states = [];
foreach ($all_rs_list as $m) {
    $st = $m['state'] ?? '';
    if ($st !== '') $all_rs_states[$st] = true;
}
$all_rs_states = array_keys($all_rs_states);
sort($all_rs_states);

$page_title = ($current_lang === 'hi' ? 'राज्यसभा सांसद (Rajya Sabha MPs)' : 'Rajya Sabha MPs Directory (Council of States)') . ' | KNOW POLITICS';
include __DIR__ . '/includes/header.php';
?>

<main class="flex-grow bg-offwhite py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Breadcrumb & Title -->
        <div class="mb-6">
            <div class="flex items-center gap-2 text-xs text-textMuted font-bold uppercase tracking-wider mb-2">
                <a href="./" class="hover:text-brandTeal"><?php echo __t('nav_home'); ?></a>
                <span>/</span>
                <span class="text-slateNavy"><?php echo ($current_lang === 'hi') ? 'राज्यसभा सांसद सूची' : 'Rajya Sabha MPs'; ?></span>
            </div>
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div>
                    <h1 class="text-3xl sm:text-4xl font-extrabold text-slateNavy tracking-tight">
                        <?php echo ($current_lang === 'hi') ? 'राज्यसभा सांसद (Rajya Sabha MPs) सूची' : 'Members of Parliament (Rajya Sabha)'; ?>
                    </h1>
                    <p class="text-sm text-slate-600 mt-1">
                        <?php echo ($current_lang === 'hi')
                            ? 'सभी राज्यों, केंद्रशासित प्रदेशों व मनोनीत (Nominated) राज्यसभा सांसदों का आधिकारिक कार्यकाल व पार्टी रिकॉर्ड'
                            : 'Complete directory of sitting Rajya Sabha MPs across States, UTs & Nominated seats with official term dates'; ?>
                    </p>
                </div>

                <div class="flex items-center gap-2 text-xs font-semibold px-3 py-1.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 self-start md:self-auto">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span><?php echo $all_count; ?> Sitting MPs • <?php echo count($filtered_rs); ?> Matching</span>
                </div>
            </div>
        </div>

        <!-- CSV Export Banner -->
        <div class="bg-gradient-to-r from-brandNavyDark to-brandNavy text-white rounded-2xl p-4 sm:p-5 mb-6 shadow-md flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h2 class="text-base font-black text-white flex items-center gap-2">
                    <span>🏛️</span>
                    <span><?php echo ($current_lang === 'hi') ? 'सत्यापित राज्यसभा सांसद डेटा डाउनलोड' : 'Verified Rajya Sabha MPs Data Export'; ?></span>
                </h2>
                <p class="text-xs text-slate-300">
                    <?php echo ($current_lang === 'hi')
                        ? 'राज्य, पार्टी और कार्यकाल (Term Start / End) के साथ सत्यापित Excel / CSV डाउनलोड करें:'
                        : 'Download verified Rajya Sabha MP list with State, Party, and Term Dates in Excel / CSV:'; ?>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="rajya-sabha?<?php echo http_build_query(array_filter(['state' => $state_filter !== 'all' ? $state_filter : null, 'q' => $search_query ?: null, 'download' => 'csv'])); ?>" class="inline-flex items-center gap-1.5 bg-brandOrange hover:bg-brandOrangeDark text-white text-xs font-black px-4 py-2 rounded-xl transition-all shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Excel / CSV</span>
                </a>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6 mb-8 shadow-sm">
            <form method="GET" action="rajya-sabha" class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-center">
                <input type="hidden" name="lang" value="<?php echo htmlspecialchars($current_lang); ?>">

                <div class="sm:col-span-6 flex flex-col sm:flex-row gap-2">
                    <a href="rajya-sabha?lang=<?php echo htmlspecialchars($current_lang); ?>" class="px-4 py-2 text-xs font-bold rounded-lg text-center border transition-all <?php echo $state_filter === 'all' ? 'bg-brandNavy text-white border-brandNavy shadow-sm' : 'bg-slate-100 text-slate-600 border-slate-200 hover:text-slate-900'; ?>">
                        All India (<?php echo $all_count; ?>)
                    </a>
                    <select name="state" onchange="this.form.submit()" class="flex-grow bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs font-bold text-slateNavy focus:outline-none focus:border-brandOrange">
                        <option value="all" <?php echo $state_filter === 'all' ? 'selected' : ''; ?>>-- Filter by State / Nominated --</option>
                        <?php foreach ($all_rs_states as $stName):
                            $stSlug = ($stName === 'Nominated') ? 'nominated' : kp_normalize_state_slug($stName);
                            $isSel = ($state_filter === strtolower($stName) || $state_filter === $stSlug);
                        ?>
                            <option value="<?php echo htmlspecialchars($stSlug); ?>" <?php echo $isSel ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($stName); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="sm:col-span-6 flex gap-2">
                    <input
                        type="text"
                        name="q"
                        value="<?php echo htmlspecialchars($search_query); ?>"
                        placeholder="Search Rajya Sabha MP name, state, or party..."
                        class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2 text-sm font-medium focus:outline-none focus:border-brandOrange"
                    >
                    <button type="submit" class="bg-brandOrange hover:bg-brandOrangeDark text-white font-bold px-5 py-2 rounded-xl text-sm transition-all flex-shrink-0">
                        Search
                    </button>
                </div>
            </form>
        </div>

        <!-- Rajya Sabha MP Cards -->
        <?php if (empty($paged_rs)): ?>
            <div class="bg-white border border-slate-200 rounded-2xl p-10 text-center text-slate-500">
                No matching Rajya Sabha MPs found. <a href="rajya-sabha" class="text-brandOrange font-bold hover:underline">Reset filters</a>.
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($paged_rs as $m):
                    $rcUrl = 'report-card?type=rs&name=' . urlencode($m['name']) . '&const=' . urlencode($m['constituency_en']);
                ?>
                    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm hover:shadow-md transition-all flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-3 mb-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-brandNavy to-brandOrange text-white font-black text-base flex items-center justify-center flex-shrink-0 shadow-sm">
                                        <?php echo htmlspecialchars(kp_avatar_initials($m['name'])); ?>
                                    </div>
                                    <div class="min-w-0">
                                        <h3 class="font-extrabold text-slateNavy text-base truncate" title="<?php echo htmlspecialchars($m['name']); ?>">
                                            <?php echo htmlspecialchars($m['name']); ?>
                                        </h3>
                                        <p class="text-xs font-bold text-brandTeal truncate">
                                            📍 <?php echo htmlspecialchars($m['state']); ?> • Seat #<?php echo (int)$m['no']; ?>
                                        </p>
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 rounded border text-[11px] font-black flex-shrink-0 <?php echo kp_party_badge_class($m['party']); ?>">
                                    <?php echo htmlspecialchars($m['party']); ?>
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50 border border-slate-200/80 rounded-xl p-3 mb-4">
                                <div>
                                    <div class="text-[10px] font-bold uppercase text-slate-400">Term Start</div>
                                    <div class="font-extrabold text-slateNavy"><?php echo htmlspecialchars($m['term_start'] ?: '—'); ?></div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold uppercase text-slate-400">Term End</div>
                                    <div class="font-extrabold text-brandOrange"><?php echo htmlspecialchars($m['term_end'] ?: '—'); ?></div>
                                </div>
                                <?php if (!empty($m['field'])): ?>
                                    <div class="col-span-2 pt-1.5 border-t border-slate-200/70">
                                        <span class="text-[10px] font-bold uppercase text-slate-400">Nominated Field:</span>
                                        <span class="font-bold text-slateNavy"><?php echo htmlspecialchars($m['field']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-100 text-xs">
                            <a href="<?php echo htmlspecialchars($rcUrl); ?>" class="font-black text-brandNavy hover:text-brandOrange transition-colors">
                                View Dossier →
                            </a>
                            <a href="https://sansad.in/rs/members" target="_blank" rel="noopener noreferrer" class="font-bold text-slate-500 hover:text-brandTeal">
                                Sansad.in ↗
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($total_pages > 1): ?>
                <div class="mt-8 flex flex-wrap justify-center gap-2">
                    <?php for ($p = 1; $p <= $total_pages; $p++):
                        $pUrl = 'rajya-sabha?' . http_build_query(array_filter(['state' => $state_filter !== 'all' ? $state_filter : null, 'q' => $search_query ?: null, 'page' => $p, 'lang' => $current_lang]));
                    ?>
                        <a href="<?php echo htmlspecialchars($pUrl); ?>" class="px-3.5 py-2 rounded-xl text-xs font-black border <?php echo $p === $page ? 'bg-brandNavy text-white border-brandNavy' : 'bg-white text-slateNavy border-slate-200 hover:border-brandOrange'; ?>">
                            <?php echo $p; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
