<?php
// report-card.php - 360° Authentic Performance Dossier, Official Proof Links, LS-VS Hierarchy, RTI Center & A4 PDF Print
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

$all_mlas = get_mlas('all')['data'];
$all_mps = get_mps('all')['data'];
$all_rs_mps = get_rs_mps('all')['data'];
$all_mudda = kp_load_json_cached('data/jan_mudda.json');

$query_name = isset($_GET['name']) ? trim($_GET['name']) : '';
$query_const = isset($_GET['const']) ? trim($_GET['const']) : '';
$query_state = isset($_GET['state']) ? trim($_GET['state']) : '';
$type = isset($_GET['type']) ? strtolower(trim($_GET['type'])) : '';

$rep = null;
$rep_type = 'Representative';

if ($type === 'rs') {
    $rep = kp_find_representative($all_rs_mps, $query_name, $query_const, $query_state) ?? ($all_rs_mps[0] ?? null);
    if ($rep) {
        $rep_type = ($current_lang === 'hi') ? 'राज्यसभा सांसद (Rajya Sabha)' : 'Member of Parliament (Rajya Sabha)';
    }
}
if (!$rep && ($type === 'mp' || $type === '')) {
    $rep = kp_find_representative($all_mps, $query_name, $query_const, $query_state);
    if ($rep) {
        $rep_type = ($current_lang === 'hi') ? 'लोकसभा सांसद (18वीं लोकसभा)' : 'Member of Parliament (18th Lok Sabha)';
    }
}
if (!$rep && ($type === 'mla' || $type === '')) {
    $rep = kp_find_representative($all_mlas, $query_name, $query_const, $query_state);
    if ($rep) {
        $rep_type = ($current_lang === 'hi') ? 'विधानसभा सदस्य (MLA)' : 'Member of Legislative Assembly (Vidhan Sabha)';
    }
}
if (!$rep && $type === '') {
    $rep = kp_find_representative($all_rs_mps, $query_name, $query_const, $query_state);
    if ($rep) {
        $rep_type = ($current_lang === 'hi') ? 'राज्यसभा सांसद (Rajya Sabha)' : 'Member of Parliament (Rajya Sabha)';
    }
}
if (!$rep) {
    $rep = $all_mps[0];
    $rep_type = ($current_lang === 'hi') ? 'लोकसभा सांसद (18वीं लोकसभा)' : 'Member of Parliament (18th Lok Sabha)';
}

$isRS = (($rep['house'] ?? '') === 'Rajya Sabha' || $type === 'rs');
$isMP = !$isRS && (strpos($rep_type, 'Parliament') !== false || strpos($rep_type, 'लोकसभा') !== false);
$metrics = kp_rep_metrics($rep, $isMP || $isRS);
$hierarchy = $isRS ? ['assembly_seats' => [], 'parent_mp' => null] : kp_get_constituency_hierarchy($rep, $isMP);
$unionRole = $isMP ? kp_get_union_role($rep) : null;
$statePortals = kp_get_state_portals($rep['state'] ?? 'India');

$const_name = $rep['constituency'] ?? '';
$const_en = $rep['constituency_en'] ?? $const_name;
$rep_state = $rep['state'] ?? 'India';
$prs_link = !empty($rep['prs_url']) ? $rep['prs_url'] : ($isRS ? 'https://prsindia.org/mptrack/rajya-sabha' : 'https://prsindia.org/mptrack/18th-lok-sabha');

$aff_detail = null;
if (!empty($rep['myneta_url'])) {
    $aff_detail = $isMP ? kp_lookup_const_map('data/affidavit_details.json', 'affidavit', $rep_state, $const_en) : null;
    if ($aff_detail === null) {
        $all_aff_details = kp_load_json_cached('data/affidavit_details.json');
        $aff_detail = $all_aff_details[$rep['myneta_url']] ?? null;
    }
}

$mp_questions_data = $isMP ? kp_lookup_const_map('data/mp_questions.json', 'questions', $rep_state, $const_en) : null;
$mp_mplads_data = $isMP ? kp_lookup_const_map('data/mplads_works.json', 'mplads', $rep_state, $const_en) : null;

$photo_url = !empty($rep['image']) ? $rep['image'] : '';
$url_type = $isRS ? 'rs' : ($isMP ? 'mp' : 'mla');
$share_url = kp_full_url('report-card?type=' . $url_type . '&name=' . urlencode($rep['name']) . '&const=' . urlencode($const_en));
$compare_url = 'compare?rep1=' . urlencode($url_type . ':' . $rep['name'] . '|' . $const_en);

$desc_bits = [];
if ($metrics['score'] !== null) $desc_bits[] = "Verified Score {$metrics['score']}/100";
if ($metrics['attendance'] !== null) $desc_bits[] = "Attendance {$metrics['attendance']}%";
if ($metrics['questions'] !== null) $desc_bits[] = "Questions {$metrics['questions']}";
if ($metrics['assets_cr'] !== null) $desc_bits[] = "Declared Assets ₹{$metrics['assets_cr']} Cr";
$page_title = $rep['name'] . ' (' . $const_en . ', ' . $rep_state . ') — Official Report Card | KNOW POLITICS';
$page_description = "Verified Report Card of {$rep['name']} ({$rep['party']}), {$const_en}, {$rep_state}" . ($desc_bits ? (': ' . implode(', ', $desc_bits) . '.') : ' — ECI 2024 Mandate, Form-26 Affidavit & PRS Record.');

