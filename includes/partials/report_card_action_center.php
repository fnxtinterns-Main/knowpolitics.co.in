<?php
// includes/partials/report_card_action_center.php - Section 8: Official Govt Grievance, RTI Links & 1-Click RTI Generator
?>
        <!-- 8. CITIZEN ACTION CENTER: OFFICIAL GOVT GRIEVANCE & RTI DIRECT LINKS -->
        <div class="bg-gradient-to-br from-brandNavyDark via-brandNavy to-slate-900 text-white rounded-3xl p-6 sm:p-8 shadow-lg print:hidden">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6 pb-4 border-b border-white/10">
                <div>
                    <span class="text-[11px] font-black uppercase tracking-wider text-brandOrange">Citizen Empowerment & Legal Rights</span>
                    <h2 class="text-2xl font-black mt-1">
                        🏛️ <?php echo ($current_lang === 'hi') ? 'सीधी सरकारी शिकायत या RTI दर्ज करें (Official Portals)' : 'File Official Public Grievance or RTI for ' . htmlspecialchars($const_en); ?>
                    </h2>
                    <p class="text-xs text-slate-300 mt-1">
                        Direct government portals to demand work progress, inspect MPLADS expenditure vouchers, or lodge civic complaints.
                    </p>
                </div>
                <a href="contact?rep=<?php echo urlencode($rep['name']); ?>" class="bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-all flex-shrink-0 text-center">
                    ✏️ Submit Data Correction / Evidence
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                <a href="<?php echo htmlspecialchars($statePortals['grievance_url']); ?>" target="_blank" rel="noopener noreferrer" class="p-4 rounded-2xl bg-white/10 hover:bg-white/15 border border-white/10 transition-all">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <span class="font-black text-amber-300 text-sm"><?php echo htmlspecialchars($statePortals['grievance_name']); ?> ↗</span>
                        <?php if (!empty($statePortals['helpline'])): ?>
                            <span class="px-2 py-0.5 rounded bg-amber-400/20 text-amber-200 font-black text-[10px]">☎ <?php echo htmlspecialchars($statePortals['helpline']); ?></span>
                        <?php endif; ?>
                    </div>
                    <p class="text-slate-300"><?php echo htmlspecialchars($statePortals['grievance_desc']); ?></p>
                </a>
                <a href="<?php echo htmlspecialchars($statePortals['rti_url']); ?>" target="_blank" rel="noopener noreferrer" class="p-4 rounded-2xl bg-white/10 hover:bg-white/15 border border-white/10 transition-all">
                    <div class="font-black text-amber-300 text-sm mb-1"><?php echo htmlspecialchars($statePortals['rti_name']); ?> ↗</div>
                    <p class="text-slate-300"><?php echo htmlspecialchars($statePortals['rti_desc']); ?></p>
                </a>
                <a href="https://rtionline.gov.in" target="_blank" rel="noopener noreferrer" class="p-4 rounded-2xl bg-white/10 hover:bg-white/15 border border-white/10 transition-all">
                    <div class="font-black text-emerald-300 text-sm mb-1">Central RTI Portal ↗</div>
                    <p class="text-slate-300">File ₹10 online RTI to Railways, NHAI, MoSPI, or Central Ministries (rtionline.gov.in).</p>
                </a>
                <a href="https://mplads.mospi.gov.in" target="_blank" rel="noopener noreferrer" class="p-4 rounded-2xl bg-white/10 hover:bg-white/15 border border-white/10 transition-all">
                    <div class="font-black text-cyan-300 text-sm mb-1">MPLADS e-Sakshi Track ↗</div>
                    <p class="text-slate-300">Inspect MP-recommended works, district sanctions &amp; vendor payments (mplads.mospi.gov.in).</p>
                </a>
            </div>

            <!-- Interactive 1-Click RTI Application Generator (EN / HI) -->
            <div class="mt-6 pt-6 border-t border-white/15">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-wider text-emerald-300">Right to Information Act, 2005 (Section 6(1))</span>
                        <h3 class="text-lg font-black text-white mt-0.5">📝 1-Click RTI Application Generator (English / हिंदी)</h3>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" id="rti-copy-btn" class="px-3.5 py-2 rounded-xl bg-brandOrange hover:bg-brandOrangeDark text-white text-xs font-black transition-all">Copy RTI Draft</button>
                        <button type="button" id="rti-print-btn" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold transition-all">🖨️ Print RTI</button>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-3 text-xs text-slate-900">
                    <input type="text" id="rti-citizen-name" placeholder="Your Full Name" class="bg-white rounded-xl px-3.5 py-2.5 font-semibold focus:outline-none">
                    <input type="text" id="rti-citizen-addr" placeholder="Village / Ward / PIN Code" class="bg-white rounded-xl px-3.5 py-2.5 font-semibold focus:outline-none">
                    <select id="rti-topic" class="bg-white rounded-xl px-3.5 py-2.5 font-semibold focus:outline-none">
                        <option value="mplads">MPLADS / MLA Fund Works &amp; Bills</option>
                        <option value="road">Local Road / Drain / Water Work Status</option>
                        <option value="grievance">Action Taken on Public Grievance</option>
                    </select>
                    <select id="rti-lang" class="bg-white rounded-xl px-3.5 py-2.5 font-semibold focus:outline-none">
                        <option value="en">English Application</option>
                        <option value="hi">हिंदी आवेदन (Hindi)</option>
                    </select>
                </div>
                <textarea id="rti-draft-box" rows="7" readonly class="w-full rounded-2xl bg-slate-900 border border-white/15 text-white text-xs font-mono p-4 focus:outline-none"></textarea>
            </div>

            <!-- Voter Services, Village/Block Schemes & District Directory Strip -->
            <div class="mt-5 pt-4 border-t border-white/10 space-y-2.5 text-[11px] text-slate-300">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-bold text-white">🌾 Village, Block &amp; District Portals:</span>
                    <div class="flex flex-wrap gap-3">
                        <a href="https://egramswaraj.gov.in" target="_blank" rel="noopener noreferrer" class="hover:text-amber-300 underline">e-GramSwaraj (Panchayat) ↗</a>
                        <a href="https://nregarep.nic.in" target="_blank" rel="noopener noreferrer" class="hover:text-amber-300 underline">MGNREGA Works ↗</a>
                        <a href="https://pmayg.nic.in" target="_blank" rel="noopener noreferrer" class="hover:text-amber-300 underline">PM-Awas Yojana ↗</a>
                        <a href="https://ejalshakti.gov.in/jjmreport/JJMByState.aspx" target="_blank" rel="noopener noreferrer" class="hover:text-amber-300 underline">Jal Jeevan Mission ↗</a>
                        <a href="https://nfsa.gov.in" target="_blank" rel="noopener noreferrer" class="hover:text-amber-300 underline">NFSA Ration / PDS ↗</a>
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-bold text-white">🗳️ Voter, District Admin &amp; Responsibility Guide:</span>
                    <div class="flex flex-wrap gap-3">
                        <a href="https://electoralsearch.eci.gov.in" target="_blank" rel="noopener noreferrer" class="hover:text-amber-300 underline">Voter List Search ↗</a>
                        <a href="https://voters.eci.gov.in" target="_blank" rel="noopener noreferrer" class="hover:text-amber-300 underline">Form-6 / Voter ID ↗</a>
                        <a href="https://igod.gov.in/sg/district" target="_blank" rel="noopener noreferrer" class="hover:text-amber-300 underline">DM / District Portals (IGOD) ↗</a>
                        <a href="<?php echo htmlspecialchars($statePortals['citizen_portal_url'] ?? 'https://services.india.gov.in'); ?>" target="_blank" rel="noopener noreferrer" class="hover:text-amber-300 underline"><?php echo htmlspecialchars($statePortals['citizen_portal_name'] ?? 'State Services'); ?> ↗</a>
                        <a href="learn#responsibility" class="text-amber-300 font-bold underline">Kiska Kaam Hai? (MP vs MLA vs Ward) →</a>
                    </div>
                </div>
            </div>
        </div>
