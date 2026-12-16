<style>
    .ps5-grid {
        background-image:
            linear-gradient(to right, rgba(0, 255, 255, 0.05) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(0, 255, 255, 0.05) 1px, transparent 1px);
        background-size: 50px 50px;
        transform: perspective(500px) rotateX(60deg) translateY(-100px) translateZ(-200px);
        animation: grid-move 4s linear infinite;
    }

    @keyframes grid-move {
        0% { transform: perspective(500px) rotateX(60deg) translateY(0) translateZ(-200px); }
        100% { transform: perspective(500px) rotateX(60deg) translateY(50px) translateZ(-200px); }
    }

    @keyframes fly-up {
        0% { transform: translateY(100vh) scale(0.5); opacity: 1; }
        100% { transform: translateY(-20vh) scale(1.5); opacity: 0; }
    }

    .ember {
        position: absolute;
        bottom: -20px;
        background: radial-gradient(circle, #fff 0%, #f97316 40%, transparent 100%);
        border-radius: 50%;
        filter: blur(1px);
        animation: fly-up linear infinite;
    }

    @keyframes screen-shake {
        0%, 100% { transform: translate(0, 0); }
        25% { transform: translate(-2px, 1px); }
        50% { transform: translate(2px, -1px); }
        75% { transform: translate(-1px, -1px); }
    }
    .shake-effect { animation: screen-shake 0.25s ease-in-out; }

    @media (prefers-reduced-motion: reduce) {
        .ps5-grid, .ember, .shake-effect {
            animation: none !important;
        }
    }
</style>

<div id="splash-screen" style="display: none;" role="dialog" aria-modal="true" aria-label="Layar Pembuka Auto Barito Garage" class="fixed inset-0 z-[100] flex flex-col items-center justify-center cursor-pointer overflow-hidden transition-all duration-700 ease-in-out bg-[#02050a]" onclick="masukSistem(true)">

    {{-- Tombol Lewati Cepat (Ramah Lansia & Pengguna Terburu-buru) --}}
    <button type="button"
            onclick="event.stopPropagation(); masukSistem(true);"
            class="absolute top-5 right-5 z-30 min-h-[42px] px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-xs font-extrabold text-slate-200 tracking-wider uppercase backdrop-blur-md transition cursor-pointer">
        Lewati Intro (ESC) ✕
    </button>

    {{-- Latar Belakang & Efek Dimensi --}}
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_center,_var(--tw-gradient-stops))] from-[#0d1830] via-[#040812] to-black opacity-90 z-0"></div>

    {{-- Efek Lantai Grid 3D --}}
    <div class="absolute bottom-0 w-full h-[60%] ps5-grid opacity-40 z-0 border-t border-cyan-900/30 shadow-[0_-10px_30px_rgba(0,255,255,0.1)]"></div>

    {{-- Partikel Bara Api (Embers) --}}
    <div class="absolute inset-0 z-0 overflow-hidden pointer-events-none">
        <div class="ember w-2 h-2 left-[20%]" style="animation-duration: 3s; animation-delay: 0s;"></div>
        <div class="ember w-3 h-3 left-[40%]" style="animation-duration: 4s; animation-delay: 1.2s;"></div>
        <div class="ember w-1.5 h-1.5 left-[60%]" style="animation-duration: 2.5s; animation-delay: 0.5s;"></div>
        <div class="ember w-2 h-2 left-[80%]" style="animation-duration: 3.5s; animation-delay: 2s;"></div>
        <div class="ember w-4 h-4 left-[50%]" style="animation-duration: 5s; animation-delay: 0.8s;"></div>
    </div>

    {{-- Konten Utama (Logo & HUD) --}}
    <div class="relative z-10 text-center flex flex-col items-center w-full px-4 mt-[-3%]">

        {{-- Logo Bengkel --}}
        <div class="relative animate-[bounce_4s_ease-in-out_infinite] mb-6">
            <div class="absolute inset-0 bg-gradient-to-r from-cyan-600/40 via-blue-500/20 to-orange-600/40 rounded-full blur-[80px] animate-pulse"></div>
            <img src="{{ asset('images/Logo Bengkel.png') }}" alt="Auto Barito Garage" id="splash-logo" class="relative w-56 sm:w-64 md:w-[20rem] mx-auto drop-shadow-[0_0_40px_rgba(0,255,255,0.75)] transition-all duration-700 ease-in-out">
        </div>

        {{-- HUD Loading System --}}
        <div class="flex flex-col items-center justify-center min-h-[140px] w-full">

            {{-- Fase 1: Animasi Loading --}}
            <div id="loading-phase" class="flex flex-col items-center space-y-5 w-full transition-opacity duration-300">
                <div class="relative flex justify-center items-center">
                    <div class="absolute inset-0 w-16 h-16 bg-gradient-to-tr from-orange-600 via-red-500 to-yellow-500 rounded-full blur-xl animate-pulse"></div>
                    <div class="absolute w-16 h-16 border-2 border-dashed border-cyan-400/60 rounded-full animate-[spin_4s_linear_infinite_reverse]"></div>

                    <svg class="relative w-12 h-12 text-white animate-[spin_0.5s_linear_infinite] drop-shadow-[0_0_15px_rgba(255,255,255,1)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <circle cx="12" cy="12" r="10" />
                        <circle cx="12" cy="12" r="3" />
                        <line x1="12" y1="2" x2="12" y2="9" />
                        <line x1="12" y1="15" x2="12" y2="22" />
                        <line x1="2" y1="12" x2="9" y2="12" />
                        <line x1="15" y1="12" x2="22" y2="12" />
                        <line x1="4.93" y1="4.93" x2="9.88" y2="9.88" />
                        <line x1="14.12" y1="14.12" x2="19.07" y2="19.07" />
                        <line x1="4.93" y1="19.07" x2="9.88" y2="14.12" />
                        <line x1="14.12" y1="9.88" x2="19.07" y2="4.93" />
                    </svg>
                </div>

                <div class="flex flex-col items-center space-y-3 w-full max-w-md">
                    <div class="flex justify-between w-full px-2">
                        <p id="system-log" class="text-cyan-400 text-xs font-mono font-bold tracking-widest uppercase">
                            MENYIAPKAN SISTEM BENGKEL...
                        </p>
                        <p id="loading-text" class="text-orange-400 text-xs font-mono font-black tracking-widest">
                            0%
                        </p>
                    </div>

                    <div class="relative w-full h-2.5 bg-[#060b17] rounded-full overflow-hidden border border-cyan-900/50 shadow-[inset_0_0_10px_rgba(0,0,0,1)]">
                        <div id="progress-bar" class="h-full bg-gradient-to-r from-orange-600 via-red-500 to-cyan-400 w-0 transition-all duration-100 relative">
                            <div class="absolute right-0 top-0 bottom-0 w-4 bg-white blur-[2px] shadow-[0_0_15px_#fff]"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Fase 2: Tombol Masuk Jelas & Ramah Semua Kalangan --}}
            <div id="enter-phase" class="hidden flex-col items-center">
                <button type="button"
                        id="btnEnterPortalStart"
                        onclick="event.stopPropagation(); masukSistem(true);"
                        class="relative group cursor-pointer focus:outline-none focus:ring-4 focus:ring-cyan-400/50 rounded-xl">
                    <div class="absolute -inset-1 bg-gradient-to-r from-amber-500 via-cyan-500 to-blue-600 rounded-xl blur opacity-45 group-hover:opacity-90 transition duration-300"></div>
                    <div class="relative border border-cyan-300/70 bg-slate-900/90 backdrop-blur-xl px-8 sm:px-10 py-4 rounded-xl text-center shadow-2xl">
                        <p class="text-white text-sm sm:text-base font-black tracking-[0.2em] uppercase">
                            MASUK KE PORTAL • PRESS TO START
                        </p>
                        <p class="text-cyan-300 text-xs font-semibold mt-1">
                            Klik tombol ini atau tekan Enter untuk melanjutkan
                        </p>
                    </div>
                </button>
                <p class="text-slate-400 text-xs mt-4 tracking-[0.2em] font-mono uppercase font-semibold">
                    AUTO BARITO GARAGE • ALL SYSTEMS ONLINE
                </p>
            </div>
        </div>
    </div>

    <div id="flash-overlay" class="absolute inset-0 bg-white opacity-0 pointer-events-none transition-opacity duration-300 z-[110]"></div>
