<script>
    let isSyncingWorkshopStatus = false;

    function openKasirSidebar() {
        const sidebar  = document.getElementById('kasirSidebar');
        const backdrop = document.getElementById('kasirSidebarBackdrop');
        if (sidebar) sidebar.classList.remove('-translate-x-full');
        if (backdrop) backdrop.classList.remove('hidden');
    }

    function closeKasirSidebar() {
        const sidebar  = document.getElementById('kasirSidebar');
        const backdrop = document.getElementById('kasirSidebarBackdrop');
        if (sidebar) sidebar.classList.add('-translate-x-full');
        if (backdrop) backdrop.classList.add('hidden');
    }

    function syncKasirFontButtons(mode) {
        const btnNormal = document.getElementById('kasirBtnFontNormal');
        const btnLarge  = document.getElementById('kasirBtnFontLarge');
        if (!btnNormal || !btnLarge) return;

        if (mode === 'large') {
            btnLarge.className  = 'min-h-[30px] px-2.5 rounded-lg bg-slate-900 text-cyan-300 text-[11px] font-black transition cursor-pointer';
            btnNormal.className = 'min-h-[30px] px-2.5 rounded-lg text-slate-600 hover:text-slate-950 text-[11px] font-bold transition cursor-pointer';
        } else {
            btnNormal.className = 'min-h-[30px] px-2.5 rounded-lg bg-slate-900 text-cyan-300 text-[11px] font-black transition cursor-pointer';
            btnLarge.className  = 'min-h-[30px] px-2.5 rounded-lg text-slate-600 hover:text-slate-950 text-[11px] font-bold transition cursor-pointer';
        }
    }

    function setKasirFontScale(mode) {
        const html = document.documentElement;
        if (mode === 'large') {
            html.classList.remove('text-[15px]');
            html.classList.add('text-[16.5px]');
        } else {
            html.classList.remove('text-[16.5px]');
            html.classList.add('text-[15px]');
        }
        try {
            localStorage.setItem('ab_kasir_font_scale', mode);
        } catch (e) {}
        syncKasirFontButtons(mode);
    }

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 1280) {
            const backdrop = document.getElementById('kasirSidebarBackdrop');
            if (backdrop) backdrop.classList.add('hidden');
        }
    });

    // Pintasan Keyboard Kasir (Alt + W / V / A / P)
    document.addEventListener('keydown', (e) => {
        if (!e.altKey || e.ctrlKey || e.metaKey) return;
        const key = e.key.toLowerCase();
        const shortcutRoutes = {
            w: @json(url('/kasir/walk-in')),
            v: @json(url('/kasir/validasi')),
            a: @json(url('/kasir/antrean')),
            p: @json(url('/kasir/pembayaran'))
        };
        if (shortcutRoutes[key]) {
            e.preventDefault();
            window.location.href = shortcutRoutes[key];
        }
    });

    // Splash Screen 1x Per Sesi
    document.addEventListener('DOMContentLoaded', () => {
        let mode = 'normal';
        try {
            if (localStorage.getItem('ab_kasir_font_scale') === 'large') {
                mode = 'large';
            }
        } catch (e) {}
        syncKasirFontButtons(mode);

        const splash = document.getElementById('globalSplashScreen');
        if (!splash) return;

        const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const alreadyBooted  = sessionStorage.getItem('ab_kasir_os_booted') === '1';

        if (alreadyBooted || prefersReduced) {
            splash.style.display = 'none';
            sessionStorage.setItem('ab_kasir_os_booted', '1');
            return;
        }

        splash.style.display = 'flex';

        const tips = [
            "Pintasan Cepat: Alt+W (Walk-In), Alt+V (Validasi), Alt+P (Terminal POS).",
            "Tips: Cocokkan catatan kertas SPK mekanik sebelum cetak struk POS.",
            "Sistem: Menyinkronkan antrean Pit & kuota harian bengkel..."
        ];

        const tipEl     = document.getElementById('splashGlobalTips');
        const barEl     = document.getElementById('splashGlobalBar');
        const percentEl = document.getElementById('splashPercentage');

        if (tipEl) {
            tipEl.innerText = tips[Math.floor(Math.random() * tips.length)];
        }

        let progress = 0;
        const progressInterval = setInterval(() => {
            progress += 25;
            if (progress > 100) progress = 100;

            if (barEl) barEl.style.width = progress + '%';
            if (percentEl) percentEl.innerText = progress + '%';

            if (progress === 100) {
                clearInterval(progressInterval);
                sessionStorage.setItem('ab_kasir_os_booted', '1');

                setTimeout(() => {
                    splash.style.opacity = '0';
                    splash.style.pointerEvents = 'none';
                    setTimeout(() => {
                        splash.style.display = 'none';
                    }, 350);
                }, 150);
            }
        }, 90);
    });

    // Top Progress Bar Instan saat Menu Sidebar Diklik
    document.querySelectorAll('.nav-menu-link').forEach(link => {
        link.addEventListener('click', function () {
            closeKasirSidebar();
            if (this.href === window.location.href || this.href === window.location.href.split('#')[0]) {
                return;
            }
            const bar  = document.getElementById('topNavProgressBar');
            const fill = document.getElementById('topNavProgressFill');
            if (bar && fill) {
                bar.style.opacity = '1';
                fill.style.width  = '80%';
            }
        });
    });

    // Jam Realtime WIB
    function updateRealtimeClock() {
        const now = new Date();
        const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', timeZone: 'Asia/Jakarta' };
        const dateEl = document.getElementById('liveDate');
        if (dateEl) dateEl.innerText = now.toLocaleDateString('id-ID', dateOptions);

        const timeOptions = { hour: '2-digit', minute: '2-digit', second: '2-digit', timeZone: 'Asia/Jakarta', hour12: false };
        const timeString = now.toLocaleTimeString('en-GB', timeOptions);
        const timeEl = document.getElementById('liveTime');
        if (timeEl) timeEl.innerText = timeString + ' WIB';
    }

    // Status Bengkel Realtime (Hanya Berjalan Saat Tab Aktif)
    async function syncWorkshopStatusLive() {
        if (document.hidden || isSyncingWorkshopStatus) return;
        const indicator = document.getElementById('shopStatusIndicator');
        const text = document.getElementById('shopStatusText');
        if (!indicator || !text) return;

        isSyncingWorkshopStatus = true;
        try {
            const res = await fetch(@json($workshopStatusUrl), {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) return;
            const data = await res.json();
            const isOpen = Boolean(data.is_open ?? data.open ?? false);

            if (isOpen) {
                indicator.className = 'w-2.5 h-2.5 rounded-full bg-emerald-400 shadow-[0_0_8px_rgba(52,211,153,0.8)] animate-pulse';
                text.innerText = 'BUKA';
                text.className = 'text-xs font-black text-emerald-400';
            } else {
                indicator.className = 'w-2.5 h-2.5 rounded-full bg-red-500 shadow-[0_0_8px_rgba(239,68,68,0.8)] animate-pulse';
                text.innerText = 'TUTUP';
                text.className = 'text-xs font-black text-red-400';
            }
        } catch (e) {
            const hour = parseInt(new Date().toLocaleTimeString('en-GB', { hour: '2-digit', timeZone: 'Asia/Jakarta', hour12: false }), 10);
            const fallbackOpen = (hour >= 8 && hour < 17);
            indicator.className = fallbackOpen
                ? 'w-2.5 h-2.5 rounded-full bg-emerald-400 shadow-[0_0_8px_rgba(52,211,153,0.8)] animate-pulse'
                : 'w-2.5 h-2.5 rounded-full bg-red-500 shadow-[0_0_8px_rgba(239,68,68,0.8)] animate-pulse';
            text.innerText = fallbackOpen ? 'BUKA' : 'TUTUP';
            text.className = fallbackOpen ? 'text-xs font-black text-emerald-400' : 'text-xs font-black text-red-400';
        } finally {
            isSyncingWorkshopStatus = false;
        }
    }

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) syncWorkshopStatusLive();
    });

    setInterval(updateRealtimeClock, 1000);
    updateRealtimeClock();
    syncWorkshopStatusLive();
    setInterval(syncWorkshopStatusLive, 15000);
</script>
