<?php
// contact.php - Citizen Feedback & Official Representative Data Correction Desk
require_once __DIR__ . '/config.php';
$prefill_rep = isset($_GET['rep']) ? trim($_GET['rep']) : '';
$page_title = 'Contact & Submit Official Data Correction | KNOW POLITICS';
include __DIR__ . '/includes/header.php';
?>
<main class="flex-grow bg-offwhite py-12">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="bg-white border border-slate-200 rounded-3xl p-8 shadow-sm">
            <span class="px-3 py-1 rounded-full bg-orange-50 text-brandOrange border border-orange-200 text-xs font-black uppercase">
                Verification Desk
            </span>
            <h1 class="text-3xl font-black text-slateNavy mt-3">
                <?php echo ($current_lang === 'hi') ? 'डेटा सुधार, साक्ष्य एवं नागरिक फीडबैक' : 'Submit Data Correction, Official Proof & Feedback'; ?>
            </h1>
            <p class="text-sm text-slate-600 mt-2 mb-6">
                Found an updated official gazette record, by-election update, or MPLADS completion certificate? Submit it below with the official source URL for verification.
            </p>

            <div id="correction-alert" class="hidden mb-6 p-4 rounded-2xl text-sm font-bold"></div>

            <form id="correction-form" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-600 mb-1.5">Your Name / Organization</label>
                        <input type="text" name="name" placeholder="e.g. Rahul Verma / Citizen Researcher" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-medium focus:outline-none focus:border-brandOrange">
                    </div>
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-600 mb-1.5">Representative / Constituency</label>
                        <input type="text" name="rep_name" value="<?php echo htmlspecialchars($prefill_rep); ?>" placeholder="e.g. Patna Sahib / Ranchi" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-medium focus:outline-none focus:border-brandOrange">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-600 mb-1.5">Official Source / Proof URL (Gov.in, ECI, Sansad, PRS)</label>
                    <input type="url" name="source_url" placeholder="https://sansad.in/... or https://vidhansabha.bihar.gov.in/..." class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-medium focus:outline-none focus:border-brandOrange">
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-600 mb-1.5">Details of Update / Feedback *</label>
                    <textarea name="details" rows="4" required placeholder="Describe the data update, project ground status, or feedback..." class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-medium focus:outline-none focus:border-brandOrange"></textarea>
                </div>

                <button type="submit" class="bg-brandOrange hover:bg-brandOrangeDark text-white font-black text-sm px-6 py-3 rounded-xl shadow transition-all">
                    Submit to Editorial Verification Desk
                </button>
            </form>
        </div>

    </div>
</main>

<script>
document.getElementById('correction-form').addEventListener('submit', (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    const alertBox = document.getElementById('correction-alert');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    fetch('api/audit-vote', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({
            action: 'correction',
            name: fd.get('name'),
            rep_name: fd.get('rep_name'),
            source_url: fd.get('source_url'),
            details: fd.get('details')
        })
    })
    .then(async (r) => {
        const text = await r.text();
        try { return JSON.parse(text); } catch { return { ok: false, error: 'Server error (' + r.status + '). Please try again.' }; }
    })
    .then(res => {
        alertBox.classList.remove('hidden', 'bg-rose-50', 'text-rose-800', 'bg-emerald-50', 'text-emerald-800');
        if (res.ok) {
            alertBox.classList.add('bg-emerald-50', 'text-emerald-800', 'border', 'border-emerald-200');
            alertBox.textContent = res.message;
            e.target.reset();
        } else {
            alertBox.classList.add('bg-rose-50', 'text-rose-800', 'border', 'border-rose-200');
            alertBox.textContent = res.error || 'Submission error.';
        }
    })
    .catch(() => {
        alertBox.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-800');
        alertBox.classList.add('bg-rose-50', 'text-rose-800', 'border', 'border-rose-200');
        alertBox.textContent = 'Network error. Please check your connection and try again.';
    });
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
