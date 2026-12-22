<?php
// includes/partials/report_card_mudda.php - Section 7.5: Moderated Citizen Jan-Mudda Wall
$const_muddas = array_values(array_filter($all_mudda, function($jm) use ($const_en, $const_name) {
    if (($jm['status'] ?? '') !== 'approved') return false;
    $jc = mb_strtolower($jm['constituency'] ?? '');
    return $jc === mb_strtolower($const_en) || $jc === mb_strtolower($const_name);
}));
usort($const_muddas, fn($a, $b) => ($b['upvotes'] ?? 0) <=> ($a['upvotes'] ?? 0));
?>
        <!-- 7.5 CONSTITUENCY JAN-MUDDA WALL (MODERATED CITIZEN ISSUES + PHOTO PROOF) -->
        <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm mb-8 print:hidden">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-xl font-black text-slateNavy">
                        📢 <?php echo ($current_lang === 'hi') ? 'जन-मुद्दा (स्थानीय समस्याएँ एवं फोटो प्रमाण)' : 'Constituency Jan-Mudda Wall (Local Demands & Photo Proof)'; ?>
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Moderated citizen-reported civic issues for <?php echo htmlspecialchars($const_en); ?> • EXIF metadata stripped automatically for privacy
                    </p>
                </div>
                <button type="button" onclick="document.getElementById('mudda-form-box').classList.toggle('hidden')" class="bg-brandOrange hover:bg-brandOrangeDark text-white text-xs font-black px-4 py-2.5 rounded-xl shadow-sm transition-all">
                    + Report Local Issue
                </button>
            </div>

            <!-- Submit New Issue Form -->
            <div id="mudda-form-box" class="hidden mb-6 p-5 rounded-2xl bg-slate-50 border border-slate-200">
                <div id="mudda-alert" class="hidden mb-4 p-3 rounded-xl text-xs font-bold"></div>
                <form id="mudda-submit-form" enctype="multipart/form-data" class="space-y-3">
                    <input type="hidden" name="constituency" value="<?php echo htmlspecialchars($const_en); ?>">
                    <input type="hidden" name="state" value="<?php echo htmlspecialchars($rep_state); ?>">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="text" name="title" required maxlength="160" placeholder="Short issue title (e.g. NH-31 Drain Overflow near Ward 4)" class="bg-white border border-slate-300 rounded-xl px-3.5 py-2 text-xs font-semibold focus:outline-none focus:border-brandOrange">
                        <select name="category" class="bg-white border border-slate-300 rounded-xl px-3.5 py-2 text-xs font-semibold focus:outline-none focus:border-brandOrange">
                            <option value="Roads & Bridges">Roads & Bridges</option>
                            <option value="Drinking Water & Drainage">Drinking Water & Drainage</option>
                            <option value="Healthcare & Hospitals">Healthcare & Hospitals</option>
                            <option value="Schools & Education">Schools & Education</option>
                            <option value="Electricity & Public Safety">Electricity & Public Safety</option>
                        </select>
                    </div>
                    <textarea name="details" rows="2" required maxlength="800" placeholder="Describe exact location, ward/block name, and status..." class="w-full bg-white border border-slate-300 rounded-xl px-3.5 py-2 text-xs font-semibold focus:outline-none focus:border-brandOrange"></textarea>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <label class="text-xs text-slate-600 font-semibold">
                            Optional Photo Proof (JPG/PNG/WEBP, max 2MB):
                            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="block mt-1 text-xs">
                        </label>
                        <button type="submit" class="bg-brandNavy hover:bg-brandNavyDark text-white font-black text-xs px-5 py-2.5 rounded-xl shadow transition-all">
                            Submit for Verification
                        </button>
                    </div>
                </form>
            </div>

            <?php if (empty($const_muddas)): ?>
                <div class="p-6 text-center bg-slate-50 rounded-2xl border border-dashed border-slate-300 text-xs text-slate-500">
                    No approved local issues posted yet for <?php echo htmlspecialchars($const_en); ?>. Click <strong>"+ Report Local Issue"</strong> above to raise your constituency's top civic demand!
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php foreach (array_slice($const_muddas, 0, 6) as $jm): ?>
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <span class="px-2 py-0.5 rounded bg-orange-100 text-brandOrange text-[10px] font-black uppercase"><?php echo htmlspecialchars($jm['category'] ?? ''); ?></span>
                                <h3 class="font-extrabold text-slateNavy text-sm mt-1"><?php echo htmlspecialchars($jm['title'] ?? ''); ?></h3>
                                <p class="text-xs text-slate-600 mt-0.5"><?php echo htmlspecialchars($jm['details'] ?? ''); ?></p>
                                <?php if (!empty($jm['photo'])): ?>
                                    <a href="<?php echo htmlspecialchars($jm['photo']); ?>" target="_blank" rel="noopener noreferrer" class="inline-block mt-1.5 text-[11px] font-bold text-brandTeal hover:underline">📸 View Photo Proof ↗</a>
                                <?php endif; ?>
                            </div>
                            <button type="button" onclick="upvoteMudda(this, '<?php echo htmlspecialchars($jm['id']); ?>')" class="px-3 py-1.5 rounded-xl bg-white border border-slate-300 hover:border-brandOrange text-xs font-black text-slateNavy flex-shrink-0">
                                ▲ <span class="mudda-up-cnt"><?php echo (int)($jm['upvotes'] ?? 1); ?></span>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
