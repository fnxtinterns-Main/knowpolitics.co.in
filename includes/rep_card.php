<?php
// includes/rep_card.php - Shared Representative Card Partial
// Expects $card_rep (array) and $card_type ('mp' | 'mla' | 'rs')

$c_is_rs = ($card_type === 'rs');
$c_is_mp = ($card_type === 'mp');
$c_is_parliament = ($c_is_mp || $c_is_rs);
$c_state = $card_rep['state'] ?? 'India';
$c_is_bihar = strtolower($c_state) === 'bihar';
$c_state_bg = $c_is_bihar ? 'bg-stateBihar text-white' : ($c_is_rs ? 'bg-brandOrange text-white' : ($c_is_mp ? 'bg-brandNavy text-white' : 'bg-stateJharkhand text-white'));
$c_const = $card_rep['constituency'] ?? '';
$c_const_en = $card_rep['constituency_en'] ?? $c_const;
$c_seat_no = $card_rep['constituency_no'] ?? $card_rep['no'] ?? '';
$c_photo = !empty($card_rep['image']) ? $card_rep['image'] : '';
$c_party = $card_rep['party_code'] ?? $card_rep['party'] ?? '';
$c_report_url = 'report-card?type=' . ($c_is_rs ? 'rs' : ($c_is_mp ? 'mp' : 'mla'))
    . '&name=' . urlencode($card_rep['name'] ?? '')
    . '&const=' . urlencode($c_const_en);
