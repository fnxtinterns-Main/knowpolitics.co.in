<?php
// search.php - Search Representatives (with Photos) and Their Works
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$tab = isset($_GET['tab']) ? strtolower(trim($_GET['tab'])) : 'all';

$all_mlas = get_mlas('all')['data'];
$all_mps = get_mps('all')['data'];
$all_rs_mps = get_rs_mps('all')['data'];
$jan_mudda = kp_load_json_cached('data/jan_mudda.json');

$matched_reps = [];
$matched_works = [];

if ($query !== '') {
    $q = mb_strtolower($query);

    $is_pin_search = (bool)preg_match('/^\d{6}$/', $query);
    if ($is_pin_search) {
        $pinResolved = kp_resolve_pin_reps($query);
        if (!empty($pinResolved['mp'])) {
            $mpHit = $pinResolved['mp'];
            $mpHit['rep_type'] = 'MP (Lok Sabha)';
            $matched_reps[] = $mpHit;
            foreach ($pinResolved['mlas'] as $cm) {
                $cm['rep_type'] = 'MLA (Vidhan Sabha)';
                $matched_reps[] = $cm;
            }
        }
    }

    if (!$is_pin_search || empty($matched_reps)) {
        // Search MPs
        foreach ($all_mps as $m) {
            if (kp_fuzzy_match_record($m, $query)) {
                $m['rep_type'] = 'MP (Lok Sabha)';
                $matched_reps[] = $m;
            }
        }

        // Search MLAs
        foreach ($all_mlas as $m) {
            if (kp_fuzzy_match_record($m, $query)) {
                $m['rep_type'] = 'MLA (Vidhan Sabha)';
                $matched_reps[] = $m;
            }
        }

        // Search Rajya Sabha MPs
        foreach ($all_rs_mps as $m) {
            if (kp_fuzzy_match_record($m, $query)) {
                $m['rep_type'] = 'MP (Rajya Sabha)';
                $matched_reps[] = $m;
            }
        }
    }

    // Search Approved Citizen Local Issues (Jan-Mudda)
    foreach ($jan_mudda as $jm) {
        if (($jm['status'] ?? '') !== 'approved') continue;
        if (mb_stripos($jm['title'] ?? '', $q) !== false ||
            mb_stripos($jm['details'] ?? '', $q) !== false ||
            mb_stripos($jm['category'] ?? '', $q) !== false ||
            mb_stripos($jm['constituency'] ?? '', $q) !== false) {
            $matched_works[] = $jm;
        }
    }
} else {
    // Default recommendations if search is empty
    $matched_reps = array_slice($all_mps, 0, 8);
    $matched_works = array_values(array_filter($jan_mudda, fn($jm) => ($jm['status'] ?? '') === 'approved'));
}

include __DIR__ . '/includes/header.php';
?>

