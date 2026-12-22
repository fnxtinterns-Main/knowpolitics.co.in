<?php
// methodology.php - Official Data Sources, Scoring Formula & Verification Methodology
require_once __DIR__ . '/config.php';
$page_title = 'Data Sources & Scoring Methodology | KNOW POLITICS';
include __DIR__ . '/includes/header.php';
?>
<main class="flex-grow bg-offwhite py-12">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <div class="bg-white border border-slate-200 rounded-3xl p-8 shadow-sm">
            <span class="px-3 py-1 rounded-full bg-orange-50 text-brandOrange border border-orange-200 text-xs font-black uppercase">
                Transparency & Audit Standard
            </span>
            <h1 class="text-3xl sm:text-4xl font-black text-slateNavy mt-3">
                <?php echo ($current_lang === 'hi') ? 'डेटा स्रोत एवं स्कोरिंग कार्यप्रणाली (Methodology)' : 'Official Data Sources & Citizens Score Methodology'; ?>
            </h1>
            <p class="text-sm text-slate-600 mt-2 leading-relaxed">
                KNOW POLITICS is a strictly non-partisan civic transparency platform. Every representative record, constituency boundary, and scorecard follows an auditable 4-pillar framework anchored in official Indian parliamentary and statutory disclosures.
            </p>
        </div>

        <!-- 1. Official Data Sources Table -->
        <div class="bg-white border border-slate-200 rounded-3xl p-8 shadow-sm">
            <h2 class="text-xl font-black text-slateNavy mb-4">1. Primary Statutory & Research Sources</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs uppercase text-slate-500">
                            <th class="py-3 pr-4">Dataset / Layer</th>
                            <th class="py-3 pr-4">Authoritative Source</th>
                            <th class="py-3">Official Portal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                        <tr>
                            <td class="py-3 pr-4 font-bold text-slateNavy">543 Lok Sabha MPs (18th LS)</td>
                            <td class="py-3 pr-4">Lok Sabha Secretariat & Election Commission of India (2024 General Election Gazette)</td>
                            <td class="py-3"><a href="https://sansad.in/ls/members" target="_blank" rel="noopener noreferrer" class="text-brandOrange font-bold hover:underline">sansad.in ↗</a></td>
                        </tr>
                        <tr>
                            <td class="py-3 pr-4 font-bold text-slateNavy">244 Rajya Sabha MPs (Council of States)</td>
                            <td class="py-3 pr-4">Rajya Sabha Secretariat (Digital Sansad), PRS Legislative Research &amp; Term-End / Retirement Schedule across States, UTs &amp; Nominated Members</td>
                            <td class="py-3"><a href="https://sansad.in/rs/members" target="_blank" rel="noopener noreferrer" class="text-brandOrange font-bold hover:underline">sansad.in/rs ↗</a></td>
                        </tr>
                        <tr>
                            <td class="py-3 pr-4 font-bold text-slateNavy">243 Bihar Vidhan Sabha MLAs</td>
                            <td class="py-3 pr-4">Bihar Vidhan Sabha Secretariat (18th Assembly Directory — Official Photo, Party, Mobile & NIC Email)</td>
                            <td class="py-3"><a href="https://vidhansabha.bihar.gov.in/Knowyourmla.html" target="_blank" rel="noopener noreferrer" class="text-brandOrange font-bold hover:underline">vidhansabha.bihar.gov.in ↗</a></td>
                        </tr>
                        <tr>
                            <td class="py-3 pr-4 font-bold text-slateNavy">81 Jharkhand Vidhan Sabha MLAs</td>
                            <td class="py-3 pr-4">Jharkhand Vidhan Sabha Secretariat & PRS Legislative Research (6th Assembly, 2024–2029)</td>
                            <td class="py-3"><a href="https://prsindia.org/mlatrack?state=Jharkhand" target="_blank" rel="noopener noreferrer" class="text-brandOrange font-bold hover:underline">prsindia.org ↗</a></td>
                        </tr>
                        <tr>
                            <td class="py-3 pr-4 font-bold text-slateNavy">MPLADS & Development Funds</td>
                            <td class="py-3 pr-4">Ministry of Statistics & Programme Implementation (MoSPI) e-Sakshi Revised Fund Flow Portal</td>
                            <td class="py-3"><a href="https://mplads.mospi.gov.in" target="_blank" rel="noopener noreferrer" class="text-brandOrange font-bold hover:underline">mplads.mospi.gov.in ↗</a></td>
                        </tr>
                        <tr>
                            <td class="py-3 pr-4 font-bold text-slateNavy">Candidate Form-26 Affidavits</td>
                            <td class="py-3 pr-4">Election Commission of India Affidavit Portal &amp; Association for Democratic Reforms (ADR / MyNeta 2024 LS, Bihar 2025 &amp; Jharkhand 2024 — Movable/Immovable Assets, IPC Sections, ITR &amp; Profession)</td>
                            <td class="py-3"><a href="https://affidavit.eci.gov.in" target="_blank" rel="noopener noreferrer" class="text-brandOrange font-bold hover:underline">affidavit.eci.gov.in ↗</a></td>
                        </tr>
                        <tr>
                            <td class="py-3 pr-4 font-bold text-slateNavy">Parliamentary Questions &amp; Sessions</td>
                            <td class="py-3 pr-4">PRS Legislative Research MP Track &amp; Digital Sansad (Session Attendance + Starred/Unstarred Questions &amp; Ministry Replies)</td>
                            <td class="py-3"><a href="https://prsindia.org/mptrack/18th-lok-sabha" target="_blank" rel="noopener noreferrer" class="text-brandOrange font-bold hover:underline">prsindia.org ↗</a></td>
                        </tr>
                        <tr>
                            <td class="py-3 pr-4 font-bold text-slateNavy">Historical 1962–2024 &amp; Assembly Elections</td>
                            <td class="py-3 pr-4">ECI Statistical Reports &amp; Wikipedia ECI Constituency Archives (Vote Share, Victory Margins, Party Swings &amp; NOTA)</td>
                            <td class="py-3"><a href="https://eci.gov.in/statistical-reports/" target="_blank" rel="noopener noreferrer" class="text-brandOrange font-bold hover:underline">eci.gov.in ↗</a></td>
                        </tr>
                        <tr>
                            <td class="py-3 pr-4 font-bold text-slateNavy">All-India 6-Digit PIN Spatial Index</td>
                            <td class="py-3 pr-4">India Post / GeoNames IN Postal Index (19,238 PINs) mapped onto DataMeet 543 Parliamentary Constituency Boundaries &amp; ECI LS–VS Segment Maps</td>
                            <td class="py-3"><a href="https://projects.datameet.org/maps/parliamentary-constituencies/" target="_blank" rel="noopener noreferrer" class="text-brandOrange font-bold hover:underline">datameet.org ↗</a></td>
                        </tr>
                        <tr>
                            <td class="py-3 pr-4 font-bold text-slateNavy">LS ↔ VS Constituency Mapping</td>
                            <td class="py-3 pr-4">Delimitation Commission of India (Parliamentary & Assembly Constituencies Order, 2008) & ECI Electorate Rolls</td>
                            <td class="py-3"><a href="https://eci.gov.in" target="_blank" rel="noopener noreferrer" class="text-brandOrange font-bold hover:underline">eci.gov.in ↗</a></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 2. Transparent Verified Record Score Formula -->
        <div class="bg-white border border-slate-200 rounded-3xl p-8 shadow-sm">
            <h2 class="text-xl font-black text-slateNavy mb-4">2. Verified Record Score Formula (Strict Real-Field Weights)</h2>
            <p class="text-xs text-slate-600 mb-4">Only verified fields present in official disclosures are scored and normalized to 100. Missing fields are never estimated or imputed.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                    <div class="text-2xl font-black text-brandOrange">35 pts</div>
                    <div class="text-sm font-extrabold text-slateNavy mt-1">Clean Affidavit Record</div>
                    <p class="text-xs text-slate-500 mt-1">Pending criminal cases declared in sworn ECI Form-26 affidavits via ADR / MyNeta (35 pts for 0 cases).</p>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                    <div class="text-2xl font-black text-brandNavy">25 + 25 pts</div>
                    <div class="text-sm font-extrabold text-slateNavy mt-1">PRS Attendance &amp; Questions</div>
                    <p class="text-xs text-slate-500 mt-1">Official House session attendance % and parliamentary/assembly questions tracked on PRS India.</p>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                    <div class="text-2xl font-black text-emerald-700">25 pts</div>
                    <div class="text-sm font-extrabold text-slateNavy mt-1">2024 ECI Mandate Share</div>
                    <p class="text-xs text-slate-500 mt-1">Official 2024 Election Commission of India vote share percentage in the constituency.</p>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                    <div class="text-2xl font-black text-blue-700">15 pts</div>
                    <div class="text-sm font-extrabold text-slateNavy mt-1">Form-26 Education Disclosure</div>
                    <p class="text-xs text-slate-500 mt-1">Declared academic qualification published in official ECI nomination affidavits.</p>
                </div>
            </div>
            <p class="text-xs text-slate-500 bg-amber-50 border border-amber-200 text-amber-950 p-3.5 rounded-xl">
                <strong>Right of Reply for Elected Representatives:</strong> Any MP/MLA secretariat or citizen may submit updated official gazette PDFs, utilization certificates, or correction requests via our <a href="contact" class="font-bold underline">Official Data Verification & Correction Desk</a>.
            </p>
        </div>

    </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
