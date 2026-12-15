<?php
// about.php - Privacy Policy, Non-Partisan Charter & Terms of Transparency
require_once __DIR__ . '/config.php';
$page_title = 'About, Privacy & Terms of Transparency | KNOW POLITICS';
include __DIR__ . '/includes/header.php';
?>
<main class="flex-grow bg-offwhite py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <div class="bg-white border border-slate-200 rounded-3xl p-8 shadow-sm space-y-4">
            <span class="px-3 py-1 rounded-full bg-blue-50 text-brandNavy border border-blue-200 text-xs font-black uppercase">
                Non-Partisan Civic Charter
            </span>
            <h1 class="text-3xl font-black text-slateNavy">About KNOW POLITICS & Terms of Transparency</h1>
            <p class="text-sm text-slate-600 leading-relaxed">
                <strong>KNOW POLITICS (knowpolitics.co.in)</strong> is an open-access Indian civic-technology portal built to help voters, students, researchers, and journalists track the constitutional accountability of all <strong>543 Lok Sabha MPs</strong> and <strong>State Vidhan Sabha MLAs</strong>. We have zero affiliation with any political party, alliance, or electoral campaign.
            </p>
        </div>

        <div id="privacy" class="bg-white border border-slate-200 rounded-3xl p-8 shadow-sm space-y-3">
            <h2 class="text-xl font-black text-slateNavy">Privacy Policy & Citizen Data Protection</h2>
            <ul class="list-disc pl-5 text-sm text-slate-600 space-y-2">
                <li><strong>No Mandatory Tracking:</strong> Citizens can browse all 543 MP and 324 MLA profiles, download open CSV/JSON/SQL datasets, and generate report card posters without creating an account.</li>
                <li><strong>PIN Code & Voice Search Privacy:</strong> PIN codes entered in the Hyperlocal Representative Finder are used solely to resolve your Parliamentary and Assembly constituency and are never linked to personal identities.</li>
                <li><strong>Public Representative Contact Details:</strong> Phone numbers and official email addresses displayed on representative profiles are exclusively public office contacts published by the Lok Sabha or State Legislative Assembly Secretariats.</li>
            </ul>
        </div>

        <div id="terms" class="bg-white border border-slate-200 rounded-3xl p-8 shadow-sm space-y-3">
            <h2 class="text-xl font-black text-slateNavy">Open Data License & Fair Use</h2>
            <p class="text-sm text-slate-600 leading-relaxed">
                Compiled public directories on KnowPolitics are made available for civic awareness, journalism, and academic research under attribution to <strong>KnowPolitics.co.in</strong> and the underlying statutory portals (Election Commission of India, Sansad.in, State Vidhan Sabhas, PRS Legislative Research, and MoSPI).
            </p>
        </div>

    </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
