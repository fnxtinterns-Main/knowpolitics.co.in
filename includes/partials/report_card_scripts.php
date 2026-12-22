<?php
// includes/partials/report_card_scripts.php - Jan-Mudda, HD Poster Canvas & 1-Click RTI Scripts
?>
<canvas id="scorecard-poster-canvas" width="1080" height="1080" class="hidden"></canvas>

<script>
// 1. Jan-Mudda Upvote & Submission
function kpCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

function upvoteMudda(btn, id) {
    if (btn.dataset.voted === '1') return;
    const fd = new FormData();
    fd.append('action', 'upvote');
    fd.append('id', id);
    fetch('api/jan-mudda', { method: 'POST', headers: { 'X-CSRF-TOKEN': kpCsrf() }, body: fd })
        .then(r => r.json())
        .then(res => {
            if (res.ok && res.upvotes) {
                btn.dataset.voted = '1';
                btn.querySelector('.mudda-up-cnt').textContent = res.upvotes;
                btn.classList.add('border-brandOrange', 'bg-orange-50');
            }
        })
        .catch(() => {});
}

const muddaForm = document.getElementById('mudda-submit-form');
if (muddaForm) {
    muddaForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const alertEl = document.getElementById('mudda-alert');
        fetch('api/jan-mudda', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': kpCsrf() },
            body: new FormData(muddaForm)
        })
        .then(async (r) => {
            const text = await r.text();
            try { return JSON.parse(text); } catch { return { ok: false, error: 'Server error (' + r.status + '). Please try again.' }; }
        })
        .then(res => {
            alertEl.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-800', 'bg-rose-50', 'text-rose-800');
            if (res.ok) {
                alertEl.classList.add('bg-emerald-50', 'text-emerald-800', 'border', 'border-emerald-200');
                alertEl.textContent = res.message;
                muddaForm.reset();
            } else {
                alertEl.classList.add('bg-rose-50', 'text-rose-800', 'border', 'border-rose-200');
                alertEl.textContent = res.error || 'Submission failed.';
            }
        })
        .catch(() => {
            alertEl.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-800');
            alertEl.classList.add('bg-rose-50', 'text-rose-800', 'border', 'border-rose-200');
            alertEl.textContent = 'Network error. Please check your connection and try again.';
        });
    });
}