</div>

<script>
    let isLoaded = false;
    let isDismissed = false;
    let splashInterval = null;

    document.addEventListener('DOMContentLoaded', () => {
        const splash = document.getElementById('splash-screen');
        if (!splash) return;

        const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let alreadySeen = false;
        try {
            alreadySeen = sessionStorage.getItem('ab_portal_splash_seen') === '1';
        } catch (e) {}

        if (alreadySeen || prefersReduced) {
            splash.style.display = 'none';
            isLoaded = true;
            isDismissed = true;
            return;
        }

        splash.style.display = 'flex';

        const progressBar = document.getElementById('progress-bar');
        const loadingText = document.getElementById('loading-text');
        const systemLog = document.getElementById('system-log');
        const loadingPhase = document.getElementById('loading-phase');
        const enterPhase = document.getElementById('enter-phase');

        let progress = 0;

        splashInterval = setInterval(() => {
            if (progress < 60) {
                progress += Math.floor(Math.random() * 12) + 8;
                if (systemLog) systemLog.innerText = "CALIBRATING TURBOCHARGER...";
            } else if (progress < 90) {
                progress += Math.floor(Math.random() * 8) + 5;
                if (systemLog) {
                    systemLog.innerText = "ESTABLISHING SECURE CONNECTION...";
                    systemLog.classList.replace('text-cyan-400', 'text-amber-300');
                }
            } else {
                progress += Math.floor(Math.random() * 12) + 8;
                if (systemLog) systemLog.innerText = "SIAP DIGUNAKAN...";
            }

            if (progress >= 100) {
                progress = 100;
                clearInterval(splashInterval);
                isLoaded = true;

                if (loadingPhase) loadingPhase.style.opacity = '0';
                setTimeout(() => {
                    if (loadingPhase) loadingPhase.style.display = 'none';
                    if (enterPhase) {
                        enterPhase.classList.remove('hidden');
                        enterPhase.classList.add('flex');
                    }
                    document.getElementById('btnEnterPortalStart')?.focus();
                }, 220);
            }

            if (progressBar) progressBar.style.width = progress + '%';
            if (loadingText) loadingText.innerText = `${progress}%`;
        }, 55);
    });

    function masukSistem(forceSkip = false) {
        if (isDismissed) return;
        if (!isLoaded && !forceSkip) return;

        isDismissed = true;
        if (splashInterval) clearInterval(splashInterval);

        try {
            sessionStorage.setItem('ab_portal_splash_seen', '1');
        } catch (e) {}

        const splash = document.getElementById('splash-screen');
        const logo = document.getElementById('splash-logo');
        const flash = document.getElementById('flash-overlay');
        if (!splash) return;

        splash.classList.add('shake-effect');

        setTimeout(() => {
            if (flash) {
                flash.classList.remove('opacity-0');
                flash.classList.add('opacity-100');
            }
            if (logo) {
                logo.classList.add('scale-[3]', 'blur-2xl', 'opacity-0');
            }
        }, 100);

        setTimeout(() => {
            splash.classList.add('opacity-0');
            if (flash) {
                flash.classList.remove('opacity-100');
                flash.classList.add('opacity-0');
            }
        }, 280);

        setTimeout(() => {
            splash.style.display = 'none';
        }, 620);
    }

    document.addEventListener('keydown', (e) => {
        if (isDismissed) return;
        if (e.key === 'Escape' || e.key === 'Enter' || e.key === ' ') {
            const splash = document.getElementById('splash-screen');
            if (splash && splash.style.display !== 'none') {
                e.preventDefault();
                masukSistem(true);
            }
        }
    });
</script>
