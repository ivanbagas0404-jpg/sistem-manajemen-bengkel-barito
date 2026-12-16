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

    function syncSuperadminFontButtons(mode) {
        const btnNormal = document.getElementById('saBtnFontNormal');
        const btnLarge  = document.getElementById('saBtnFontLarge');
        if (!btnNormal || !btnLarge) return;

        if (mode === 'large') {
            btnLarge.className  = 'min-h-[30px] px-2.5 rounded-lg bg-slate-950 text-amber-300 text-[11px] font-black transition cursor-pointer';
            btnNormal.className = 'min-h-[30px] px-2.5 rounded-lg text-slate-600 hover:text-slate-950 text-[11px] font-bold transition cursor-pointer';
        } else {
            btnNormal.className = 'min-h-[30px] px-2.5 rounded-lg bg-slate-950 text-amber-300 text-[11px] font-black transition cursor-pointer';
            btnLarge.className  = 'min-h-[30px] px-2.5 rounded-lg text-slate-600 hover:text-slate-950 text-[11px] font-bold transition cursor-pointer';
        }
    }

    function setSuperadminFontScale(mode) {
        const html = document.documentElement;
        if (mode === 'large') {
            html.classList.remove('text-[15px]');
            html.classList.add('text-[16.5px]');
        } else {
            html.classList.remove('text-[16.5px]');
            html.classList.add('text-[15px]');
        }
        try {
            localStorage.setItem('ab_superadmin_font_scale', mode);
        } catch (e) {}
        syncSuperadminFontButtons(mode);
    }

    document.addEventListener('DOMContentLoaded', () => {
        let mode = 'normal';
        try {
            if (localStorage.getItem('ab_superadmin_font_scale') === 'large') {
                mode = 'large';
            }
        } catch (e) {}
        syncSuperadminFontButtons(mode);

        document.querySelectorAll('#superadminSidebar nav a').forEach(link => {
            link.addEventListener('click', function () {
                if (this.href === window.location.href || this.href === window.location.href.split('#')[0]) return;
                const bar  = document.getElementById('saTopProgressBar');
                const fill = document.getElementById('saTopProgressFill');
                if (bar && fill) {
                    bar.style.opacity = '1';
                    fill.style.width  = '82%';
                }
            });
        });
    });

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

    function updateSuperadminWibClock() {
        const el = document.getElementById('saLiveClock');
        if (!el) return;
        const now = new Date();
        const dateStr = now.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            timeZone: 'Asia/Jakarta'
        });
        const timeStr = now.toLocaleTimeString('en-GB', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false,
            timeZone: 'Asia/Jakarta'
        });
        el.textContent = `${dateStr} • ${timeStr} WIB`;
    }
    updateSuperadminWibClock();
    setInterval(updateSuperadminWibClock, 1000);
</script>