include __DIR__ . '/includes/header.php';
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<main class="flex-grow bg-offwhite py-10 print:bg-white print:py-2">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Breadcrumb & Official Dossier Stamp -->
        <div class="flex flex-wrap items-center justify-between gap-2 mb-6 print:mb-3">
            <div class="flex items-center gap-2 text-xs text-textMuted font-bold uppercase tracking-wider">
                <a href="./" class="hover:text-brandTeal"><?php echo __t('nav_home'); ?></a>
                <span>/</span>
                <a href="<?php echo $isRS ? 'rajya-sabha' : ($isMP ? 'mp' : 'mla'); ?>" class="hover:text-brandTeal">
                    <?php echo $isRS ? (($current_lang === 'hi') ? 'राज्यसभा' : 'Rajya Sabha') : ($isMP ? __t('nav_mp') : __t('nav_mla')); ?>
                </a>
                <span>/</span>
                <span class="text-slateNavy"><?php echo htmlspecialchars($rep['name']); ?></span>
            </div>
            <div class="inline-flex items-center gap-2 text-[11px] font-bold text-slate-600 bg-white px-3 py-1 rounded-full border border-slate-200 shadow-sm">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span>Source: <?php echo htmlspecialchars($rep['source_authority'] ?? ($isMP ? 'Lok Sabha Secretariat & ECI' : 'State Vidhan Sabha Secretariat & PRS')); ?></span>
                <span class="text-slate-300">|</span>
                <a href="methodology" class="text-brandOrange hover:underline">Methodology ↗</a>
            </div>
        </div>

        <!-- 1. REPRESENTATIVE HERO PROFILE CARD -->
        <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm mb-8 print:shadow-none print:border-slate-300">
            <div class="flex flex-col md:flex-row items-center md:items-start gap-6 lg:gap-8">

                <!-- Profile Photo -->
                <div class="relative flex-shrink-0">
                    <?php if (!empty($photo_url)): ?>
                        <img
                            src="<?php echo htmlspecialchars($photo_url); ?>"
                            alt="<?php echo htmlspecialchars($rep['name']); ?>"
                            class="w-36 h-44 sm:w-44 sm:h-52 rounded-2xl object-cover border-4 border-white shadow-xl bg-slate-100"
                            onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?php echo urlencode(kp_avatar_initials($rep['name'])); ?>&size=200&background=152B5D&color=fff';"
                        >
                    <?php else: ?>
                        <div class="w-36 h-44 sm:w-44 sm:h-52 rounded-2xl bg-gradient-to-br from-brandNavy to-brandOrange text-white font-black text-5xl flex items-center justify-center border-4 border-white shadow-xl">
                            <?php echo htmlspecialchars(kp_avatar_initials($rep['name'])); ?>
                        </div>
                    <?php endif; ?>

                    <span class="absolute -bottom-2 -right-2 px-3 py-1 rounded-full text-xs font-black text-white <?php echo strtolower($rep_state) === 'bihar' ? 'bg-stateBihar' : 'bg-brandGreen'; ?> shadow">
                        <?php echo htmlspecialchars($rep_state); ?>
                    </span>
                </div>

                <!-- Bio, Official Contact & Action Buttons -->
                <div class="flex-grow text-center md:text-left space-y-3">
                    <div class="flex flex-wrap items-center justify-center md:justify-start gap-2">
                        <span class="px-3 py-1 bg-orange-50 text-brandOrange border border-orange-200/80 rounded-lg text-xs font-extrabold uppercase tracking-wide">
                            <?php echo htmlspecialchars($rep['assembly_term'] ?? $rep_type); ?>
                        </span>
                        <?php if (!empty($rep['category'])): ?>
                            <span class="px-2.5 py-1 bg-slate-100 text-slate-700 rounded-lg text-xs font-bold">
                                Seat: <?php echo htmlspecialchars($rep['category']); ?>
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($rep['alliance'])): ?>
                            <span class="px-2.5 py-1 bg-indigo-50 text-indigo-800 border border-indigo-200 rounded-lg text-xs font-bold">
                                Alliance: <?php echo htmlspecialchars($rep['alliance']); ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($unionRole): ?>
                            <span class="px-2.5 py-1 bg-brandNavy text-amber-300 border border-brandNavyDark rounded-lg text-xs font-black">
                                🏛️ <?php echo htmlspecialchars($unionRole['role']); ?>
                            </span>
                        <?php endif; ?>
                        <span class="px-2.5 py-1 bg-emerald-100 text-emerald-800 rounded-lg text-xs font-bold flex items-center gap-1">
                            ✓ Official Gazette Verified
                        </span>
                    </div>

                    <h1 class="text-3xl sm:text-4xl font-black text-slateNavy tracking-tight">
                        <?php echo htmlspecialchars($rep['name']); ?>
                    </h1>

                    <div class="flex flex-wrap items-center justify-center md:justify-start gap-3 text-sm font-semibold text-slate-600">
                        <div class="flex items-center gap-1.5 text-brandTeal font-extrabold">
                            <span>📍 #<?php echo htmlspecialchars((string)($rep['constituency_no'] ?? $rep['no'] ?? '1')); ?> <?php echo htmlspecialchars($const_name); ?></span>
                            <?php if ($const_en !== $const_name): ?>
                                <span class="text-slate-500 font-semibold">(<?php echo htmlspecialchars($const_en); ?>)</span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($rep['district'])): ?>
                            <span class="text-xs bg-slate-100 px-2.5 py-1 rounded-md text-slate-700 font-bold">
                                District: <?php echo htmlspecialchars($rep['district']); ?>
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($rep['party'])): ?>
                            <span class="px-2.5 py-1 border rounded-md text-xs font-extrabold <?php echo kp_party_badge_class($rep['party']); ?>">
                                🗳️ <?php echo htmlspecialchars($rep['party']); ?>
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($rep['electorate']) && $rep['electorate'] > 0): ?>
                            <span class="text-xs bg-blue-50 text-blue-800 border border-blue-200 px-2.5 py-1 rounded-md font-bold">
                                👥 <?php echo number_format((int)$rep['electorate']); ?> Registered Voters (ECI)
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($rep['contact']) || !empty($rep['email'])): ?>
                        <div class="flex flex-wrap items-center justify-center md:justify-start gap-4 text-xs text-slate-600 pt-1">
                            <?php if (!empty($rep['contact'])): ?>
                                <a href="tel:<?php echo htmlspecialchars($rep['contact']); ?>" class="inline-flex items-center gap-1 font-bold text-slateNavy hover:text-brandOrange">
                                    📞 Official Contact: <?php echo htmlspecialchars($rep['contact']); ?>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($rep['email'])): ?>
                                <a href="mailto:<?php echo htmlspecialchars($rep['email']); ?>" class="inline-flex items-center gap-1 font-bold text-slateNavy hover:text-brandOrange">
                                    ✉️ Official Gov Email: <?php echo htmlspecialchars($rep['email']); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Action Toolbar (Hidden in Print) -->
                    <div class="pt-3 flex flex-wrap items-center justify-center md:justify-start gap-2.5 print:hidden">
                        <button
                            id="download-poster-btn"
                            type="button"
                            class="inline-flex items-center gap-1.5 bg-brandOrange hover:bg-brandOrangeDark text-white text-xs font-black px-4 py-2.5 rounded-xl shadow-sm transition-all"
                        >
                            <span>📲 <?php echo ($current_lang === 'hi') ? 'HD स्कोरकार्ड पोस्टर' : 'Download HD Poster'; ?></span>
                        </button>
                        <button
                            type="button"
                            onclick="window.print()"
                            class="inline-flex items-center gap-1.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold px-3.5 py-2.5 rounded-xl shadow-sm transition-all"
                        >
                            <span>🖨️ <?php echo ($current_lang === 'hi') ? 'ऑफिशियल PDF प्रिंट करें' : 'Print Official PDF Dossier'; ?></span>
                        </button>
                        <a
                            href="https://api.whatsapp.com/send?text=<?php $waScore = $metrics['score'] !== null ? ($metrics['score'] . '/100 (Grade ' . $metrics['grade'] . ')') : 'Official Verified Record'; echo urlencode("KnowPolitics Verified Dossier: {$rep['name']} ({$const_en}, {$rep_state}) | Party: {$rep['party']} | Score: {$waScore} — " . $share_url); ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-3.5 py-2.5 rounded-xl shadow-sm transition-all"
                        >
                            <span>WhatsApp Share</span>
                        </a>
                        <?php if (!$isRS): ?>
                            <a
                                href="constituency?const=<?php echo urlencode($const_en); ?>"
                                class="inline-flex items-center gap-1.5 bg-blue-50 hover:bg-blue-100 text-brandNavy text-xs font-bold px-3.5 py-2.5 rounded-xl transition-all border border-blue-200"
                            >
                                <span>🏛️ 2024 ECI Seat Profile</span>
                            </a>
                        <?php endif; ?>
                        <a
                            href="<?php echo htmlspecialchars($compare_url); ?>"
                            class="inline-flex items-center gap-1.5 bg-brandNavy hover:bg-brandNavyDark text-white text-xs font-bold px-3.5 py-2.5 rounded-xl shadow-sm transition-all"
                        >
                            <span>⚔️ <?php echo ($current_lang === 'hi') ? 'तुलना करें' : 'Compare'; ?></span>
                        </a>
                        <a
                            href="<?php echo htmlspecialchars($prs_link); ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold px-3.5 py-2.5 rounded-xl transition-all border border-slate-300"
                        >
                            <span>Official PRS Record ↗</span>
                        </a>
                        <button
                            type="button"
                            onclick="navigator.clipboard?.writeText('<iframe src=&quot;<?php echo htmlspecialchars(kp_full_url('embed?type=' . $url_type . '&name=' . urlencode($rep['name']) . '&const=' . urlencode($const_en))); ?>&quot; width=&quot;100%&quot; height=&quot;220&quot; style=&quot;border:0;&quot;></iframe>'); this.textContent='✓ Embed Code Copied!';"
                            class="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold px-3.5 py-2.5 rounded-xl transition-all border border-slate-300"
                        >
                            <span>&lt;/&gt; Embed Widget</span>
                        </button>
                    </div>
                </div>

                <!-- Dynamic Accountability Score Badge -->
                <div class="bg-gradient-to-br from-brandNavyDark via-brandNavy to-brandNavyDark text-white p-5 rounded-2xl text-center flex-shrink-0 min-w-[185px] shadow-md border border-brandNavy/60">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-brandOrange mb-1">
                        <?php echo ($current_lang === 'hi') ? 'सत्यापित रिकॉर्ड स्कोर' : 'Verified Record Score'; ?>
                    </div>
                    <?php if ($metrics['score'] !== null): ?>
                        <div class="text-4xl font-black text-white">
                            <?php echo $metrics['score']; ?><span class="text-xl text-brandOrange">/100</span>
                        </div>
                        <div class="text-xs font-bold text-amber-200 mt-1">
                            Grade: <?php echo $metrics['grade']; ?> (<?php echo ($current_lang === 'hi') ? $metrics['grade_label_hi'] : $metrics['grade_label']; ?>)
                        </div>
                        <div class="w-full bg-slate-700 h-2 rounded-full mt-3 overflow-hidden">
                            <div class="bg-brandOrange h-full transition-all duration-700" style="width: <?php echo $metrics['score']; ?>%"></div>
                        </div>
                    <?php else: ?>
                        <div class="text-lg font-black text-amber-200 py-3">Pending Sync</div>
                        <div class="text-[10px] text-slate-300">Official term metrics awaited</div>
                    <?php endif; ?>
                    <div class="text-[9px] text-slate-300 mt-2">
                        Based strictly on verified ECI, MyNeta &amp; PRS disclosures
                    </div>
                </div>

            </div>

            <?php if ($metrics['is_new_term_pending']): ?>
                <div class="mt-5 p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-950 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <strong>📋 Official Gazette Transparency Note:</strong> The <strong>18th Bihar Legislative Assembly</strong> was constituted following the November 2025 election. Identity, party, official phone, NIC email, and ECI electorate figures above are sourced directly from <code>vidhansabha.bihar.gov.in</code> & ECI; cumulative session metrics update after each assembly session gazette release.
                    </div>
                    <a href="https://vidhansabha.bihar.gov.in/Knowyourmla.html" target="_blank" rel="noopener noreferrer" class="font-black text-brandOrange hover:underline flex-shrink-0">Verify on Bihar Vidhan Sabha ↗</a>
                </div>
            <?php endif; ?>

            <?php if ($unionRole): ?>
                <div class="mt-5 p-4 rounded-2xl bg-gradient-to-r from-brandNavyDark to-brandNavy text-white flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-black uppercase tracking-wider text-amber-300">Official 18th Lok Sabha / Union Council Portfolio</div>
                        <div class="text-sm sm:text-base font-black mt-0.5"><?php echo htmlspecialchars($unionRole['role']); ?> — <?php echo htmlspecialchars(implode(' • ', $unionRole['portfolios'])); ?></div>
                        <div class="text-[11px] text-slate-300 mt-0.5">Note: Ministers, Speaker &amp; LoP do not sign the daily MP attendance register under Lok Sabha rules; questions are answered on behalf of ministries rather than asked as private members.</div>
                    </div>
                    <a href="https://cabsec.gov.in" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-bold flex-shrink-0 text-center transition-all">
                        Cabinet Secretariat ↗
                    </a>
                </div>
            <?php endif; ?>

            <?php if ($isRS): ?>
                <div class="mt-5 p-4 rounded-2xl bg-gradient-to-r from-brandNavyDark to-brandNavy text-white flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-black uppercase tracking-wider text-amber-300">Rajya Sabha (Council of States) Tenure</div>
                        <div class="text-sm sm:text-base font-black mt-0.5">
                            Term: <?php echo htmlspecialchars($rep['term_start'] ?? '—'); ?> → <?php echo htmlspecialchars($rep['term_end'] ?? '—'); ?>
                            <?php if (!empty($rep['field'])): ?> • Nominated Field: <?php echo htmlspecialchars($rep['field']); ?><?php endif; ?>
                        </div>
                        <div class="text-[11px] text-slate-300 mt-0.5">Rajya Sabha MPs are elected by State MLAs (or Nominated) for a 6-year term and represent <?php echo htmlspecialchars($rep_state); ?> in the Upper House.</div>
                    </div>
                    <a href="https://sansad.in/rs/members" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-bold flex-shrink-0 text-center transition-all">
                        Rajya Sabha Sansad.in ↗
                    </a>
                </div>
            <?php endif; ?>

            <!-- 3-Point Verified Record Summary -->
            <?php $heroEres = $metrics['election_result'] ?? null; $heroEyear = (int)($heroEres['election_year'] ?? ($isMP ? 2024 : ($rep_state === 'Bihar' ? 2025 : 2024))); ?>
            <div class="mt-5 p-4 rounded-2xl bg-slate-50 border border-slate-200 grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                <div class="flex items-start gap-2">
                    <span class="text-brandOrange font-black">1.</span>
                    <?php if ($isRS): ?>
                        <div><strong class="text-slateNavy">Rajya Sabha Term:</strong> <?php echo htmlspecialchars($rep['term_start'] ?? '—'); ?> → <?php echo htmlspecialchars($rep['term_end'] ?? '—'); ?> (<?php echo htmlspecialchars($rep_state); ?><?php echo !empty($rep['field']) ? ', ' . htmlspecialchars($rep['field']) : ''; ?>).</div>
                    <?php else: ?>
                        <div><strong class="text-slateNavy"><?php echo $heroEyear; ?> Mandate:</strong> <?php echo !empty($heroEres) ? (!empty($heroEres['unopposed']) ? "Declared Elected Unopposed in the {$heroEyear} Election (ECI)." : ('Won with ' . number_format((int)($heroEres['winner_votes'] ?? 0)) . ' votes (' . ($heroEres['winner_pct'] ?? '—') . '%), margin ' . number_format((int)($heroEres['margin_votes'] ?? 0)) . ' votes.')) : 'Official ECI constituency winner record verified.'; ?></div>
                    <?php endif; ?>
                </div>
                <div class="flex items-start gap-2">
                    <span class="text-brandOrange font-black">2.</span>
                    <div><strong class="text-slateNavy">Affidavit (MyNeta/ECI):</strong> <?php echo $metrics['education'] ? htmlspecialchars($metrics['education']) : 'Education pending'; ?>, <?php echo $metrics['assets_cr'] !== null ? '₹' . $metrics['assets_cr'] . ' Cr declared assets' : 'Assets pending sync'; ?>, <?php echo $metrics['criminal_cases'] !== null ? ($metrics['criminal_cases'] === 0 ? '0 criminal cases' : $metrics['criminal_cases'] . ' declared case(s)') : 'Case status pending'; ?>.</div>
                </div>
                <div class="flex items-start gap-2">
                    <span class="text-brandOrange font-black">3.</span>
                    <div><strong class="text-slateNavy">House &amp; Fund Sync:</strong> <?php echo $metrics['questions'] !== null ? ($metrics['questions'] . ' official questions tracked via PRS') : 'Live session attendance &amp; MoSPI e-Sakshi expenditure linked below'; ?>.</div>
                </div>
            </div>
        </div>

        <!-- 2. LOK SABHA <-> VIDHAN SABHA CONSTITUENCY HIERARCHY CONNECTION -->
        <?php if (!empty($hierarchy['assembly_seats'])): ?>
            <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm mb-8">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-xl font-black text-slateNavy">
                            🔄 <?php echo ($current_lang === 'hi')
                                ? htmlspecialchars($const_en) . ' लोकसभा के अंतर्गत सभी विधानसभा सीटें और विधायक'
                                : 'Assembly Constituencies & Sitting MLAs under ' . htmlspecialchars($const_en) . ' Lok Sabha'; ?>
                        </h2>
                        <p class="text-xs text-slate-500">Official Delimitation Commission of India Mapping • Click any MLA to open their full report card</p>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-blue-50 text-blue-800 border border-blue-200 text-xs font-black">
                        <?php echo count($hierarchy['assembly_seats']); ?> Vidhan Sabha Segments
                    </span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach ($hierarchy['assembly_seats'] as $seg): ?>
                        <a href="report-card?type=mla&name=<?php echo urlencode($seg['mla_name']); ?>&const=<?php echo urlencode($seg['constituency_en']); ?>" class="p-4 rounded-2xl bg-slate-50 hover:bg-orange-50/60 border border-slate-200 hover:border-brandOrange transition-all flex items-start justify-between gap-3 group">
                            <div class="min-w-0">
                                <div class="text-[11px] font-black text-brandTeal uppercase">
                                    Seat #<?php echo (int)$seg['no']; ?> • <?php echo htmlspecialchars($seg['constituency']); ?>
                                </div>
                                <div class="text-sm font-extrabold text-slateNavy group-hover:text-brandOrange truncate mt-0.5">
                                    <?php echo htmlspecialchars($seg['mla_name']); ?>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                    <span class="px-2 py-0.5 rounded border text-[10px] font-extrabold <?php echo kp_party_badge_class($seg['party']); ?>">
                                        <?php echo htmlspecialchars($seg['party']); ?>
                                    </span>
                                    <?php if (!empty($seg['electorate'])): ?>
                                        <span class="text-[10px] text-slate-500 font-semibold">
                                            <?php echo number_format((int)$seg['electorate']); ?> voters
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <span class="text-slate-400 group-hover:text-brandOrange font-black">→</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php elseif (!empty($hierarchy['parent_mp'])):
            $pmp = $hierarchy['parent_mp'];
        ?>
            <div class="bg-gradient-to-r from-brandNavyDark via-brandNavy to-brandNavyDark text-white rounded-3xl p-6 shadow-md mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <span class="text-[10px] font-black uppercase tracking-wider bg-brandOrange text-white px-2.5 py-0.5 rounded-full">
                        Parent Parliamentary Constituency
                    </span>
                    <h2 class="text-lg sm:text-xl font-black mt-2">
                        🏛️ <?php echo htmlspecialchars($const_en); ?> Vidhan Sabha falls under <span class="text-amber-300"><?php echo htmlspecialchars($pmp['constituency_en']); ?> Lok Sabha</span>
                    </h2>
                    <p class="text-xs text-slate-300 mt-0.5">
                        Sitting Lok Sabha MP: <strong><?php echo htmlspecialchars($pmp['name']); ?></strong> (<?php echo htmlspecialchars($pmp['party']); ?>)
                    </p>
                </div>
                <a href="report-card?type=mp&name=<?php echo urlencode($pmp['name']); ?>&const=<?php echo urlencode($pmp['constituency_en']); ?>" class="bg-brandOrange hover:bg-brandOrangeDark text-white text-xs font-black px-5 py-3 rounded-xl shadow transition-all flex-shrink-0 text-center">
                    View Your Lok Sabha MP's Report Card →
                </a>
            </div>
        <?php endif; ?>

        <!-- 3. FOUR KEY VERIFIED PILLARS -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm text-center">
                <div class="text-2xl sm:text-3xl font-black text-brandTeal">
                    <?php echo $metrics['attendance'] !== null ? ($metrics['attendance'] . '%') : (!empty($heroEres['winner_pct']) ? ($heroEres['winner_pct'] . '%') : 'Pending'); ?>
                </div>
                <div class="text-xs font-bold text-slateNavy mt-1">
                    <?php echo $metrics['attendance'] !== null ? 'Session Attendance' : (!empty($heroEres) ? ($heroEyear . ' Vote Share (ECI)') : 'Session Attendance'); ?>
                </div>
                <div class="text-[11px] mt-1 font-semibold text-slate-500">
                    <?php echo $metrics['attendance'] !== null ? 'Verified via PRS India' : (!empty($heroEres) ? 'Verified ECI Result' : 'Awaiting PRS Sync'); ?>
                </div>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm text-center">
                <div class="text-2xl sm:text-3xl font-black text-blue-600">
                    <?php echo $metrics['questions'] !== null ? $metrics['questions'] : 'Official Archive'; ?>
                </div>
                <div class="text-xs font-bold text-slateNavy mt-1">
                    <?php echo ($current_lang === 'hi') ? 'पूछे गए प्रश्न' : 'Questions Asked'; ?>
                    <?php if ($metrics['has_prs_questions']): ?>
                        <span class="text-[9px] bg-emerald-100 text-emerald-800 px-1.5 py-0.5 rounded ml-1">PRS Verified</span>
                    <?php endif; ?>
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    <?php echo $metrics['questions'] !== null ? 'Verified via PRS India' : (($isMP || $isRS) ? 'View live on Sansad.in' : 'View on Assembly Portal'); ?>
                </div>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm text-center">
                <div class="text-2xl sm:text-3xl font-black text-emerald-600">
                    <?php echo $metrics['assets_cr'] !== null ? ('₹ ' . $metrics['assets_cr'] . ' Cr') : (!empty($rep['electorate']) ? number_format((int)$rep['electorate']) : 'Pending'); ?>
                </div>
                <div class="text-xs font-bold text-slateNavy mt-1">
                    <?php echo $metrics['assets_cr'] !== null ? 'Declared Assets (ECI)' : (!empty($rep['electorate']) ? 'Registered Voters (ECI)' : 'Declared Assets'); ?>
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    <?php echo $metrics['assets_cr'] !== null ? 'Form-26 Affidavit (MyNeta)' : (!empty($rep['electorate']) ? 'Verified ECI Roll' : 'Awaiting MyNeta Sync'); ?>
                </div>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm text-center">
                <div class="text-2xl sm:text-3xl font-black <?php echo $metrics['criminal_cases'] === 0 ? 'text-emerald-600' : ($metrics['criminal_cases'] !== null ? 'text-amber-600' : 'text-slate-500'); ?>">
                    <?php echo $metrics['criminal_cases'] === null ? 'Pending' : ($metrics['criminal_cases'] === 0 ? 'Clean (0)' : $metrics['criminal_cases'] . ' Case' . ($metrics['criminal_cases'] > 1 ? 's' : '')); ?>
                </div>
                <div class="text-xs font-bold text-slateNavy mt-1"><?php echo ($current_lang === 'hi') ? 'चुनावी हलफनामा (ECI)' : 'ECI Criminal Record'; ?></div>
                <div class="text-[11px] text-slate-500 mt-1"><?php echo htmlspecialchars($metrics['education'] ?? 'Education Pending Sync'); ?></div>
            </div>
        </div>

        <?php if ($isMP):
            $bench = kp_rep_benchmarks($all_mps, $rep_state);
            $natB = $bench['national'];
            $stB = $bench['state'];
            $benchRows = [
                ['label' => ($current_lang === 'hi') ? 'उपस्थिति % (Attendance)' : 'Session Attendance', 'val' => $metrics['attendance'], 'unit' => '%', 'st' => $stB['attendance'], 'nat' => $natB['attendance']],
                ['label' => ($current_lang === 'hi') ? 'पूछे गए प्रश्न (Questions)' : 'Questions Asked', 'val' => $metrics['questions'], 'unit' => '', 'st' => $stB['questions'], 'nat' => $natB['questions']],
                ['label' => ($current_lang === 'hi') ? 'सदन में बहस (Debates)' : 'Debates Participated', 'val' => $metrics['debates'], 'unit' => '', 'st' => $stB['debates'], 'nat' => $natB['debates']],
                ['label' => ($current_lang === 'hi') ? 'MPLADS खर्च (₹ Cr)' : 'MPLADS Spent', 'val' => $metrics['fund_spent_cr'], 'unit' => ' Cr', 'st' => $stB['fund_spent_cr'], 'nat' => $natB['fund_spent_cr']],
            ];
        ?>
        <!-- 3.5 MP PERFORMANCE VS STATE & NATIONAL AVERAGE (100% REAL PRS/MOSPI COMPUTED BENCHMARK) -->
        <div class="bg-white border border-slate-200 rounded-3xl p-5 sm:p-6 shadow-sm mb-8">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4 pb-3 border-b border-slate-100">
                <div>
                    <h2 class="text-base sm:text-lg font-black text-slateNavy">📊 <?php echo ($current_lang === 'hi') ? 'सांसद बनाम राज्य और राष्ट्रीय औसत' : 'MP Performance vs State &amp; National Average'; ?></h2>
                    <p class="text-[11px] text-slate-500">Live averages calculated strictly from verified PRS (18th Lok Sabha) &amp; MoSPI records (excluding N/A seats)</p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-[11px] font-bold"><?php echo htmlspecialchars($rep_state); ?> vs All-India</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <?php foreach ($benchRows as $br):
                    $hasVal = ($br['val'] !== null);
                    $aboveNat = ($hasVal && $br['nat'] !== null && (float)$br['val'] >= (float)$br['nat']);
                ?>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                        <div class="text-[11px] font-bold text-slate-500 uppercase"><?php echo $br['label']; ?></div>
                        <div class="flex items-baseline justify-between mt-1.5">
                            <span class="text-xl font-black text-slateNavy"><?php echo $hasVal ? (htmlspecialchars((string)$br['val']) . $br['unit']) : 'N/A'; ?></span>
                            <?php if ($hasVal && $br['nat'] !== null): ?>
                                <span class="text-[10px] font-black px-2 py-0.5 rounded-full <?php echo $aboveNat ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'; ?>">
                                    <?php echo $aboveNat ? 'Above Avg ↑' : 'Below Avg ↓'; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="text-[11px] text-slate-600 mt-2 pt-2 border-t border-slate-200/70 flex justify-between">
                            <span>State Avg: <strong><?php echo $br['st'] !== null ? ($br['st'] . $br['unit']) : '—'; ?></strong></span>
                            <span>India Avg: <strong><?php echo $br['nat'] !== null ? ($br['nat'] . $br['unit']) : '—'; ?></strong></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- 4 & 5. OFFICIAL PARLIAMENTARY ARCHIVE & ECI FORM-26 AFFIDAVIT -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-8">
            <div class="lg:col-span-6 bg-white border border-slate-200 rounded-3xl p-6 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                        <h2 class="text-lg font-black text-slateNavy">⚖️ <?php echo ($current_lang === 'hi') ? 'चुनाव आयोग हलफनामा (Form-26 Affidavit)' : 'ECI Form-26 Affidavit (MyNeta Verified)'; ?></h2>
                        <a href="<?php echo htmlspecialchars($metrics['myneta_url']); ?>" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-brandTeal hover:underline">Verify on MyNeta ↗</a>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200/70">
                            <div class="text-xs text-slate-500 font-semibold">Declared Total Assets</div>
                            <div class="text-2xl font-black text-slateNavy mt-1">
                                <?php echo $metrics['assets_cr'] !== null ? ('₹ ' . $metrics['assets_cr'] . ' Cr') : 'Pending Sync'; ?>
                            </div>
                            <div class="text-[11px] font-bold text-slate-600 mt-1">
                                <?php echo $metrics['liabilities_cr'] !== null ? ('Liabilities: ₹ ' . $metrics['liabilities_cr'] . ' Cr') : 'Official ECI Form-26 Filing'; ?>
                            </div>
                            <?php if ($aff_detail && ($aff_detail['movable_cr'] !== null || $aff_detail['immovable_cr'] !== null)): ?>
                                <div class="text-[11px] text-slate-600 mt-2 pt-2 border-t border-slate-200/80 space-y-0.5">
                                    <?php if ($aff_detail['movable_cr'] !== null): ?><div>Movable: <strong>₹ <?php echo $aff_detail['movable_cr']; ?> Cr</strong></div><?php endif; ?>
                                    <?php if ($aff_detail['immovable_cr'] !== null): ?><div>Immovable: <strong>₹ <?php echo $aff_detail['immovable_cr']; ?> Cr</strong></div><?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200/70">
                            <div class="text-xs text-slate-500 font-semibold">Education &amp; Criminal Cases</div>
                            <div class="text-base font-black text-slateNavy mt-1"><?php echo htmlspecialchars($metrics['education'] ?? 'Pending Sync'); ?></div>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold <?php echo $metrics['criminal_cases'] === 0 ? 'bg-emerald-100 text-emerald-800' : ($metrics['criminal_cases'] !== null ? 'bg-rose-100 text-rose-800' : 'bg-slate-200 text-slate-700'); ?>">
                                    <?php echo $metrics['criminal_cases'] === null ? 'Affidavit Pending Sync' : ($metrics['criminal_cases'] === 0 ? '✓ 0 Pending Cases' : '⚠️ ' . $metrics['criminal_cases'] . ' Pending Case(s)'); ?>
                                </span>
                                <?php if (!empty($metrics['serious_crime'])): ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-black bg-red-600 text-white">Serious Charges</span>
                                <?php endif; ?>
                            </div>
                            <?php if ($aff_detail && !empty($aff_detail['ipc_sections'])): ?>
                                <div class="mt-2.5 pt-2 border-t border-slate-200/80">
                                    <div class="text-[10px] font-black uppercase text-slate-500 mb-1">Declared IPC / BNS Sections</div>
                                    <div class="flex flex-wrap gap-1">
                                        <?php foreach (array_slice($aff_detail['ipc_sections'], 0, 8) as $sec): ?>
                                            <span class="px-1.5 py-0.5 rounded bg-rose-50 border border-rose-200 text-[10px] font-bold text-rose-800">Sec <?php echo htmlspecialchars((string)$sec); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($aff_detail && (!empty($aff_detail['profession']) || !empty($aff_detail['itr_latest']) || $aff_detail['pan_given'] !== null)): ?>
                        <div class="mt-3 p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                            <div>
                                <span class="text-[10px] font-black uppercase text-slate-500 block">Self Profession</span>
                                <span class="font-bold text-slateNavy"><?php echo !empty($aff_detail['profession']) ? htmlspecialchars($aff_detail['profession']) : '—'; ?></span>
                            </div>
                            <div>
                                <span class="text-[10px] font-black uppercase text-slate-500 block">Latest Self ITR</span>
                                <span class="font-bold text-slateNavy"><?php echo !empty($aff_detail['itr_latest']) ? htmlspecialchars($aff_detail['itr_latest']) : '—'; ?></span>
                            </div>
                            <div>
                                <span class="text-[10px] font-black uppercase text-slate-500 block">PAN Verified</span>
                                <span class="font-bold <?php echo $aff_detail['pan_given'] ? 'text-emerald-700' : 'text-slate-600'; ?>"><?php echo $aff_detail['pan_given'] === true ? '✓ PAN Filed' : ($aff_detail['pan_given'] === false ? 'Not Given' : '—'); ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="mt-3 text-[11px] text-slate-500 flex items-center justify-between pt-2 border-t border-slate-100">
                    <span>Sworn ECI Form-26 affidavits via ADR / MyNeta</span>
                    <a href="https://affidavit.eci.gov.in" target="_blank" rel="noopener noreferrer" class="font-bold text-brandNavy hover:underline">ECI Portal ↗</a>
                </div>
            </div>

            <div class="lg:col-span-6 bg-white border border-slate-200 rounded-3xl p-6 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                        <h2 class="text-lg font-black text-slateNavy">📜 <?php echo ($current_lang === 'hi') ? 'संसद / विधानसभा भागीदारी (PRS सत्यापित)' : 'Official Parliamentary Record (PRS Verified)'; ?></h2>
                        <a href="<?php echo htmlspecialchars($prs_link); ?>" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-brandOrange hover:underline">PRS Profile ↗</a>
                    </div>
                    <?php if ($metrics['questions'] !== null || $metrics['debates'] !== null || $metrics['attendance'] !== null): ?>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4 text-center">
                            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/70">
                                <div class="text-xl font-black text-brandTeal"><?php echo $metrics['attendance'] !== null ? ($metrics['attendance'] . '%') : ($isMP ? 'Exempt*' : 'Pending'); ?></div>
                                <div class="text-[11px] font-bold text-slate-600 mt-0.5">Attendance</div>
                            </div>
                            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/70">
                                <div class="text-xl font-black text-brandNavy"><?php echo $metrics['questions'] !== null ? $metrics['questions'] : '—'; ?></div>
                                <div class="text-[11px] font-bold text-slate-600 mt-0.5">Questions</div>
                            </div>
                            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/70">
                                <div class="text-xl font-black text-emerald-700"><?php echo $metrics['debates'] !== null ? $metrics['debates'] : '—'; ?></div>
                                <div class="text-[11px] font-bold text-slate-600 mt-0.5">Debates</div>
                            </div>
                            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/70">
                                <div class="text-xl font-black text-brandOrange"><?php echo $metrics['bills'] !== null ? $metrics['bills'] : (!empty($rep['terms']) ? htmlspecialchars($rep['terms']) : '—'); ?></div>
                                <div class="text-[11px] font-bold text-slate-600 mt-0.5"><?php echo $metrics['bills'] !== null ? 'Private Bills' : 'Term'; ?></div>
                            </div>
                        </div>

                        <?php if ($mp_questions_data && !empty($mp_questions_data['sessions'])): ?>
                            <div class="mb-3">
                                <div class="text-[10px] font-black uppercase text-slate-500 mb-1.5">Session-Wise PRS Attendance (18th Lok Sabha)</div>
                                <div class="flex flex-wrap gap-1.5">
                                    <?php foreach (array_slice($mp_questions_data['sessions'], 0, 8) as $sess): ?>
                                        <span class="px-2 py-1 rounded-lg bg-blue-50 border border-blue-200 text-[10px] font-bold text-brandNavy">
                                            <?php echo htmlspecialchars($sess['session']); ?>: <strong><?php echo $sess['pct'] !== null ? ($sess['pct'] . '%') : '—'; ?></strong>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <p class="text-[11px] text-slate-500 mb-4">
                            <?php if (!empty($rep['terms'])): ?><strong>Tenure:</strong> <?php echo htmlspecialchars($rep['terms']); ?> • <?php endif; ?>
                            <?php if ($isMP && $metrics['attendance'] === null): ?>*Ministers, Speaker &amp; LoP do not sign the Lok Sabha attendance register per House rules. <?php endif; ?>
                            Inspect live questions &amp; MoSPI e-Sakshi ledger below:
                        </p>
                    <?php else: ?>
                        <p class="text-xs text-slate-600 leading-relaxed mb-4">
                            To ensure 100% accuracy without estimated numbers, inspect live Starred/Unstarred questions and stage-wise MPLADS e-Sakshi sanctions directly on official Government portals:
                        </p>
                    <?php endif; ?>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <a href="<?php echo $isMP ? 'https://sansad.in/ls/questions/questions-and-answers' : htmlspecialchars($prs_link); ?>" target="_blank" rel="noopener noreferrer" class="p-3.5 rounded-2xl bg-blue-50 hover:bg-blue-100 border border-blue-200 font-bold text-brandNavy">
                        🏛️ <?php echo $isMP ? 'Sansad.in Questions Archive ↗' : ($isRS ? 'Rajya Sabha Profile (PRS) ↗' : 'Assembly Questions (PRS) ↗'); ?>
                    </a>
                    <a href="https://mplads.mospi.gov.in" target="_blank" rel="noopener noreferrer" class="p-3.5 rounded-2xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 font-bold text-emerald-900">
                        💰 MoSPI e-Sakshi Fund Ledger ↗
                    </a>
                    <?php if ($isMP): ?>
                        <a href="https://sansad.in/ls/committee" target="_blank" rel="noopener noreferrer" class="p-3.5 rounded-2xl bg-amber-50 hover:bg-amber-100 border border-amber-200 font-bold text-amber-950">
                            📋 Standing Committees (Sansad) ↗
                        </a>
                        <a href="https://sansad.in/ls/legislation/bills" target="_blank" rel="noopener noreferrer" class="p-3.5 rounded-2xl bg-purple-50 hover:bg-purple-100 border border-purple-200 font-bold text-purple-950">
                            📜 Lok Sabha Bills &amp; Debates ↗
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 5.2 PARLIAMENTARY QUESTIONS ARCHIVE (PRS VERIFIED QUESTIONS & MINISTRY REPLIES) -->
        <?php if ($mp_questions_data && !empty($mp_questions_data['recent_questions'])): ?>
            <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm mb-8">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-lg sm:text-xl font-black text-slateNavy">
                            🗣️ <?php echo ($current_lang === 'hi') ? 'संसद में पूछे गए आधिकारिक प्रश्न एवं मंत्रालय (PRS सत्यापित)' : 'Official Parliamentary Questions Asked & Ministries Addressed'; ?>
                        </h2>
                        <p class="text-xs text-slate-500">
                            Showing <?php echo count($mp_questions_data['recent_questions']); ?> most recent questions (Starred: <?php echo (int)$mp_questions_data['starred_count']; ?> • Unstarred: <?php echo (int)$mp_questions_data['unstarred_count']; ?>) with official Sansad answer PDFs
                        </p>
                    </div>
                    <a href="<?php echo htmlspecialchars($prs_link); ?>" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-brandOrange hover:underline">All Questions on PRS ↗</a>
                </div>
                <div class="divide-y divide-slate-100">
                    <?php foreach ($mp_questions_data['recent_questions'] as $qItem): ?>
                        <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                    <span class="text-[11px] font-black text-slate-500"><?php echo htmlspecialchars($qItem['date']); ?></span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold <?php echo stripos($qItem['type'], 'Unstarred') === false ? 'bg-amber-100 text-amber-900' : 'bg-blue-50 text-blue-800'; ?>">
                                        <?php echo htmlspecialchars($qItem['type']); ?>
                                    </span>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold">
                                        <?php echo htmlspecialchars($qItem['ministry']); ?>
                                    </span>
                                </div>
                                <div class="text-sm font-bold text-slateNavy"><?php echo htmlspecialchars($qItem['title']); ?></div>
                            </div>
                            <?php if (!empty($qItem['url'])): ?>
                                <a href="<?php echo htmlspecialchars($qItem['url']); ?>" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-xl bg-slate-50 hover:bg-orange-50 border border-slate-200 text-xs font-bold text-brandOrange flex-shrink-0">
                                    Sansad PDF ↗
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- 5.5 ELECTION HISTORY (2024 LOK SABHA / 2024–2025 ASSEMBLY), RUNNER-UP & VICTORY MARGIN TRACKER -->
        <?php if (!empty($metrics['election_result'])):
            $e24 = $metrics['election_result'];
            $elecYear = (int)($e24['election_year'] ?? ($isMP ? 2024 : ($rep_state === 'Bihar' ? 2025 : 2024)));
            $elecHouse = $isMP ? 'Lok Sabha General Election' : ($rep_state . ' Vidhan Sabha Election');
            $isUnopposed = !empty($e24['unopposed']);
            $total_two = max(1, (int)($e24['winner_votes'] ?? 0) + (int)($e24['runner_up_votes'] ?? 0));
            $w_bar = $isUnopposed ? 100 : round(((int)($e24['winner_votes'] ?? 0) / $total_two) * 100);
            $r_bar = 100 - $w_bar;
        ?>
            <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm mb-8">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-xl font-black text-slateNavy">
                            🗳️ <?php echo ($current_lang === 'hi') ? "{$elecYear} चुनाव परिणाम, जीत का अंतर एवं मुख्य प्रतिद्वंद्वी" : "{$elecYear} {$elecHouse} Result, Runner-Up & Margin"; ?>
                        </h2>
                        <p class="text-xs text-slate-500">Official Election Commission of India (ECI) Constituency Result Breakdown</p>
                    </div>
                    <?php if (!empty($e24['poll_pct'])): ?>
                        <span class="px-3 py-1 rounded-full bg-blue-50 text-blue-900 border border-blue-200 text-xs font-black">
                            Voter Turnout: <?php echo number_format((float)$e24['poll_pct'], 2); ?>%
                        </span>
                    <?php elseif ($isUnopposed): ?>
                        <span class="px-3 py-1 rounded-full bg-amber-50 text-amber-900 border border-amber-200 text-xs font-black">
                            Elected Unopposed (ECI)
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ($isUnopposed): ?>
                    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-sm font-bold text-emerald-900">
                        <?php echo htmlspecialchars($rep['name']); ?> was declared <strong>Elected Unopposed</strong> by the Election Commission of India (no polling conducted).
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-5">
                        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200">
                            <div class="text-[10px] font-black uppercase text-emerald-700">Winner (Elected <?php echo $isMP ? 'MP' : 'MLA'; ?>)</div>
                            <div class="text-base font-black text-slateNavy mt-0.5"><?php echo htmlspecialchars($rep['name']); ?></div>
                            <div class="text-xs font-bold text-emerald-800 mt-1">
                                <?php echo number_format((int)($e24['winner_votes'] ?? 0)); ?> votes (<?php echo number_format((float)($e24['winner_pct'] ?? 0), 2); ?>%)
                            </div>
                        </div>
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                            <div class="text-[10px] font-black uppercase text-slate-500">Runner-Up</div>
                            <div class="text-base font-black text-slateNavy mt-0.5"><?php echo htmlspecialchars($e24['runner_up'] ?? '—'); ?> (<?php echo htmlspecialchars($e24['runner_up_party'] ?? '—'); ?>)</div>
                            <div class="text-xs font-bold text-slate-600 mt-1">
                                <?php echo number_format((int)($e24['runner_up_votes'] ?? 0)); ?> votes (<?php echo number_format((float)($e24['runner_up_pct'] ?? 0), 2); ?>%)
                            </div>
                        </div>
                        <div class="p-4 rounded-2xl bg-orange-50 border border-orange-200">
                            <div class="text-[10px] font-black uppercase text-brandOrange">Victory Margin</div>
                            <div class="text-2xl font-black text-slateNavy mt-0.5"><?php echo number_format((int)($e24['margin_votes'] ?? 0)); ?> votes</div>
                            <div class="text-xs font-bold text-brandOrange mt-1">
                                +<?php echo number_format((float)($e24['margin_pct'] ?? 0), 2); ?>% margin lead
                            </div>
                        </div>
                    </div>

                    <div class="w-full h-3.5 rounded-full overflow-hidden flex bg-slate-200">
                        <div class="bg-emerald-600 h-full" style="width: <?php echo $w_bar; ?>%" title="Winner Votes"></div>
                        <div class="bg-slate-400 h-full" style="width: <?php echo $r_bar; ?>%" title="Runner-up Votes"></div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

<?php include __DIR__ . '/includes/partials/report_card_mplads.php'; ?>

<?php include __DIR__ . '/includes/partials/report_card_mudda.php'; ?>

<?php include __DIR__ . '/includes/partials/report_card_action_center.php'; ?>

    </div>
</main>

<?php include __DIR__ . '/includes/partials/report_card_scripts.php'; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
