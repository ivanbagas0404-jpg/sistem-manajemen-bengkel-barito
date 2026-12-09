<!-- Styling CSS Level Game Engine -->
<style>
    /* Latar Belakang Hologram Grid */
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

    /* Partikel Bara Api (Embers) */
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

    /* Getaran Layar saat diklik (Screen Shake) */
    @keyframes screen-shake {
        0%, 100% { transform: translate(0, 0); }
        20% { transform: translate(-3px, 2px); }
        40% { transform: translate(3px, -2px); }
        60% { transform: translate(-3px, -2px); }
        80% { transform: translate(3px, 2px); }
    }
    .shake-effect { animation: screen-shake 0.3s ease-in-out; }
</style>

<div id="splash-screen" class="fixed inset-0 z-[100] flex flex-col items-center justify-center cursor-pointer overflow-hidden transition-all duration-700 ease-in-out bg-[#02050a]" onclick="masukSistem()">

    <!-- Latar Belakang & Efek Dimensi -->
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_center,_var(--tw-gradient-stops))] from-[#0d1830] via-[#040812] to-black opacity-90 z-0"></div>

    <!-- Efek Lantai Grid 3D -->
    <div class="absolute bottom-0 w-full h-[60%] ps5-grid opacity-40 z-0 border-t border-cyan-900/30 shadow-[0_-10px_30px_rgba(0,255,255,0.1)]"></div>

    <!-- Generator Bara Api (Embers) -->
    <div class="absolute inset-0 z-0 overflow-hidden pointer-events-none">
        <div class="ember w-2 h-2 left-[20%]" style="animation-duration: 3s; animation-delay: 0s;"></div>
        <div class="ember w-3 h-3 left-[40%]" style="animation-duration: 4s; animation-delay: 1.2s;"></div>
        <div class="ember w-1.5 h-1.5 left-[60%]" style="animation-duration: 2.5s; animation-delay: 0.5s;"></div>
        <div class="ember w-2 h-2 left-[80%]" style="animation-duration: 3.5s; animation-delay: 2s;"></div>
        <div class="ember w-4 h-4 left-[50%]" style="animation-duration: 5s; animation-delay: 0.8s;"></div>
    </div>

    <!-- Konten Utama (Logo & HUD) -->
    <div class="relative z-10 text-center flex flex-col items-center w-full px-4 mt-[-5%]">

        <!-- Logo Bengkel (Super Glow & Hover-Float) -->
        <div class="relative animate-[bounce_4s_ease-in-out_infinite] mb-6">
            <div class="absolute inset-0 bg-gradient-to-r from-cyan-600/40 via-blue-500/20 to-orange-600/40 rounded-full blur-[80px] animate-pulse"></div>
            <img src="{{ asset('images/Logo Bengkel.png') }}" alt="Auto Barito Garage" id="splash-logo" class="relative w-64 md:w-[22rem] mx-auto drop-shadow-[0_0_40px_rgba(0,255,255,0.8)] transition-all duration-700 ease-in-out">
        </div>

        <!-- HUD Loading System -->
        <div class="flex flex-col items-center justify-center min-h-[140px] w-full">

            <!-- Fase 1: Animasi Loading -->
            <div id="loading-phase" class="flex flex-col items-center space-y-5 w-full transition-opacity duration-300">

                <!-- Turbin Multi-Layer -->
                <div class="relative flex justify-center items-center">
                    <!-- Glow Api -->
                    <div class="absolute inset-0 w-16 h-16 bg-gradient-to-tr from-orange-600 via-red-500 to-yellow-500 rounded-full blur-xl animate-pulse"></div>

                    <!-- Cincin Luar (Berputar ke kiri) -->
                    <div class="absolute w-16 h-16 border-2 border-dashed border-cyan-400/60 rounded-full animate-[spin_4s_linear_infinite_reverse]"></div>

                    <!-- SVG Turbin (Berputar ke kanan dengan sangat cepat) -->
                    <svg class="relative w-12 h-12 text-white animate-[spin_0.4s_linear_infinite] drop-shadow-[0_0_15px_rgba(255,255,255,1)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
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

                <!-- Progress Bar & Data Log -->
                <div class="flex flex-col items-center space-y-3 w-full max-w-md">
                    <div class="flex justify-between w-full px-2">
                        <!-- Teks Dinamis Sistem -->
                        <p id="system-log" class="text-cyan-400 text-[10px] md:text-xs font-mono font-bold tracking-widest drop-shadow-[0_0_5px_rgba(0,255,255,0.8)] uppercase">
                            INITIALIZING ENGINE...
                        </p>
                        <!-- Persentase Angka -->
                        <p id="loading-text" class="text-orange-400 text-[10px] md:text-xs font-mono font-black tracking-widest drop-shadow-[0_0_8px_rgba(255,165,0,0.8)]">
                            0%
                        </p>
                    </div>

                    <!-- Track Bar Cyberpunk -->
                    <div class="relative w-full h-2 bg-[#060b17] rounded-full overflow-hidden border border-cyan-900/50 shadow-[inset_0_0_10px_rgba(0,0,0,1)]">
                        <div id="progress-bar" class="h-full bg-gradient-to-r from-orange-600 via-red-500 to-cyan-400 w-0 transition-all duration-100 relative">
                            <!-- Cahaya Laser di ujung progress -->
                            <div class="absolute right-0 top-0 bottom-0 w-4 bg-white blur-[2px] shadow-[0_0_15px_#fff]"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Fase 2: Tombol Masuk (Glassmorphism Game Menu) -->
            <div id="enter-phase" class="hidden flex-col items-center">
                <div class="relative group cursor-pointer animate-[pulse_2s_ease-in-out_infinite]">
                    <!-- Border glow di belakang tombol -->
                    <div class="absolute -inset-1 bg-gradient-to-r from-cyan-600 to-blue-600 rounded-lg blur opacity-25 group-hover:opacity-75 transition duration-500"></div>

                    <!-- Tombol Aktual -->
                    <div class="relative border border-cyan-400/50 bg-slate-900/60 backdrop-blur-xl px-10 py-3 rounded-lg text-center shadow-2xl">
                        <p class="text-transparent bg-clip-text bg-gradient-to-r from-cyan-200 to-cyan-400 text-sm md:text-base font-black tracking-[0.4em] uppercase drop-shadow-[0_0_15px_rgba(0,255,255,1)]">
                            PRESS TO START
                        </p>
                    </div>
                </div>
                <p class="text-slate-500 text-[10px] mt-5 tracking-[0.3em] font-mono uppercase font-semibold">ALL SYSTEMS ONLINE • SERVER CONNECTED</p>
            </div>

        </div>
    </div>

    <!-- Kilatan Putih (Warp Transition Overlay) -->
    <div id="flash-overlay" class="absolute inset-0 bg-white opacity-0 pointer-events-none transition-opacity duration-300 z-[110]"></div>
</div>

<script>
    let isLoaded = false;

    document.addEventListener('DOMContentLoaded', () => {
        const progressBar = document.getElementById('progress-bar');
        const loadingText = document.getElementById('loading-text');
        const systemLog = document.getElementById('system-log');
        const loadingPhase = document.getElementById('loading-phase');
        const enterPhase = document.getElementById('enter-phase');

        let progress = 0;

        // Logika Pacing (Mengatur Ritme Waktu ~2.5 hingga 3 Detik)
        const loadingInterval = setInterval(() => {

            // Ritme: Cepat di awal, lambat di tengah (seolah rendering), tembak di akhir
            if (progress < 60) {
                progress += Math.floor(Math.random() * 8) + 2; // Naik 2-10%
                systemLog.innerText = "CALIBRATING TURBOCHARGER...";
            } else if (progress < 90) {
                progress += Math.floor(Math.random() * 3) + 1; // Naik 1-4% (melambat)
                systemLog.innerText = "ESTABLISHING SECURE CONNECTION...";
                systemLog.classList.replace('text-cyan-400', 'text-yellow-400');
            } else {
                progress += Math.floor(Math.random() * 10) + 5; // Naik drastis ke 100%
                systemLog.innerText = "FINALIZING MODULES...";
            }

            if (progress >= 100) {
                progress = 100;
                clearInterval(loadingInterval);
                isLoaded = true;

                // Transisi dari Loading ke Tombol Start
                loadingPhase.style.opacity = '0';
                setTimeout(() => {
                    loadingPhase.style.display = 'none';
                    enterPhase.classList.remove('hidden');
                    enterPhase.classList.add('flex');
                }, 300);
            }

            progressBar.style.width = progress + '%';
            loadingText.innerText = `${progress}%`;
        }, 60); // Refresh rate 60ms (Mulus)
    });

    function masukSistem() {
        if (!isLoaded) return;

        const splash = document.getElementById('splash-screen');
        const logo = document.getElementById('splash-logo');
        const flash = document.getElementById('flash-overlay');

        // 1. Efek Getaran Kamera (Screen Shake)
        splash.classList.add('shake-effect');

        // 2. Warp Speed (Logo melesat menembus layar)
        setTimeout(() => {
            flash.classList.remove('opacity-0');
            flash.classList.add('opacity-100');

            logo.classList.add('scale-[5]', 'blur-3xl', 'opacity-0'); // Ekstrem Zoom In
        }, 150);

        // 3. Tarik Cahaya Putih (Reveal Form Login)
        setTimeout(() => {
            splash.classList.add('opacity-0');
            flash.classList.remove('opacity-100');
            flash.classList.add('opacity-0');
        }, 400);

        // 4. Hancurkan elemen
        setTimeout(() => {
            splash.style.display = 'none';
        }, 900);
    }
</script>
