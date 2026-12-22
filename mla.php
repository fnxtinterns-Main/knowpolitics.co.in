<?php
// mla.php - MLA Directory (Bihar & Jharkhand)
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

// Filter by state, party, sort, and search from query params
$state_filter = isset($_GET['state']) ? strtolower(trim($_GET['state'])) : 'all';
$party_filter = isset($_GET['party']) ? trim($_GET['party']) : 'all';
$sort_by = isset($_GET['sort']) ? trim($_GET['sort']) : 'default';
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';

// Fetch data using DB layer (MySQL with automatic JSON fallback)
$mla_result = get_mlas($state_filter, $search_query);
$party_options = kp_extract_party_options($mla_result['data']);
$filtered_mlas = kp_filter_and_sort_reps($mla_result['data'], $party_filter, $sort_by, false);
$data_source = $mla_result['source'];

// Dynamic Filtered CSV Export
if (isset($_GET['download']) && $_GET['download'] === 'csv') {
    $csv_rows = [];
    foreach ($filtered_mlas as $r) {
        $met = kp_rep_metrics($r, false);
        $csv_rows[] = [
            $r['constituency_no'] ?? $r['no'] ?? '',
            $r['name'],
            $r['state'],
            $r['constituency'],
            $r['party_code'] ?? ($r['party'] ?? ''),
            $r['category'] ?? 'General',
            $met['score'],
            $met['grade'],
            $met['assets_cr'],
            $met['criminal_cases'],
            $met['education'],
            $met['election_result']['winner_pct'] ?? '',
            $met['election_result']['margin_votes'] ?? '',
        ];
    }
    kp_send_csv(
        'knowpolitics-mlas.csv',
        ['Seat #', 'Name', 'State', 'Constituency', 'Party', 'Category', 'Verified Score', 'Grade', 'Assets (Cr)', 'Criminal Cases', 'Education', 'Latest Vote %', 'Margin Votes'],
        $csv_rows
    );
}

// Pagination (48 cards per page for fast mobile load)
$per_page = 48;
$total_items = count($filtered_mlas);
$total_pages = max(1, (int)ceil($total_items / $per_page));
$page = max(1, min($total_pages, (int)($_GET['page'] ?? 1)));
$paged_mlas = array_slice($filtered_mlas, ($page - 1) * $per_page, $per_page);

// Counts for tabs
$all_count = count(get_mlas('all')['data']);
$bihar_count = count(get_mlas('bihar')['data']);
$jharkhand_count = count(get_mlas('jharkhand')['data']);

include __DIR__ . '/includes/header.php';
?>

