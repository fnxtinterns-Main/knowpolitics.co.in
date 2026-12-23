<?php
// learn.php - Mobile-First Bilingual Civic Education Hub (Delimitation, FPTP, NOTA, Form-26, Anti-Defection, MPLADS)
require_once __DIR__ . '/config.php';

$isHi = ($current_lang === 'hi');
$topics = [
    [
        'icon' => '🗺️',
        'tag' => 'Constituencies',
        'title_en' => 'What is Delimitation (परिसीमन)?',
        'title_hi' => 'परिसीमन (Delimitation) क्या होता है?',
        'summary_en' => 'Delimitation is the process of fixing the boundaries of Lok Sabha and Vidhan Sabha seats based on Census population so every vote carries roughly equal weight. It is carried out by an independent Delimitation Commission.',
        'summary_hi' => 'परिसीमन का अर्थ जनगणना की आबादी के अनुसार लोकसभा और विधानसभा क्षेत्रों की सीमाएँ तय करना है, ताकि हर क्षेत्र में लगभग बराबर मतदाता हों और हर वोट का मूल्य समान रहे।',
        'example' => 'Example: One Lok Sabha seat (e.g. Patna Sahib) contains 6 Vidhan Sabha seats.'
    ],
    [
        'icon' => '🗳️',
        'tag' => 'Voting System',
        'title_en' => 'How FPTP (First-Past-the-Post) Works',
        'title_hi' => 'FPTP चुनाव प्रणाली क्या है?',
        'summary_en' => 'India uses First-Past-the-Post for Lok Sabha and Vidhan Sabha elections: the candidate with the highest number of votes wins—even if they get less than 50% of total votes cast.',
        'summary_hi' => 'भारत में लोकसभा और विधानसभा चुनाव FPTP प्रणाली से होते हैं: जिस उम्मीदवार को सबसे ज्यादा वोट मिलते हैं, वही जीतता है—भले ही उसे कुल वोटों का 50% से कम मिला हो।',
        'example' => 'Example: If Candidate A gets 38%, B gets 35%, and C gets 27%, Candidate A wins.'
    ],
    [
        'icon' => '🚫',
        'tag' => 'Voter Rights',
        'title_en' => 'What is NOTA (None of the Above)?',
        'title_hi' => 'NOTA (इनमें से कोई नहीं) क्या है?',
        'summary_en' => 'Introduced after the 2013 Supreme Court ruling, NOTA lets voters reject all contesting candidates on the EVM. Even if NOTA gets the most votes in a seat, the candidate with the highest votes among contestants still wins.',
        'summary_hi' => '2013 के सुप्रीम कोर्ट के फैसले के बाद लागू NOTA मतदाताओं को सभी उम्मीदवारों को अस्वीकार करने का अधिकार देता है। यदि NOTA को सबसे ज्यादा वोट मिलें, तब भी उम्मीदवारों में सर्वाधिक वोट वाला ही जीतता है।',
        'example' => 'Tip: Check NOTA vote share in close-margin constituencies on KnowPolitics.'
    ],
    [
        'icon' => '⚖️',
        'tag' => 'Transparency',
        'title_en' => 'What is ECI Form-26 Affidavit?',
        'title_hi' => 'चुनाव आयोग का Form-26 हलफनामा क्या है?',
        'summary_en' => 'Every candidate must file a sworn Form-26 affidavit declaring movable/immovable assets, bank loans, income tax returns, educational qualifications, and pending or convicted criminal cases.',
        'summary_hi' => 'हर उम्मीदवार को नामांकन के समय Form-26 हलफनामा देना अनिवार्य है, जिसमें चल-अचल संपत्ति, कर्ज़, आयकर, शिक्षा और लंबित आपराधिक मामलों की जानकारी होती है।',
        'example' => 'False declaration in Form-26 is punishable under Section 125A of the RP Act.'
    ],
    [
        'icon' => '🏛️',
        'tag' => 'Parliament Rules',
        'title_en' => 'Anti-Defection Law (10th Schedule)',
        'title_hi' => 'दल-बदल विरोधी कानून (10वीं अनुसूची)',
        'summary_en' => 'Added by the 52nd Amendment (1985), an MP or MLA can be disqualified if they voluntarily give up their party membership or vote against the party whip—unless two-thirds of the legislative party merges with another party.',
        'summary_hi' => '1985 के 52वें संविधान संशोधन से जुड़े इस कानून के तहत, यदि कोई सांसद/विधायक अपनी पार्टी छोड़ता है या व्हिप के खिलाफ वोट देता है तो उसकी सदस्यता रद्द हो सकती है।',
        'example' => 'Presiding Officer (Speaker/Chairman) decides disqualification petitions.'
    ],
    [
        'icon' => '💰',
        'tag' => 'Public Funds',
        'title_en' => 'MPLADS & MLALADS Development Funds',
        'title_hi' => 'सांसद (MPLADS) और विधायक निधि क्या है?',
        'summary_en' => 'Under MPLADS, each Lok Sabha MP can recommend ₹5 Crore per year (₹25 Crore per 5-year term) for durable local public assets like roads, drinking water, schools, and clinics—tracked via MoSPI e-Sakshi.',
        'summary_hi' => 'MPLADS के तहत हर लोकसभा सांसद अपने क्षेत्र में सड़क, पेयजल, स्कूल और अस्पताल जैसे स्थायी सार्वजनिक कार्यों के लिए प्रति वर्ष ₹5 करोड़ (5 साल में ₹25 करोड़) की अनुशंसा कर सकते हैं।',
        'example' => 'Note: MPs only recommend works; District Collectors sanction and execute them.'
    ],
];