$c_metrics = kp_rep_metrics($card_rep, $c_is_parliament);
?>
<div class="card-hover-effect bg-white border border-slate-200 rounded-2xl p-5 shadow-sm flex flex-col justify-between transition-all">
    <div>
        <div class="flex items-center justify-between mb-3">
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wide <?php echo $c_state_bg; ?>">
                <?php echo htmlspecialchars($c_state); ?>
            </span>
            <div class="flex items-center gap-1.5">
                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase <?php echo $c_is_rs ? 'bg-orange-100 text-orange-800' : ($c_is_mp ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800'); ?>">
                    <?php echo $c_is_rs ? 'RS MP' : ($c_is_mp ? 'MP' : 'MLA'); ?>
                </span>
                <?php if (!empty($card_rep['category']) && $card_rep['category'] !== 'General'): ?>
                    <span class="px-1.5 py-0.5 bg-amber-100 text-amber-800 text-[10px] font-bold rounded">
                        <?php echo htmlspecialchars($card_rep['category']); ?>
                    </span>
                <?php endif; ?>
                <?php if ($c_seat_no !== ''): ?>
                    <span class="text-[11px] font-bold text-slate-500">#<?php echo htmlspecialchars((string)$c_seat_no); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="flex items-start gap-3 mb-3">
            <?php if (!empty($c_photo)): ?>
                <img
                    src="<?php echo htmlspecialchars($c_photo); ?>"
                    alt="<?php echo htmlspecialchars($card_rep['name'] ?? ''); ?>"
                    loading="lazy"
                    decoding="async"
                    class="w-14 h-16 rounded-xl object-cover border-2 border-slate-200 shadow-sm flex-shrink-0 bg-slate-100"
                    onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
                >
                <div class="hidden w-14 h-16 rounded-xl bg-gradient-to-br from-brandNavy to-brandOrange text-white font-black text-lg flex items-center justify-center border-2 border-slate-200 shadow-sm flex-shrink-0">
                    <?php echo htmlspecialchars(kp_avatar_initials($card_rep['name'] ?? '')); ?>
                </div>
            <?php else: ?>
                <div class="w-14 h-16 rounded-xl bg-gradient-to-br from-brandNavy to-brandOrange text-white font-black text-lg flex items-center justify-center border-2 border-slate-200 shadow-sm flex-shrink-0">
                    <?php echo htmlspecialchars(kp_avatar_initials($card_rep['name'] ?? '')); ?>
                </div>
            <?php endif; ?>

            <div class="min-w-0">
                <h3 class="font-extrabold text-slateNavy text-base leading-snug">
                    <?php echo htmlspecialchars($card_rep['name'] ?? ''); ?>
                </h3>
                <div class="text-xs font-bold text-brandTeal mt-0.5 truncate" title="<?php echo htmlspecialchars($c_const_en); ?>">
                    📍 <?php echo htmlspecialchars($c_const); ?>
                </div>
                <?php if ($c_party !== ''): ?>
                    <div class="inline-block mt-1.5 px-2 py-0.5 border rounded text-[11px] font-extrabold <?php echo kp_party_badge_class($card_rep['party'] ?? $c_party); ?>">
                        <?php echo htmlspecialchars($c_party); ?>
                        <?php if ($c_is_mp && !empty($card_rep['alliance']) && $card_rep['alliance'] !== 'None'): ?>
                            • <?php echo htmlspecialchars($card_rep['alliance']); ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($card_rep['lok_sabha']) || !empty($card_rep['contact'])): ?>
            <div class="text-[11px] text-slate-500 font-medium space-y-1 pt-2 border-t border-slate-100">
                <?php if (!empty($card_rep['lok_sabha'])): ?>
                    <div class="truncate">🏛️ LS: <strong class="text-slate-700"><?php echo htmlspecialchars($card_rep['lok_sabha']); ?></strong></div>
                <?php endif; ?>
                <?php if (!empty($card_rep['contact'])): ?>
                    <div class="truncate text-slate-600">📞 <?php echo htmlspecialchars($card_rep['contact']); ?></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="mt-2.5 pt-2 border-t border-slate-100 flex flex-wrap items-center gap-1.5 text-[10px] font-bold">
            <?php if ($c_metrics['score'] !== null): ?>
                <span class="px-2 py-0.5 rounded bg-brandNavy text-white font-black"><?php echo $c_metrics['score']; ?>/100</span>
            <?php endif; ?>
            <?php if ($c_metrics['assets_cr'] !== null): ?>
                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700">₹<?php echo $c_metrics['assets_cr']; ?> Cr</span>
            <?php endif; ?>
            <?php if ($c_metrics['criminal_cases'] !== null): ?>
                <span class="px-2 py-0.5 rounded <?php echo $c_metrics['criminal_cases'] === 0 ? 'bg-emerald-50 text-emerald-800' : 'bg-rose-50 text-rose-800'; ?>">
                    <?php echo $c_metrics['criminal_cases'] === 0 ? '0 Cases' : $c_metrics['criminal_cases'] . ' Case(s)'; ?>
                </span>
            <?php endif; ?>
            <?php if ($c_is_rs && $c_metrics['attendance'] !== null): ?>
                <span class="px-2 py-0.5 rounded bg-blue-50 text-brandTeal">Attend <?php echo $c_metrics['attendance']; ?>%</span>
            <?php endif; ?>
            <?php if ($c_is_rs && $c_metrics['questions'] !== null): ?>
                <span class="px-2 py-0.5 rounded bg-slate-100 text-brandNavy"><?php echo (int)$c_metrics['questions']; ?> Qs</span>
            <?php endif; ?>
            <?php if ($c_is_mp && $c_metrics['fund_spent_cr'] !== null): ?>
                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-900">MPLADS ₹<?php echo $c_metrics['fund_spent_cr']; ?> Cr</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center gap-2">
        <a
            href="<?php echo htmlspecialchars($c_report_url); ?>"
            class="flex-1 inline-flex items-center justify-center gap-1.5 bg-brandOrange hover:bg-brandOrangeDark text-white text-xs font-bold py-2.5 rounded-xl transition-all shadow-sm"
        >
            <span>View Report Card</span>
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
        </a>
        <?php if ($c_is_parliament && !empty($card_rep['prs_url'])): ?>
            <a
                href="<?php echo htmlspecialchars($card_rep['prs_url']); ?>"
                target="_blank"
                rel="noopener noreferrer"
                title="PRS Legislative Track"
                class="p-2.5 rounded-xl border border-slate-200 text-slate-500 hover:text-brandTeal hover:border-brandTeal bg-slate-50 transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
            </a>
        <?php endif; ?>
    </div>
</div>