<main class="flex-grow bg-offwhite py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Header & Breadcrumb -->
        <div class="mb-6">
            <div class="flex items-center gap-2 text-xs text-textMuted font-bold uppercase tracking-wider mb-2">
                <a href="index.php?lang=<?php echo $current_lang; ?>" class="hover:text-brandTeal"><?php echo __t('nav_home'); ?></a>
                <span>/</span>
                <span class="text-slateNavy"><?php echo ($current_lang === 'hi') ? 'विधायक सूची' : 'MLA Directory'; ?></span>
            </div>
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div>
                    <h1 class="text-3xl sm:text-4xl font-extrabold text-slateNavy tracking-tight">
                        <?php echo ($current_lang === 'hi') ? 'माननीय विधायक (MLA) सूची' : 'Members of Legislative Assembly (MLAs)'; ?>
                    </h1>
                    <p class="text-sm text-slate-600 mt-1">
                        <?php echo ($current_lang === 'hi') 
                            ? 'बिहार (243) एवं झारखंड (81) विधानसभा के सभी 324 निर्वाचित जनप्रतिनिधियों का आधिकारिक विवरण' 
                            : 'Official directory of all 324 elected MLAs from Bihar (243) & Jharkhand (81) Legislative Assemblies'; ?>
                    </p>
                </div>

                <!-- Live Status & Counter Badge -->
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-white border border-slate-300 text-slate-700 shadow-sm">
                        <span class="w-2 h-2 rounded-full <?php echo $data_source === 'MySQL Database' ? 'bg-emerald-500' : 'bg-cyan-500'; ?> animate-pulse"></span>
                        <span><?php echo $data_source; ?></span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 bg-slateNavy text-white px-3.5 py-1.5 rounded-xl shadow-sm text-xs font-bold">
                        <span><?php echo count($filtered_mlas); ?> <?php echo ($current_lang === 'hi') ? 'प्रतिनिधि' : 'Members'; ?></span>
                    </span>
                </div>
            </div>
        </div>

        <!-- Share & Export Data Toolbar -->
        <div class="bg-gradient-to-r from-brandNavyDark via-brandNavy to-brandNavyDark text-white rounded-2xl p-4 sm:p-5 mb-8 shadow-md flex flex-col md:flex-row md:items-center justify-between gap-4 border border-brandNavy/60">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="text-xs font-black uppercase tracking-wider text-brandOrange">MySQL & Open Data</span>
                    <span class="text-[10px] bg-brandOrange/20 text-amber-200 px-2 py-0.5 rounded border border-brandOrange/40">Ready to Share</span>
                </div>
                <p class="text-xs text-slate-300">
                    <?php echo ($current_lang === 'hi') 
                        ? 'संपूर्ण 324 विधायकों का सत्यापित डेटा Excel / CSV में डाउनलोड करें:' 
                        : 'Download all 324 verified MLA records in Excel / CSV:'; ?>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="mla?<?php echo http_build_query(array_filter(['state' => $state_filter !== 'all' ? $state_filter : null, 'party' => $party_filter !== 'all' ? $party_filter : null, 'sort' => $sort_by !== 'default' ? $sort_by : null, 'q' => $search_query ?: null, 'download' => 'csv'])); ?>" class="inline-flex items-center gap-1.5 bg-brandOrange hover:bg-brandOrangeDark text-white text-xs font-black px-4 py-2 rounded-xl transition-all shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span><?php echo ($state_filter !== 'all' || $party_filter !== 'all' || $search_query !== '') ? 'Export Filtered CSV (' . count($filtered_mlas) . ')' : 'Excel / CSV'; ?></span>
                </a>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6 mb-8 shadow-sm">
            <form method="GET" action="mla" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                <input type="hidden" name="lang" value="<?php echo htmlspecialchars($current_lang); ?>">
                <?php if ($state_filter !== 'all'): ?>
                    <input type="hidden" name="state" value="<?php echo htmlspecialchars($state_filter); ?>">
                <?php endif; ?>

                <!-- State Filter Tabs -->
                <div class="sm:col-span-4 flex rounded-lg p-1 bg-slate-100 border border-slate-200">
                    <a href="mla?state=all&lang=<?php echo $current_lang; ?>" 
                       class="flex-1 text-center py-2 text-xs font-bold rounded-md transition-all <?php echo ($state_filter === 'all') ? 'bg-white text-slateNavy shadow' : 'text-slate-600 hover:text-slateNavy'; ?>">
                        <?php echo ($current_lang === 'hi') ? 'सभी (' . $all_count . ')' : 'All (' . $all_count . ')'; ?>
                    </a>
                    <a href="mla?state=bihar&lang=<?php echo $current_lang; ?>" 
                       class="flex-1 text-center py-2 text-xs font-bold rounded-md transition-all <?php echo ($state_filter === 'bihar') ? 'bg-stateBihar text-white shadow' : 'text-slate-600 hover:text-stateBihar'; ?>">
                        <?php echo __t('state_bihar'); ?> (<?php echo $bihar_count; ?>)
                    </a>
                    <a href="mla?state=jharkhand&lang=<?php echo $current_lang; ?>" 
                       class="flex-1 text-center py-2 text-xs font-bold rounded-md transition-all <?php echo ($state_filter === 'jharkhand') ? 'bg-stateJharkhand text-white shadow' : 'text-slate-600 hover:text-stateJharkhand'; ?>">
                        <?php echo __t('state_jharkhand'); ?> (<?php echo $jharkhand_count; ?>)
                    </a>
                </div>

                <!-- Party Filter -->
                <div class="sm:col-span-2">
                    <select name="party" onchange="this.form.submit()" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold text-slateNavy focus:outline-none focus:border-brandOrange">
                        <option value="all">-- All Parties --</option>
                        <?php foreach ($party_options as $pCode => $pCnt): ?>
                            <option value="<?php echo htmlspecialchars($pCode); ?>" <?php echo (strcasecmp($party_filter, $pCode) === 0) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($pCode); ?> (<?php echo $pCnt; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Sort Selector -->
                <div class="sm:col-span-2">
                    <select name="sort" onchange="this.form.submit()" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold text-slateNavy focus:outline-none focus:border-brandOrange">
                        <option value="default" <?php echo $sort_by === 'default' ? 'selected' : ''; ?>>Sort: Seat #</option>
                        <option value="score_desc" <?php echo $sort_by === 'score_desc' ? 'selected' : ''; ?>>Highest Score</option>
                        <option value="margin_desc" <?php echo $sort_by === 'margin_desc' ? 'selected' : ''; ?>>Victory Margin</option>
                        <option value="clean_first" <?php echo $sort_by === 'clean_first' ? 'selected' : ''; ?>>0 Criminal Cases</option>
                        <option value="assets_desc" <?php echo $sort_by === 'assets_desc' ? 'selected' : ''; ?>>Declared Assets</option>
                    </select>
                </div>

                <!-- Search Input + Button -->
                <div class="sm:col-span-4 flex gap-2">
                    <input 
                        type="text" 
                        name="q" 
                        value="<?php echo htmlspecialchars($search_query); ?>" 
                        placeholder="<?php echo ($current_lang === 'hi') ? 'विधायक का नाम, क्षेत्र या दल खोजें...' : 'Search by name, constituency or party...'; ?>" 
                        class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs sm:text-sm focus:outline-none focus:border-brandTeal focus:ring-1 focus:ring-brandTeal"
                    >
                    <button type="submit" class="bg-brandOrange hover:bg-brandOrangeDark text-white font-bold text-xs px-4 py-2 rounded-xl shadow transition-all flex-shrink-0">
                        <?php echo __t('search_btn'); ?>
                    </button>
                </div>
            </form>
        </div>

        <!-- MLA Grid -->
        <?php if (empty($filtered_mlas)): ?>
            <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center text-slate-500">
                <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <p class="font-bold text-lg text-slate-700">कोई रिकॉर्ड नहीं मिला</p>
                <p class="text-xs text-slate-400 mt-1">कृपया भिन्न खोज शब्द दर्ज करें या सभी राज्यों का चयन करें।</p>
                <a href="mla.php?lang=<?php echo $current_lang; ?>" class="inline-block mt-4 text-xs font-bold text-brandTeal hover:underline">सभी विधायक देखें</a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php foreach ($paged_mlas as $mla):
                    $card_rep = $mla;
                    $card_type = 'mla';
                    include __DIR__ . '/includes/rep_card.php';
                endforeach; ?>
            </div>

            <?php kp_render_pagination('mla', ['state' => $state_filter !== 'all' ? $state_filter : null, 'party' => $party_filter !== 'all' ? $party_filter : null, 'sort' => $sort_by !== 'default' ? $sort_by : null, 'q' => $search_query ?: null, 'lang' => $current_lang], $page, $total_pages); ?>
        <?php endif; ?>

    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
