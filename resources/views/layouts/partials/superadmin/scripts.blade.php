<script>
    function toggleSuperadminSidebar() {
        const sidebar = document.getElementById('superadminSidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        sidebar?.classList.toggle('-translate-x-full');
        backdrop?.classList.toggle('hidden');
    }

    function openTutorialModal() {
        document.getElementById('saTutorialModal')?.classList.remove('hidden');
    }
    function closeTutorialModal() {
        document.getElementById('saTutorialModal')?.classList.add('hidden');
    }

    let saCmdTimer = null;
    let saCmdActiveIdx = -1;

    function openCommandPalette() {
        const modal = document.getElementById('saCommandPalette');
        const input = document.getElementById('saCmdSearchInput');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        saCmdActiveIdx = -1;
        if (input) {
            input.value = '';
            handleCommandPaletteInput('');
            setTimeout(() => input.focus(), 40);
        }
    }

    function closeCommandPalette() {
        const modal = document.getElementById('saCommandPalette');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function escCmdHtml(s) {
        return String(s ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function highlightCmdItem(idx) {
        const items = Array.from(document.querySelectorAll('.sa-cmd-nav:not(.hidden)'));
        items.forEach((el, i) => {
            el.classList.toggle('bg-amber-100/90', i === idx);
        });
        if (items[idx]) {
            items[idx].scrollIntoView({ block: 'nearest' });
        }
    }

    function handleCommandPaletteInput(q) {
        const term = String(q || '').toLowerCase().trim();
        saCmdActiveIdx = -1;

        document.querySelectorAll('.sa-cmd-item').forEach(el => {
            const hay = (el.getAttribute('data-cmd') || '') + ' ' + el.textContent.toLowerCase();
            el.classList.toggle('hidden', term !== '' && !hay.includes(term));
        });

        const liveSection = document.getElementById('saCmdLiveSection');
        const liveBox = document.getElementById('saCmdLiveResults');
        if (!liveSection || !liveBox) return;

        clearTimeout(saCmdTimer);
        if (term.length < 2) {
            liveSection.classList.add('hidden');
            liveBox.innerHTML = '';
            return;
        }

        saCmdTimer = setTimeout(async () => {
            try {
                const url = "{{ route('superadmin.global_search') }}?q=" + encodeURIComponent(term);
                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const json = await res.json();
                const rows = json.results || [];

                if (!rows.length) {
                    liveSection.classList.remove('hidden');
                    liveBox.innerHTML = '<div class="px-4 py-3 text-slate-400 italic">Tidak ada kecocokan langsung di database untuk "' + escCmdHtml(q) + '".</div>';
                    return;
                }

                liveSection.classList.remove('hidden');
                liveBox.innerHTML = rows.map(r => `
                    <a href="${escCmdHtml(r.url)}" class="sa-cmd-nav flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-amber-50 transition">
                        <div class="min-w-0">
                            <div class="text-[9.5px] font-mono font-extrabold text-slate-400 uppercase">${escCmdHtml(r.category)}</div>
                            <div class="truncate mt-0.5">
                                <span class="font-mono font-black text-indigo-700 mr-1.5">${escCmdHtml(r.code)}</span>
                                <span class="font-bold text-slate-900">${escCmdHtml(r.title)}</span>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-slate-900 text-amber-300 font-mono text-[9.5px] font-extrabold shrink-0">
                            ${escCmdHtml(r.badge)}
                        </span>
                    </a>
                `).join('');
            } catch (e) {
                liveSection.classList.add('hidden');
            }
        }, 220);
    }

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            openCommandPalette();
            return;
        }

        const palette = document.getElementById('saCommandPalette');
        if (palette && !palette.classList.contains('hidden')) {
            const visibleItems = Array.from(document.querySelectorAll('.sa-cmd-nav:not(.hidden)'));
            if (e.key === 'ArrowDown' && visibleItems.length) {
                e.preventDefault();
                saCmdActiveIdx = (saCmdActiveIdx + 1) % visibleItems.length;
                highlightCmdItem(saCmdActiveIdx);
                return;
            }
            if (e.key === 'ArrowUp' && visibleItems.length) {
                e.preventDefault();
                saCmdActiveIdx = (saCmdActiveIdx - 1 + visibleItems.length) % visibleItems.length;
                highlightCmdItem(saCmdActiveIdx);
                return;
            }
            if (e.key === 'Enter' && saCmdActiveIdx >= 0 && visibleItems[saCmdActiveIdx]) {
                e.preventDefault();
                visibleItems[saCmdActiveIdx].click();
                return;
            }
        }

        if (e.key === 'Escape') {
            closeCommandPalette();
            closeTutorialModal();
        }
    });

    setInterval(() => {
        const el = document.getElementById('saLiveClock');
        if (!el) return;
        const now = new Date();
        const days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
        const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        const pad = n => String(n).padStart(2, '0');
        el.textContent = `${days[now.getDay()]}, ${pad(now.getDate())} ${months[now.getMonth()]} ${now.getFullYear()} • ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())} WIB`;
    }, 1000);
</script>
