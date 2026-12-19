// assets/js/main.js - Interactive Client Logic: Live Autocomplete, Hindi Voice Search, PIN Finder & Dropdowns

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

document.addEventListener('DOMContentLoaded', () => {
    const isHi = document.documentElement.lang === 'hi';

    // 1. Mobile navigation toggler
    const mobileBtn = document.getElementById('mobile-menu-btn');
    const mobileMenu = document.getElementById('mobile-menu');
    if (mobileBtn && mobileMenu) {
        mobileBtn.addEventListener('click', () => {
            mobileMenu.classList.toggle('hidden');
        });
    }

    // 2. Cascading Constituency Dropdown for Report Card Box
    const stateSelect = document.getElementById('rc-state-select');
    const constSelect = document.getElementById('rc-const-select');
    const viewReportBtn = document.getElementById('rc-view-btn');
    let constituencyData = null;

    if (stateSelect && constSelect) {
        fetch('data/constituencies.json')
            .then(response => response.json())
            .then(data => {
                constituencyData = data;
                if (stateSelect.value) {
                    stateSelect.dispatchEvent(new Event('change'));
                }
            })
            .catch(err => console.error('Could not load constituencies:', err));

        stateSelect.addEventListener('change', () => {
            const selectedState = stateSelect.value;
            constSelect.innerHTML = '<option value="">-- ' + (isHi ? 'विधानसभा / लोकसभा चुनें' : 'Select Constituency') + ' --</option>';

            if (selectedState && constituencyData && constituencyData[selectedState]) {
                constituencyData[selectedState].forEach(item => {
                    const option = document.createElement('option');
                    const labelName = (isHi ? item.name_hi : item.name_en) || item.name_en || item.name_hi;
                    option.value = labelName;
                    option.dataset.type = item.type === 'Lok Sabha' ? 'mp' : 'mla';
                    option.textContent = labelName + ' (' + item.type + (item.rep ? ' • ' + item.rep : '') + ')';
                    constSelect.appendChild(option);
                });
                constSelect.disabled = false;
            } else {
                constSelect.disabled = true;
            }
        });

        if (viewReportBtn) {
            viewReportBtn.addEventListener('click', () => {
                const state = stateSelect.value;
                const constVal = constSelect.value;
                if (!state || !constVal) {
                    alert(isHi ? 'कृपया पहले राज्य और विधानसभा/लोकसभा क्षेत्र चुनें।' : 'Please select both state and constituency first.');
                    return;
                }
                const repType = constSelect.options[constSelect.selectedIndex].dataset.type || '';
                window.location.href = `report-card?type=${encodeURIComponent(repType)}&const=${encodeURIComponent(constVal)}&state=${encodeURIComponent(state)}`;
            });
        }
    }

    // 3. Hero Omni Search: Instant Live Photo Autocomplete + Voice Search
    const heroSearchForm = document.getElementById('hero-search-form');
    const heroInput = document.getElementById('hero-search-input');
    const autoBox = document.getElementById('hero-autocomplete-box');
    const voiceBtn = document.getElementById('voice-search-btn');

    if (heroSearchForm && heroInput) {
        heroSearchForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const query = heroInput.value.trim();
            const lang = document.documentElement.lang || 'en';
            if (!query) {
                heroInput.focus();
                return;
            }
            window.location.href = `search?q=${encodeURIComponent(query)}&lang=${lang}`;
        });

        if (autoBox) {
            let debounceTimer = null;
            heroInput.addEventListener('input', () => {
                const q = heroInput.value.trim();
                clearTimeout(debounceTimer);
                if (q.length < 2) {
                    autoBox.classList.add('hidden');
                    autoBox.innerHTML = '';
                    return;
                }
                debounceTimer = setTimeout(() => {
                    fetch(`api/search?q=${encodeURIComponent(q)}`)
                        .then(r => r.json())
                        .then(data => {
                            if (!data.results || data.results.length === 0) {
                                autoBox.classList.add('hidden');
                                return;
                            }
                            autoBox.innerHTML = data.results.map(item => `
                                <a href="${escapeHtml(item.url)}" class="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-orange-50/70 transition-colors border-b border-slate-100 last:border-0">
                                    <div class="flex items-center gap-3 min-w-0">
                                        ${item.image
                                            ? `<img src="${escapeHtml(item.image)}" alt="" loading="lazy" class="w-9 h-9 rounded-full object-cover border border-slate-200 flex-shrink-0" onerror="this.style.display='none'">`
                                            : `<div class="w-9 h-9 rounded-full bg-brandNavy text-white font-black text-xs flex items-center justify-center flex-shrink-0">${escapeHtml(item.initials)}</div>`
                                        }
                                        <div class="min-w-0">
                                            <div class="text-sm font-extrabold text-slateNavy truncate">${escapeHtml(item.name)}</div>
                                            <div class="text-xs text-slate-500 truncate">📍 ${escapeHtml(item.constituency)}, ${escapeHtml(item.state)} • ${escapeHtml(item.type)}</div>
                                        </div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-lg bg-brandNavy text-white text-[11px] font-black flex-shrink-0">
                                        ${item.score !== null && item.score !== undefined ? `${escapeHtml(item.score)}/100 (${escapeHtml(item.grade)})` : 'Pending'}
                                    </span>
                                </a>
                            `).join('');
                            autoBox.classList.remove('hidden');
                        })
                        .catch(() => autoBox.classList.add('hidden'));
                }, 180);
            });

            document.addEventListener('click', (e) => {
                if (!heroSearchForm.contains(e.target)) {
                    autoBox.classList.add('hidden');
                }
            });
        }

        // Hindi / English Web Speech API Voice Search
        if (voiceBtn) {
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            if (!SpeechRecognition) {
                voiceBtn.style.display = 'none';
            } else {
                const recognition = new SpeechRecognition();
                recognition.lang = isHi ? 'hi-IN' : 'en-IN';
                recognition.interimResults = false;

                voiceBtn.addEventListener('click', () => {
                    voiceBtn.classList.add('text-red-600', 'animate-pulse');
                    recognition.start();
                });

                recognition.onresult = (event) => {
                    const transcript = event.results[0][0].transcript;
                    heroInput.value = transcript;
                    heroInput.dispatchEvent(new Event('input'));
                    voiceBtn.classList.remove('text-red-600', 'animate-pulse');
                };

                recognition.onerror = () => voiceBtn.classList.remove('text-red-600', 'animate-pulse');
                recognition.onend = () => voiceBtn.classList.remove('text-red-600', 'animate-pulse');
            }
        }
    }

    // 4. Hyperlocal PIN Code "Find My MP & MLA" Widget
    const pinForm = document.getElementById('pin-finder-form');
    const pinInput = document.getElementById('pin-finder-input');
    const pinResult = document.getElementById('pin-finder-result');

    if (pinForm && pinInput && pinResult) {
        const lookupPin = (pin) => {
            pinResult.classList.remove('hidden');
            pinResult.innerHTML = `<div class="text-xs font-bold text-slate-500 py-2">Searching representatives for PIN ${escapeHtml(pin)}...</div>`;

            fetch(`api/pincode?pin=${encodeURIComponent(pin)}`)
                .then(r => r.json())
                .then(data => {
                    if (data.error || !data.found) {
                        pinResult.innerHTML = `<div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs font-semibold text-amber-900">${escapeHtml(data.error || data.message)}</div>`;
                        return;
                    }

                    let html = `<div class="p-4 rounded-2xl bg-white border-2 border-brandOrange/40 shadow-md space-y-3">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                            <span class="text-xs font-black text-brandNavy">📍 PIN ${escapeHtml(data.pin)} • ${escapeHtml(data.district)}, ${escapeHtml(data.state)}</span>
                            <span class="text-[10px] font-bold bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-full">Verified Match</span>
                        </div>`;

                    if (data.mp) {
                        html += `
                        <a href="${escapeHtml(data.mp.url)}" class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-blue-50/70 hover:bg-blue-100/70 border border-blue-200 transition-all">
                            <div>
                                <div class="text-[10px] font-black uppercase text-blue-700">Your Lok Sabha MP • ${escapeHtml(data.mp.constituency)}</div>
                                <div class="text-sm font-extrabold text-slateNavy">${escapeHtml(data.mp.name)}</div>
                                <div class="text-[11px] text-slate-600">${escapeHtml(data.mp.party)}</div>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-brandNavy text-white text-xs font-black flex-shrink-0">${data.mp.score !== null && data.mp.score !== undefined ? `${escapeHtml(data.mp.score)}/100` : 'Verified'}</span>
                        </a>`;
                    }

                    if (data.mlas && data.mlas.length > 0) {
                        const lsLabel = data.constituency ? `${escapeHtml(data.constituency)} Lok Sabha` : 'this Lok Sabha';
                        html += `<div class="text-[10px] font-black uppercase text-slate-500 pt-1">All Vidhan Sabha MLAs in ${lsLabel} (${data.mlas.length})</div><div class="grid grid-cols-1 sm:grid-cols-2 gap-2">`;
                        data.mlas.forEach(m => {
                            html += `
                            <a href="${escapeHtml(m.url)}" class="flex items-center justify-between gap-2 p-2 rounded-xl bg-slate-50 hover:bg-orange-50 border border-slate-200 transition-all">
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold text-slateNavy truncate">${escapeHtml(m.name)}</div>
                                    <div class="text-[11px] text-brandTeal font-semibold truncate">📍 ${escapeHtml(m.constituency)}</div>
                                </div>
                                <span class="text-[11px] font-black text-brandNavy flex-shrink-0">${m.score !== null && m.score !== undefined ? `${escapeHtml(m.score)}/100` : 'Pending'}</span>
                            </a>`;
                        });
                        html += `</div>`;
                    }

                    html += `</div>`;
                    pinResult.innerHTML = html;
                })
                .catch(() => {
                    pinResult.innerHTML = `<div class="p-3 rounded-xl bg-rose-50 text-xs font-semibold text-rose-800">Could not fetch PIN data right now.</div>`;
                });
        };

        pinForm.addEventListener('submit', (e) => {
            e.preventDefault();
            lookupPin(pinInput.value.trim());
        });

        document.querySelectorAll('.quick-pin-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                pinInput.value = btn.dataset.pin;
                lookupPin(btn.dataset.pin);
            });
        });

        const gpsBtn = document.getElementById('gps-finder-btn');
        if (gpsBtn) {
            if (!navigator.geolocation) {
                gpsBtn.style.display = 'none';
            } else {
                gpsBtn.addEventListener('click', () => {
                    pinResult.classList.remove('hidden');
                    pinResult.innerHTML = `<div class="text-xs font-bold text-slate-500 py-2">Detecting your location via GPS...</div>`;
                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            const { latitude, longitude } = pos.coords;
                            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${encodeURIComponent(latitude)}&lon=${encodeURIComponent(longitude)}`)
                                .then(r => r.json())
                                .then(geo => {
                                    const postcode = (geo.address && geo.address.postcode) ? String(geo.address.postcode).replace(/\D/g, '').slice(0, 6) : '';
                                    if (postcode.length === 6) {
                                        pinInput.value = postcode;
                                        lookupPin(postcode);
                                    } else {
                                        pinResult.innerHTML = `<div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs font-semibold text-amber-900">GPS detected location, but PIN code was unavailable. Please enter your 6-digit PIN manually.</div>`;
                                    }
                                })
                                .catch(() => {
                                    pinResult.innerHTML = `<div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs font-semibold text-amber-900">Could not resolve GPS address. Please enter your 6-digit PIN manually.</div>`;
                                });
                        },
                        () => {
                            pinResult.innerHTML = `<div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs font-semibold text-amber-900">Location permission denied. Please enter your 6-digit PIN code manually.</div>`;
                        },
                        { timeout: 8000 }
                    );
                });
            }
        }
    }
});