<main class="flex-grow bg-offwhite py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Search Header Bar -->
        <div class="max-w-3xl mx-auto mb-10 text-center">
            <h1 class="text-3xl sm:text-4xl font-black text-slateNavy tracking-tight mb-2">
                <?php echo ($current_lang === 'hi') ? 'जनप्रतिनिधि एवं विकास कार्य खोजें' : 'Search Representatives & Development Works'; ?>
            </h1>
            <p class="text-sm text-slate-600 mb-6">
                <?php echo ($current_lang === 'hi') ? 'सांसद, विधायक, राज्यसभा सांसद, क्षेत्र या पिन कोड (जैसे 800001) से खोजें' : 'Search by MP, MLA, Rajya Sabha MP, constituency, PIN code, or civic issue'; ?>
            </p>

            <form method="GET" action="search.php" class="relative max-w-2xl mx-auto">
                <input type="hidden" name="lang" value="<?php echo htmlspecialchars($current_lang); ?>">
                <div class="flex items-center bg-white rounded-2xl shadow-md border-2 border-slate-300 focus-within:border-brandTeal p-2 transition-all">
                    <div class="pl-3 pr-2 text-slate-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <input 
                        type="text" 
                        name="q" 
                        value="<?php echo htmlspecialchars($query); ?>" 
                        placeholder="<?php echo ($current_lang === 'hi') ? 'नाम, लोकसभा/विधानसभा क्षेत्र या 6 अंकों का PIN डालें...' : 'Search representative, constituency, or 6-digit PIN (e.g. Chirag, Kharge, 834001)...'; ?>" 
                        class="w-full bg-transparent text-slate-800 placeholder-slate-400 font-semibold focus:outline-none text-base"
                    >
                    <button type="submit" class="bg-brandOrange hover:bg-brandOrangeDark text-white font-bold px-6 py-2.5 rounded-xl shadow text-sm transition-all">
                        <?php echo __t('search_btn'); ?>
                    </button>
                </div>
            </form>
        </div>

        <!-- Result Tabs -->
        <div class="flex border-b border-slate-200 mb-8 space-x-6">
            <a href="search.php?q=<?php echo urlencode($query); ?>&tab=all" class="pb-3 text-sm font-extrabold border-b-2 transition-colors <?php echo $tab === 'all' ? 'border-brandTeal text-brandTeal' : 'border-transparent text-slate-500 hover:text-slate-800'; ?>">
                All Results (<?php echo count($matched_reps) + count($matched_works); ?>)
            </a>
            <a href="search.php?q=<?php echo urlencode($query); ?>&tab=reps" class="pb-3 text-sm font-extrabold border-b-2 transition-colors <?php echo $tab === 'reps' ? 'border-brandTeal text-brandTeal' : 'border-transparent text-slate-500 hover:text-slate-800'; ?>">
                Representatives & Photos (<?php echo count($matched_reps); ?>)
            </a>
            <a href="search.php?q=<?php echo urlencode($query); ?>&tab=works" class="pb-3 text-sm font-extrabold border-b-2 transition-colors <?php echo $tab === 'works' ? 'border-brandTeal text-brandTeal' : 'border-transparent text-slate-500 hover:text-slate-800'; ?>">
                Development Works (<?php echo count($matched_works); ?>)
            </a>
        </div>

        <!-- 1. REPRESENTATIVES WITH PHOTOS -->
        <?php if ($tab === 'all' || $tab === 'reps'): ?>
            <div class="mb-12">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-black text-slateNavy flex items-center gap-2">
                        <span>👤 Representatives with Photos</span>
                        <span class="text-xs bg-slate-200 text-slate-700 px-2 py-0.5 rounded-full font-bold"><?php echo count($matched_reps); ?></span>
                    </h2>
                </div>

                <?php if (empty($matched_reps)): ?>
                    <p class="text-sm text-slate-500 bg-white p-6 rounded-2xl border border-slate-200 text-center">No representatives matched your search query.</p>
                <?php else: ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                        <?php foreach ($matched_reps as $m):
                            $card_rep = $m;
                            $rt = $m['rep_type'] ?? '';
                            $card_type = (strpos($rt, 'MLA') !== false)
                                ? 'mla'
                                : ((strpos($rt, 'Rajya Sabha') !== false) ? 'rs' : 'mp');
                            include __DIR__ . '/includes/rep_card.php';
                        endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- 2. CITIZEN JAN-MUDDA & OFFICIAL WORKS PORTALS -->
        <?php if ($tab === 'all' || $tab === 'works'): ?>
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-black text-slateNavy flex items-center gap-2">
                        <span>📢 Citizen-Reported Local Issues &amp; Official Works Portals</span>
                        <span class="text-xs bg-slate-200 text-slate-700 px-2 py-0.5 rounded-full font-bold"><?php echo count($matched_works); ?></span>
                    </h2>
                </div>

                <?php if (empty($matched_works)): ?>
                    <div class="bg-white p-6 rounded-2xl border border-slate-200 text-sm text-slate-600 space-y-4">
                        <p class="font-semibold">No citizen-submitted issues matched yet. KnowPolitics never displays template or estimated project costs — inspect official government work sanctions directly below, or submit a verified local issue on your MP/MLA's report card.</p>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                            <a href="https://mplads.mospi.gov.in" target="_blank" rel="noopener noreferrer" class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 font-bold text-emerald-900 hover:bg-emerald-100">💰 MoSPI MPLADS e-Sakshi ↗</a>
                            <a href="https://omms.nic.in" target="_blank" rel="noopener noreferrer" class="p-3.5 rounded-xl bg-blue-50 border border-blue-200 font-bold text-brandNavy hover:bg-blue-100">🛣️ PMGSY Rural Roads (OMMS) ↗</a>
                            <a href="https://ejalshakti.gov.in/jjmreport/JJMByState.aspx" target="_blank" rel="noopener noreferrer" class="p-3.5 rounded-xl bg-cyan-50 border border-cyan-200 font-bold text-cyan-900 hover:bg-cyan-100">💧 Jal Jeevan Mission Reports ↗</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <?php foreach ($matched_works as $jm): ?>
                            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-100 text-amber-900">
                                            <?php echo htmlspecialchars($jm['category'] ?? 'Civic Issue'); ?>
                                        </span>
                                        <span class="text-xs font-bold text-slate-500">👍 <?php echo (int)($jm['upvotes'] ?? 0); ?></span>
                                    </div>
                                    <h3 class="text-base font-bold text-slateNavy mb-1">
                                        <?php echo htmlspecialchars($jm['title'] ?? ''); ?>
                                    </h3>
                                    <div class="text-xs text-slate-500 mb-2">
                                        📍 <?php echo htmlspecialchars($jm['constituency'] ?? ''); ?>, <?php echo htmlspecialchars($jm['state'] ?? ''); ?>
                                    </div>
                                    <p class="text-xs text-slate-600"><?php echo htmlspecialchars($jm['details'] ?? ''); ?></p>
                                </div>
                                <div class="pt-3 mt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                                    <span class="text-slate-500 font-medium">Reported: <?php echo htmlspecialchars($jm['created_at'] ?? ''); ?></span>
                                    <a href="report-card?const=<?php echo urlencode($jm['constituency'] ?? ''); ?>" class="text-brandTeal font-bold hover:underline">
                                        Constituency Report →
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
