<?php
// includes/partials/report_card_mplads.php - Section 7: Official MPLADS e-Sakshi Expenditure & Works Ledger
?>
        <!-- 7. OFFICIAL MPLADS e-SAKSHI WORKS LEDGER (LIVE MoSPI EXPENDITURE & SANCTIONED WORKS) -->
        <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm mb-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5 pb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-xl font-black text-slateNavy">
                        🏗️ <?php echo ($current_lang === 'hi') ? 'आधिकारिक विकास कार्य एवं MPLADS ई-साक्षी खर्च' : 'Official MPLADS e-Sakshi Expenditure & Sanctioned Works'; ?>
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Live 18th Lok Sabha MoSPI e-Sakshi sanction &amp; utilization figures for <?php echo htmlspecialchars($const_en); ?>
                    </p>
                </div>
                <a href="https://mplads.mospi.gov.in" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-brandOrange hover:underline">
                    Verify on MoSPI e-Sakshi ↗
                </a>
            </div>

            <?php if ($mp_mplads_data && ($mp_mplads_data['allocated_cr'] !== null || $mp_mplads_data['expenditure_cr'] !== null)):
                $alloc = (float)($mp_mplads_data['allocated_cr'] ?? 0);
                $expCr = (float)($mp_mplads_data['expenditure_cr'] ?? 0);
                $unspentCr = max(0.0, round($alloc - $expCr, 2));
                $utilPct = ($alloc > 0) ? min(100, round(($expCr / $alloc) * 100, 1)) : 0;
                $sectorSplit = kp_mplads_sector_breakdown($mp_mplads_data);
            ?>
                <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-5">
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="text-[10px] font-black uppercase text-slate-500">Allocated Limit</div>
                        <div class="text-xl sm:text-2xl font-black text-slateNavy mt-1">₹ <?php echo number_format($alloc, 2); ?> Cr</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">18th Lok Sabha Entitlement</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200">
                        <div class="text-[10px] font-black uppercase text-emerald-700">Expenditure Incurred</div>
                        <div class="text-xl sm:text-2xl font-black text-emerald-900 mt-1">₹ <?php echo number_format($expCr, 2); ?> Cr</div>
                        <div class="w-full h-2 rounded-full bg-emerald-200 mt-2 overflow-hidden">
                            <div class="h-full bg-emerald-600" style="width: <?php echo $utilPct; ?>%"></div>
                        </div>
                        <div class="text-[11px] font-bold text-emerald-800 mt-1"><?php echo $utilPct; ?>% utilized</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200">
                        <div class="text-[10px] font-black uppercase text-amber-800">Unspent Balance</div>
                        <div class="text-xl sm:text-2xl font-black text-slateNavy mt-1">₹ <?php echo number_format($unspentCr, 2); ?> Cr</div>
                        <div class="text-[11px] text-amber-900 mt-0.5">Remaining of allocated</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-blue-50 border border-blue-200">
                        <div class="text-[10px] font-black uppercase text-blue-800">Works Sanctioned</div>
                        <div class="text-xl sm:text-2xl font-black text-slateNavy mt-1"><?php echo (int)($mp_mplads_data['works_sanctioned'] ?? 0); ?></div>
                        <div class="text-[11px] text-blue-800 mt-0.5"><?php echo (int)($mp_mplads_data['works_recommended'] ?? 0); ?> Recommended</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-orange-50 border border-orange-200 col-span-2 lg:col-span-1">
                        <div class="text-[10px] font-black uppercase text-brandOrange">Works Completed</div>
                        <div class="text-xl sm:text-2xl font-black text-slateNavy mt-1"><?php echo (int)($mp_mplads_data['works_completed'] ?? 0); ?></div>
                        <div class="text-[11px] text-brandOrange mt-0.5">MoSPI e-Sakshi Logged</div>
                    </div>
                </div>

                <?php if (!empty($sectorSplit['sectors'])): ?>
                    <div class="p-4 sm:p-5 rounded-2xl bg-slate-50 border border-slate-200 mb-5">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <h3 class="text-sm font-black text-slateNavy">📊 <?php echo ($current_lang === 'hi') ? 'MPLADS क्षेत्र-वार खर्च विश्लेषण (MoSPI कार्य)' : 'MPLADS Sector-Wise Spending Breakdown'; ?></h3>
                            <span class="text-[11px] font-bold text-slate-500">Across <?php echo $sectorSplit['work_count']; ?> logged works (₹ <?php echo number_format($sectorSplit['total_lakh'] / 100, 2); ?> Cr)</span>
                        </div>
                        <div class="w-full h-3.5 rounded-full overflow-hidden flex bg-slate-200 mb-3">
                            <?php foreach ($sectorSplit['sectors'] as $sec): ?>
                                <div style="width: <?php echo $sec['pct']; ?>%; background-color: <?php echo $sec['color']; ?>;" title="<?php echo htmlspecialchars($sec['label'] . ': ' . $sec['pct'] . '%'); ?>"></div>
                            <?php endforeach; ?>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 text-xs">
                            <?php foreach ($sectorSplit['sectors'] as $sec): ?>
                                <div class="flex items-center justify-between gap-2 bg-white px-3 py-2 rounded-xl border border-slate-200/80">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-2.5 h-2.5 rounded-full flex-shrink-0" style="background-color: <?php echo $sec['color']; ?>;"></span>
                                        <span class="font-bold text-slateNavy truncate"><?php echo htmlspecialchars($sec['label']); ?></span>
                                    </div>
                                    <span class="font-black text-slate-700 flex-shrink-0"><?php echo $sec['pct']; ?>% <span class="text-[10px] text-slate-400 font-semibold">(₹<?php echo number_format($sec['amount_lakh'], 1); ?>L)</span></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($mp_mplads_data['works'])): ?>
                    <div class="overflow-x-auto mb-6">
                        <h3 class="text-sm font-black text-slateNavy mb-2">📋 Actual Sanctioned &amp; Completed Works (MoSPI e-Sakshi)</h3>
                        <table class="w-full text-xs sm:text-sm min-w-[680px]">
                            <thead>
                                <tr class="border-b border-slate-200 text-left text-[11px] uppercase text-slate-500">
                                    <th class="py-2 pr-3">Status</th>
                                    <th class="py-2 pr-3">Work Description &amp; Activity</th>
                                    <th class="py-2 pr-3">Agency / Block</th>
                                    <th class="py-2 pr-3">Date</th>
                                    <th class="py-2 text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach (array_slice($mp_mplads_data['works'], 0, 15) as $wk): ?>
                                    <tr class="hover:bg-slate-50 align-top">
                                        <td class="py-2.5 pr-3">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?php echo $wk['status'] === 'Completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800'; ?>">
                                                <?php echo htmlspecialchars($wk['status']); ?>
                                            </span>
                                        </td>
                                        <td class="py-2.5 pr-3">
                                            <div class="font-bold text-slateNavy"><?php echo htmlspecialchars($wk['description']); ?></div>
                                            <?php if (!empty($wk['category'])): ?>
                                                <div class="text-[11px] text-slate-500 mt-0.5"><?php echo htmlspecialchars($wk['category']); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-2.5 pr-3 text-xs text-slate-600">
                                            <?php echo htmlspecialchars($wk['agency'] ?: 'District Collector / IDA'); ?>
                                            <?php if (!empty($wk['letter_no'])): ?><div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($wk['letter_no']); ?></div><?php endif; ?>
                                        </td>
                                        <td class="py-2.5 pr-3 text-xs text-slate-600 whitespace-nowrap"><?php echo htmlspecialchars($wk['date'] ?: '—'); ?></td>
                                        <td class="py-2.5 text-right font-black text-brandNavy whitespace-nowrap">
                                            <?php echo $wk['amount_lakh'] !== null ? ('₹ ' . number_format((float)$wk['amount_lakh'], 2) . ' L') : '—'; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-600 mb-5">
                        MoSPI e-Sakshi shows <strong>0 sanctioned/completed project records</strong> uploaded yet for <?php echo htmlspecialchars($const_en); ?> during this tenure.
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                <a href="https://mplads.mospi.gov.in" target="_blank" rel="noopener noreferrer" class="p-4 rounded-2xl bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-300 transition-all">
                    <div class="font-black text-slateNavy text-sm mb-1">💰 MoSPI MPLADS e-Sakshi ↗</div>
                    <p class="text-slate-600">Inspect MP-recommended works, district collector sanctions, fund releases &amp; completion certificates for <?php echo htmlspecialchars($const_en); ?>.</p>
                </a>
                <a href="https://omms.nic.in" target="_blank" rel="noopener noreferrer" class="p-4 rounded-2xl bg-slate-50 hover:bg-blue-50 border border-slate-200 hover:border-blue-300 transition-all">
                    <div class="font-black text-slateNavy text-sm mb-1">🛣️ PMGSY Rural Roads (OMMS) ↗</div>
                    <p class="text-slate-600">Verify sanctioned rural roads, bridges, and block-level contractor progress across <?php echo htmlspecialchars($rep_state); ?>.</p>
                </a>
                <a href="https://ejalshakti.gov.in/jjmreport/JJMByState.aspx" target="_blank" rel="noopener noreferrer" class="p-4 rounded-2xl bg-slate-50 hover:bg-cyan-50 border border-slate-200 hover:border-cyan-300 transition-all">
                    <div class="font-black text-slateNavy text-sm mb-1">💧 Jal Jeevan Mission Dashboard ↗</div>
                    <p class="text-slate-600">Check official household tap-water connection reports by district &amp; gram panchayat in <?php echo htmlspecialchars($rep_state); ?>.</p>
                </a>
            </div>
        </div>