$page_title = ($isHi ? 'भारतीय लोकतंत्र को समझें (Learn)' : 'Learn Indian Democracy — Delimitation, FPTP, NOTA & More') . ' | KNOW POLITICS';
include __DIR__ . '/includes/header.php';
?>
<main class="flex-grow bg-offwhite py-8 sm:py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <div class="bg-gradient-to-br from-brandNavyDark via-brandNavy to-slate-900 text-white rounded-3xl p-6 sm:p-10 shadow-md">
            <span class="px-3 py-1 rounded-full bg-brandOrange text-white text-[11px] font-black uppercase tracking-wider">
                Civic Literacy Hub
            </span>
            <h1 class="text-2xl sm:text-4xl font-black mt-3">
                📘 <?php echo $isHi ? 'भारतीय लोकतंत्र को आसान भाषा में समझें' : 'Learn Indian Democracy in 2 Minutes'; ?>
            </h1>
            <p class="text-xs sm:text-sm text-slate-300 mt-2 max-w-2xl">
                <?php echo $isHi
                    ? 'परिसीमन, FPTP, NOTA, Form-26 हलफनामा, दल-बदल कानून और MPLADS जैसे जरूरी संवैधानिक नियमों की सरल व्याख्या।'
                    : 'Short, plain-language explainers on how Indian elections, constituencies, parliamentary rules, and public development funds actually work.'; ?>
            </p>
        </div>

        <!-- Explainer Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($topics as $t): ?>
                <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-2xl"><?php echo $t['icon']; ?></span>
                            <span class="px-2.5 py-0.5 rounded-full bg-orange-50 text-brandOrange border border-orange-200 text-[10px] font-black uppercase">
                                <?php echo htmlspecialchars($t['tag']); ?>
                            </span>
                        </div>
                        <h2 class="text-lg font-black text-slateNavy mb-2">
                            <?php echo htmlspecialchars($isHi ? $t['title_hi'] : $t['title_en']); ?>
                        </h2>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            <?php echo htmlspecialchars($isHi ? $t['summary_hi'] : $t['summary_en']); ?>
                        </p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-100 text-xs font-semibold text-brandNavy bg-slate-50 p-3 rounded-xl">
                        💡 <?php echo htmlspecialchars($t['example']); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- "Kiska Kaam Hai?" 4-Tier Responsibility Matrix + District Admin -->
        <div id="responsibility" class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div>
                    <span class="px-2.5 py-0.5 rounded-full bg-orange-50 text-brandOrange border border-orange-200 text-[10px] font-black uppercase">
                        <?php echo $isHi ? 'नागरिक अधिकार मार्गदर्शिका' : 'Local Governance Guide'; ?>
                    </span>
                    <h2 class="text-xl sm:text-2xl font-black text-slateNavy mt-1">
                        🧭 <?php echo $isHi ? 'किसका काम है? (MP बनाम MLA बनाम वार्ड पार्षद / सरपंच बनाम DM)' : 'Who Handles What? (MP vs MLA vs Ward / Panchayat vs District Admin)'; ?>
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        <?php echo $isHi ? 'अपनी समस्या के लिए सही जनप्रतिनिधि या सरकारी पोर्टल चुनें ताकि शिकायत पर तेज़ कार्रवाई हो।' : 'Know which tier of Indian government handles your daily civic issue before filing a grievance or RTI.'; ?>
                    </p>
                </div>
                <a href="https://igod.gov.in/sg/district" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl bg-brandNavy text-white text-xs font-bold hover:bg-brandNavyDark transition-all">
                    🏛️ District DM / Admin Directory ↗
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                <div class="p-4 rounded-2xl bg-blue-50/70 border border-blue-200 space-y-2">
                    <div class="text-sm font-black text-brandNavy">🇮🇳 <?php echo $isHi ? 'सांसद (MP — केंद्र)' : 'Lok Sabha / RS MP'; ?></div>
                    <p class="text-slate-600 leading-relaxed"><?php echo $isHi ? 'राष्ट्रीय राजमार्ग (NH), रेलवे, पासपोर्ट, डाक, दूरसंचार, केंद्रीय कानून, और ₹5 करोड़/वर्ष MPLADS सिफारिश।' : 'National Highways (NHAI), Railways, Post, Telecom, Central Laws, and ₹5 Cr/yr MPLADS recommendations.'; ?></p>
                    <a href="https://pgportal.gov.in" target="_blank" rel="noopener noreferrer" class="inline-block font-bold text-brandNavy underline">CPGRAMS Central ↗</a>
                </div>
                <div class="p-4 rounded-2xl bg-orange-50/70 border border-orange-200 space-y-2">
                    <div class="text-sm font-black text-brandOrange">🏛️ <?php echo $isHi ? 'विधायक (MLA — राज्य)' : 'State MLA (Vidhan Sabha)'; ?></div>
                    <p class="text-slate-600 leading-relaxed"><?php echo $isHi ? 'राज्य सड़कें, सरकारी अस्पताल व कॉलेज, पुलिस कानून-व्यवस्था, बिजली बोर्ड, सिंचाई व राज्य बजट।' : 'State Highways, Govt Hospitals & Colleges, State Police, Power Discoms, Irrigation & State Assembly laws.'; ?></p>
                    <a href="states" class="inline-block font-bold text-brandOrange underline"><?php echo $isHi ? 'राज्य पोर्टल देखें →' : 'View State Portals →'; ?></a>
                </div>
                <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200 space-y-2">
                    <div class="text-sm font-black text-brandGreen">🏘️ <?php echo $isHi ? 'पार्षद / ग्राम पंचायत' : 'Ward Councillor / Sarpanch'; ?></div>
                    <p class="text-slate-600 leading-relaxed"><?php echo $isHi ? 'गली की सड़क, नाली सफाई, कचरा उठाव, स्ट्रीट लाइट, स्थानीय पेयजल पाइप, और MGNREGA / GPDP काम।' : 'Street lights, garbage collection, local drains, colony roads, local water supply, and MGNREGA / GPDP works.'; ?></p>
                    <a href="https://egramswaraj.gov.in" target="_blank" rel="noopener noreferrer" class="inline-block font-bold text-brandGreen underline">e-GramSwaraj Portal ↗</a>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-300 space-y-2">
                    <div class="text-sm font-black text-slateNavy">⚖️ <?php echo $isHi ? 'जिला प्रशासन (DM / SP)' : 'District Collector (DM / SP)'; ?></div>
                    <p class="text-slate-600 leading-relaxed"><?php echo $isHi ? 'MPLADS काम की मंज़ूरी, राशन कार्ड (PDS), जाति/आय प्रमाण-पत्र, आपदा राहत, भूमि विवाद व पुलिस जांच।' : 'Sanctioning MPLADS works, Ration/PDS, Caste/Income certificates, Disaster relief, Revenue & Law enforcement.'; ?></p>
                    <a href="https://igod.gov.in/sg/district" target="_blank" rel="noopener noreferrer" class="inline-block font-bold text-slateNavy underline">Find District Portal ↗</a>
                </div>
            </div>
        </div>

        <!-- Quick Civic Quiz -->
        <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm">
            <h2 class="text-xl font-black text-slateNavy mb-1">🧠 Quick Democracy Check (Test Yourself)</h2>
            <p class="text-xs text-slate-500 mb-5">Tap an answer to check your civic knowledge</p>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                    <div class="font-extrabold text-slateNavy">1. If NOTA gets the highest votes in a constituency, what happens?</div>
                    <button type="button" onclick="checkQuiz(this, false)" class="w-full text-left p-2 rounded-lg bg-white border border-slate-200 hover:border-brandOrange">A) Re-election is held automatically</button>
                    <button type="button" onclick="checkQuiz(this, true)" class="w-full text-left p-2 rounded-lg bg-white border border-slate-200 hover:border-brandOrange">B) Highest-polling human candidate still wins</button>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                    <div class="font-extrabold text-slateNavy">2. Who actually sanctions & executes MPLADS works?</div>
                    <button type="button" onclick="checkQuiz(this, false)" class="w-full text-left p-2 rounded-lg bg-white border border-slate-200 hover:border-brandOrange">A) The MP personally signs vendor cheques</button>
                    <button type="button" onclick="checkQuiz(this, true)" class="w-full text-left p-2 rounded-lg bg-white border border-slate-200 hover:border-brandOrange">B) District Authority sanctions after MP recommends</button>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                    <div class="font-extrabold text-slateNavy">3. Which form holds a candidate's assets & criminal record?</div>
                    <button type="button" onclick="checkQuiz(this, true)" class="w-full text-left p-2 rounded-lg bg-white border border-slate-200 hover:border-brandOrange">A) ECI Form-26 Sworn Affidavit</button>
                    <button type="button" onclick="checkQuiz(this, false)" class="w-full text-left p-2 rounded-lg bg-white border border-slate-200 hover:border-brandOrange">B) Form-16 Income Tax Slip</button>
                </div>
            </div>
        </div>

    </div>
</main>
<script>
function checkQuiz(btn, isCorrect) {
    btn.classList.remove('bg-white', 'border-slate-200');
    if (isCorrect) {
        btn.classList.add('bg-emerald-100', 'border-emerald-500', 'text-emerald-900', 'font-bold');
    } else {
        btn.classList.add('bg-rose-100', 'border-rose-400', 'text-rose-900');
    }
}
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