// 2. HD Poster Generator (uses strictly verified fields)
document.addEventListener('DOMContentLoaded', () => {
    const posterBtn = document.getElementById('download-poster-btn');
    if (posterBtn) {
        posterBtn.addEventListener('click', () => {
            const canvas = document.getElementById('scorecard-poster-canvas');
            const ctx = canvas.getContext('2d');

            ctx.fillStyle = '#F5F4F0';
            ctx.fillRect(0, 0, 1080, 1080);

            ctx.fillStyle = '#152B5D';
            ctx.fillRect(0, 0, 1080, 210);
            ctx.fillStyle = '#E3771C';
            ctx.fillRect(0, 200, 1080, 14);

            ctx.fillStyle = '#FFFFFF';
            ctx.font = 'bold 48px Inter, sans-serif';
            ctx.fillText('KNOW POLITICS', 60, 95);
            ctx.fillStyle = '#FDE68A';
            ctx.font = '600 24px Inter, sans-serif';
            ctx.fillText('VERIFIED CITIZEN REPORT CARD • knowpolitics.co.in', 60, 148);

            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(50, 250, 980, 720);
            ctx.strokeStyle = '#E2DFD6';
            ctx.lineWidth = 3;
            ctx.strokeRect(50, 250, 980, 720);

            ctx.fillStyle = '#E3771C';
            ctx.font = 'bold 24px Inter, sans-serif';
            ctx.fillText(<?php echo json_encode(strtoupper($rep_state) . ' • ' . ($isRS ? 'RAJYA SABHA MP' : ($isMP ? '18TH LOK SABHA MP' : 'VIDHAN SABHA MLA'))); ?>, 90, 315);

            ctx.fillStyle = '#152B5D';
            ctx.font = 'bold 46px Inter, sans-serif';
            ctx.fillText(<?php echo json_encode(mb_substr($rep['name'], 0, 32)); ?>, 90, 382);

            ctx.fillStyle = '#475569';
            ctx.font = '600 25px Inter, sans-serif';
            ctx.fillText(<?php echo json_encode($const_en . '  |  Party: ' . ($rep['party'] ?? 'IND')); ?>, 90, 435);

            ctx.fillStyle = '#152B5D';
            ctx.fillRect(760, 285, 230, 180);
            ctx.fillStyle = '#FDBA74';
            ctx.font = 'bold 20px Inter, sans-serif';
            ctx.fillText('VERIFIED SCORE', 792, 328);
            ctx.fillStyle = '#FFFFFF';
            ctx.font = 'bold 64px Inter, sans-serif';
            ctx.fillText(<?php echo json_encode($metrics['score'] !== null ? ($metrics['score'] . '/100') : 'N/A'); ?>, 782, 405);
            ctx.fillStyle = '#34D399';
            ctx.font = 'bold 24px Inter, sans-serif';
            ctx.fillText(<?php echo json_encode('GRADE ' . $metrics['grade']); ?>, 812, 446);

            const stats = <?php if ($isRS): ?>[
                { label: 'RAJYA SABHA TENURE', val: <?php echo json_encode($rep['term_end'] ?? 'Sitting'); ?>, sub: <?php echo json_encode('From: ' . ($rep['term_start'] ?? '—')); ?> },
                { label: 'SESSION ATTENDANCE', val: <?php echo json_encode($metrics['attendance'] !== null ? ($metrics['attendance'] . '%') : 'Pending'); ?>, sub: 'Verified via PRS India' },
                { label: 'QUESTIONS ASKED', val: <?php echo json_encode($metrics['questions'] !== null ? (string)$metrics['questions'] : 'Official'); ?>, sub: <?php echo json_encode($metrics['questions'] !== null ? 'Verified via PRS India' : 'See Sansad.in'); ?> },
                { label: 'DEBATES & BILLS', val: <?php echo json_encode($metrics['debates'] !== null ? ($metrics['debates'] . ' Debates') : 'Official'); ?>, sub: <?php echo json_encode('Private Bills: ' . ($metrics['bills'] !== null ? $metrics['bills'] : '0')); ?> }
            ]<?php else: ?>[
                { label: <?php echo json_encode($heroEyear . ' ECI VOTE SHARE'); ?>, val: <?php echo json_encode(!empty($heroEres['winner_pct']) ? ($heroEres['winner_pct'] . '%') : 'Verified'); ?>, sub: <?php echo json_encode(!empty($heroEres['margin_votes']) ? ('Margin: ' . number_format((int)$heroEres['margin_votes']) . ' votes') : 'Official ECI Record'); ?> },
                { label: 'QUESTIONS / HOUSE', val: <?php echo json_encode($metrics['questions'] !== null ? (string)$metrics['questions'] : 'Official'); ?>, sub: <?php echo json_encode($metrics['questions'] !== null ? 'Verified via PRS India' : 'See Sansad / Assembly Portal'); ?> },
                { label: 'ECI DECLARED ASSETS', val: <?php echo json_encode($metrics['assets_cr'] !== null ? ('₹' . $metrics['assets_cr'] . ' Cr') : 'Pending'); ?>, sub: <?php echo json_encode($metrics['liabilities_cr'] !== null ? ('Liabilities: ₹' . $metrics['liabilities_cr'] . ' Cr') : 'Form-26 Affidavit'); ?> },
                { label: 'AFFIDAVIT RECORD', val: <?php echo json_encode($metrics['criminal_cases'] === null ? 'Pending' : ($metrics['criminal_cases'] === 0 ? 'Clean (0)' : $metrics['criminal_cases'] . ' Case(s)')); ?>, sub: <?php echo json_encode($metrics['education'] ?? 'Education Pending'); ?> }
            ]<?php endif; ?>;
            stats.forEach((st, i) => {
                const col = i % 2;
                const row = Math.floor(i / 2);
                const x = 90 + col * 460;
                const y = 510 + row * 195;
                ctx.fillStyle = '#F8FAFC';
                ctx.fillRect(x, y, 430, 165);
                ctx.strokeStyle = '#CBD5E1';
                ctx.strokeRect(x, y, 430, 165);

                ctx.fillStyle = '#64748B';
                ctx.font = 'bold 20px Inter, sans-serif';
                ctx.fillText(st.label, x + 28, y + 45);
                ctx.fillStyle = '#152B5D';
                ctx.font = 'bold 48px Inter, sans-serif';
                ctx.fillText(st.val, x + 28, y + 108);
                ctx.fillStyle = '#E3771C';
                ctx.font = '600 20px Inter, sans-serif';
                ctx.fillText(st.sub, x + 28, y + 144);
            });

            ctx.fillStyle = '#152B5D';
            ctx.font = 'bold 23px Inter, sans-serif';
            ctx.fillText('Sources: ECI, MyNeta (ADR), Sansad.in, State Vidhan Sabhas • knowpolitics.co.in', 95, 1025);

            const link = document.createElement('a');
            link.download = 'KnowPolitics-Dossier-' + <?php echo json_encode(preg_replace('/[^a-zA-Z0-9_-]/', '_', $const_en)); ?> + '.png';
            link.href = canvas.toDataURL('image/png');
            link.click();
        });
    }

    // 3. Interactive 1-Click RTI Application Generator (EN / HI)
    const rtiName = document.getElementById('rti-citizen-name');
    const rtiAddr = document.getElementById('rti-citizen-addr');
    const rtiTopic = document.getElementById('rti-topic');
    const rtiLang = document.getElementById('rti-lang');
    const rtiBox = document.getElementById('rti-draft-box');
    const rtiCopy = document.getElementById('rti-copy-btn');
    const rtiPrint = document.getElementById('rti-print-btn');

    if (rtiBox && rtiTopic && rtiLang) {
        const repLabel = <?php echo json_encode($rep['name'] . ' (' . $const_en . ', ' . $rep_state . ')'); ?>;
        const fundInfo = <?php echo json_encode($metrics['fund_spent_cr'] !== null ? ('₹' . $metrics['fund_spent_cr'] . ' Cr spent out of ₹' . ($metrics['fund_allocated_cr'] ?? '—') . ' Cr') : 'constituency development funds'); ?>;
        const buildRti = () => {
            const cName = (rtiName?.value || '').trim() || '[Your Full Name]';
            const cAddr = (rtiAddr?.value || '').trim() || '[Village / Ward / PIN Code]';
            const topic = rtiTopic.value;
            const isHi = rtiLang.value === 'hi';
            const today = new Date().toLocaleDateString('en-IN');

            if (isHi) {
                const body = topic === 'mplads'
                    ? `1. ${repLabel} के अंतर्गत स्वीकृत सभी विकास कार्यों (MPLADS/MLALADS — ${fundInfo}) की कार्य-वार सूची, स्वीकृत राशि, खर्च की गई राशि एवं कार्य की वर्तमान स्थिति (पूर्ण/अपूर्ण) की प्रमाणित प्रति उपलब्ध कराएँ।\n2. प्रत्येक कार्य की कार्यदायी एजेंसी एवं भुगतान वाउचर का विवरण दें।`
                    : (topic === 'road'
                        ? `1. मेरे क्षेत्र (${cAddr}) के अंतर्गत पिछले 2 वर्षों में स्वीकृत सड़क, नाली एवं पेयजल योजनाओं का पूरा विवरण, ठेकेदार का नाम एवं मापी पुस्तिका (Measurement Book) की प्रमाणित प्रति दें।\n2. कार्य पूर्ण होने की निर्धारित तिथि एवं गुणवत्ता निरीक्षण रिपोर्ट उपलब्ध कराएँ।`
                        : `1. ${cAddr} से संबंधित लंबित जन-शिकायतों पर अब तक की गई कार्रवाई (Action Taken Report) का विवरण उपलब्ध कराएँ।\n2. संबंधित उत्तरदायी अधिकारी का पदनाम व समाधान की समय-सीमा बताएं।`);
                rtiBox.value = `सेवा में,\nजन सूचना अधिकारी (PIO),\nजिला कलेक्टर / जिला योजना कार्यालय, ${<?php echo json_encode($const_en . ', ' . $rep_state); ?>}\n\nविषय: सूचना का अधिकार अधिनियम, 2005 की धारा 6(1) के अंतर्गत जानकारी हेतु आवेदन।\n\nमहोदय,\nकृपया निम्नलिखित बिंदुवार जानकारी उपलब्ध कराने का कष्ट करें:\n${body}\n\nआवेदन शुल्क ₹10 संलग्न / ऑनलाइन (rtionline.gov.in) जमा है।\n\nदिनांक: ${today}\nआवेदक: ${cName}\nपता: ${cAddr}`;
            } else {
                const body = topic === 'mplads'
                    ? `1. Please provide a certified list of all works recommended, sanctioned, and completed under ${repLabel} (${fundInfo}), including sanctioned amount, expenditure, and implementing agency.\n2. Please provide current physical status and completion certificates for pending works.`
                    : (topic === 'road'
                        ? `1. Please provide details of all road, drainage, and drinking water works sanctioned in ${cAddr} (${<?php echo json_encode($const_en); ?>}) during the last 24 months, along with Measurement Book extracts and contractor details.\n2. Please share quality inspection reports and expected completion dates.`
                        : `1. Please provide the Action Taken Report (ATR) on civic complaints lodged from ${cAddr} (${<?php echo json_encode($const_en); ?>}).\n2. Please specify the designated officer responsible and timeline for resolution.`);
                rtiBox.value = `To,\nThe Public Information Officer (PIO),\nO/o District Magistrate / District Planning Office, ${<?php echo json_encode($const_en . ', ' . $rep_state); ?>}\n\nSubject: Application under Section 6(1) of the Right to Information Act, 2005.\n\nSir/Madam,\nKindly provide the following point-wise information:\n${body}\n\nThe prescribed RTI application fee of ₹10 is attached / paid online.\n\nDate: ${today}\nApplicant: ${cName}\nAddress: ${cAddr}`;
            }
        };

        [rtiName, rtiAddr, rtiTopic, rtiLang].forEach(el => el && el.addEventListener('input', buildRti));
        [rtiTopic, rtiLang].forEach(el => el && el.addEventListener('change', buildRti));
        buildRti();

        if (rtiCopy) {
            rtiCopy.addEventListener('click', () => {
                navigator.clipboard?.writeText(rtiBox.value);
                const old = rtiCopy.textContent;
                rtiCopy.textContent = '✓ Copied!';
                setTimeout(() => { rtiCopy.textContent = old; }, 1800);
            });
        }
        if (rtiPrint) {
            rtiPrint.addEventListener('click', () => {
                const win = window.open('', '_blank', 'width=800,height=700');
                if (!win) return;
                const pre = win.document.createElement('pre');
                pre.style.cssText = 'font-family:Arial,sans-serif;white-space:pre-wrap;line-height:1.6;padding:36px;font-size:14px;';
                pre.textContent = rtiBox.value;
                win.document.body.appendChild(pre);
                win.focus();
                win.print();
            });
        }
    }
});
</script>
