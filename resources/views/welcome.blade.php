<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Auto Barito Garage • Japanese & Performance Automotive Command Center</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <style>
        body {
            background-color: #050811;
            color: #F8FAFC;
        }
        .abg-hero-bg {
            background:
                radial-gradient(circle at 18% 12%, rgba(6, 182, 212, 0.22), transparent 42%),
                radial-gradient(circle at 82% 18%, rgba(245, 158, 11, 0.16), transparent 38%),
                linear-gradient(180deg, #050811 0%, #0B1120 55%, #050811 100%);
        }
        .abg-grid {
            background-image:
                linear-gradient(to right, rgba(148, 163, 184, 0.06) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(148, 163, 184, 0.06) 1px, transparent 1px);
            background-size: 36px 36px;
        }
        .abg-glass {
            background: linear-gradient(155deg, rgba(15, 23, 42, 0.88) 0%, rgba(9, 14, 28, 0.96) 100%);
            backdrop-filter: blur(16px);
        }
    </style>
</head>
<body class="abg-hero-bg abg-grid min-h-screen flex flex-col justify-between antialiased selection:bg-cyan-400 selection:text-slate-950">

    <header class="sticky top-0 z-40 border-b border-slate-800/80 bg-slate-950/85 backdrop-blur-xl">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-cyan-400 via-sky-500 to-amber-400 p-[2px] shadow-[0_0_25px_rgba(6,182,212,0.35)]">
                    <div class="w-full h-full rounded-[14px] bg-slate-950 flex items-center justify-center font-mono font-black text-base text-cyan-300 tracking-tighter">
                        ABG
                    </div>
                </div>
                <div>
                    <p class="text-base sm:text-lg font-black tracking-tight text-white leading-none">AUTO BARITO GARAGE</p>
                    <p class="text-xs font-mono font-bold text-cyan-400 tracking-widest uppercase mt-1">JAPANESE & PERFORMANCE SPECIALIST</p>
                </div>
            </div>

            <nav class="flex items-center gap-3">
                <span id="liveWorkshopBadge" class="hidden sm:inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 text-xs font-black uppercase tracking-wider">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                    PIT-LANE AKTIF
                </span>

                @if(Auth::guard('superadmin')->check())
                    <a href="{{ route('superadmin.dashboard') }}" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-amber-400 to-orange-400 hover:from-amber-300 hover:to-orange-300 text-slate-950 text-xs sm:text-sm font-black uppercase tracking-wider shadow-lg transition-all">
                        Command Center SuperAdmin →
                    </a>
                @elseif(Auth::guard('kasir')->check())
                    <a href="{{ route('kasir.dashboard') }}" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-400 to-emerald-400 hover:from-cyan-300 hover:to-emerald-300 text-slate-950 text-xs sm:text-sm font-black uppercase tracking-wider shadow-lg transition-all">
                        Pit-Wall Kasir →
                    </a>
                @elseif(Auth::guard('customer')->check())
                    <a href="{{ route('customer.dashboard') }}" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-400 to-sky-400 hover:from-cyan-300 hover:to-sky-300 text-slate-950 text-xs sm:text-sm font-black uppercase tracking-wider shadow-lg transition-all">
                        Garasi Saya →
                    </a>
                @else
                    <a href="{{ route('login') }}" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-400 to-emerald-400 hover:from-cyan-300 hover:to-emerald-300 text-slate-950 text-xs sm:text-sm font-black uppercase tracking-wider shadow-[0_0_25px_rgba(6,182,212,0.35)] transition-all">
                        Masuk Garasi Digital →
                    </a>
                @endif
            </nav>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16 space-y-14">
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-7 space-y-6">
                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-cyan-500/15 border border-cyan-400/35 text-cyan-300 text-xs font-black uppercase tracking-widest">
                    <span>⚡</span> TELEMETRY-GRADE WORKSHOP MANAGEMENT
                </div>

                <h1 class="text-3xl sm:text-5xl font-black tracking-tight text-white leading-[1.12]">
                    Presisi Mekanik Jepang.<br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-cyan-300 via-sky-400 to-amber-300">
                        Transparansi Pit-Wall Real-Time.
                    </span>
                </h1>

                <p class="text-base sm:text-lg text-slate-200 leading-relaxed max-w-2xl">
                    Pantau progres unit kendaraan Anda di setiap tahap pengerjaan, setujui temuan sparepart langsung dari ponsel tanpa biaya tersembunyi, dan simpan arsip riwayat servis digital per nomor polisi.
                </p>

                <div class="flex flex-wrap items-center gap-3.5 pt-2">
                    <a href="{{ route('login') }}" class="px-6 py-3.5 rounded-2xl bg-gradient-to-r from-cyan-400 to-emerald-400 hover:from-cyan-300 hover:to-emerald-300 text-slate-950 text-sm font-black uppercase tracking-wider shadow-[0_0_30px_rgba(6,182,212,0.35)] transition-all">
                        Booking Slot Servis / Login
                    </a>
                    <a href="#keunggulan-sistem" class="px-6 py-3.5 rounded-2xl bg-slate-900 hover:bg-slate-800 text-slate-100 border border-slate-700 text-sm font-extrabold transition-all">
                        Lihat Standar Pit-Lane ↓
                    </a>
                </div>

                <div class="grid grid-cols-3 gap-4 pt-4 border-t border-slate-800/90">
                    <div>
                        <p class="text-xl sm:text-2xl font-black text-cyan-300 font-mono">100%</p>
                        <p class="text-xs sm:text-sm font-bold text-slate-300">Persetujuan Part Transparan</p>
                    </div>
                    <div>
                        <p class="text-xl sm:text-2xl font-black text-amber-300 font-mono">REAL-TIME</p>
                        <p class="text-xs sm:text-sm font-bold text-slate-300">Status Pit & Antrean Cuci</p>
                    </div>
                    <div>
                        <p class="text-xl sm:text-2xl font-black text-emerald-300 font-mono">DIGITAL</p>
                        <p class="text-xs sm:text-sm font-bold text-slate-300">Rekam Jejak Servis Unit</p>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-5">
                <div class="abg-glass rounded-3xl border border-cyan-500/35 p-6 shadow-2xl space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-4">
                        <div>
                            <p class="text-xs font-mono font-black text-cyan-400 uppercase tracking-widest">LIVE PIT TELEMETRY</p>
                            <h2 class="text-lg font-black text-white mt-0.5">Alur Kerja Transparan 4 Tahap</h2>
                        </div>
                        <span class="px-3 py-1 rounded-xl bg-slate-900 border border-slate-700 font-mono text-xs font-black text-amber-300">
                            JL. IMOGIRI TIMUR
                        </span>
                    </div>

                    <div class="space-y-3">
                        <div class="p-3.5 rounded-2xl bg-slate-950/90 border border-slate-800 flex items-start gap-3.5">
                            <span class="w-8 h-8 rounded-xl bg-slate-800 text-slate-100 font-mono font-black text-xs flex items-center justify-center shrink-0">01</span>
                            <div>
                                <p class="text-sm font-black text-white">Check-In & Inspeksi Fisik SPK</p>
                                <p class="text-xs sm:text-sm text-slate-300 mt-0.5">Pencatatan keluhan, kondisi kendaraan, dan penguncian kuota pit.</p>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-2xl bg-cyan-950/35 border border-cyan-500/35 flex items-start gap-3.5">
                            <span class="w-8 h-8 rounded-xl bg-cyan-400 text-slate-950 font-mono font-black text-xs flex items-center justify-center shrink-0">02</span>
                            <div>
                                <p class="text-sm font-black text-cyan-300">Eksekusi Mekanik di Bay Pit</p>
                                <p class="text-xs sm:text-sm text-slate-200 mt-0.5">Pengerjaan presisi oleh spesialis mobil Jepang & perawatan berkala.</p>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-2xl bg-amber-950/35 border border-amber-500/35 flex items-start gap-3.5">
                            <span class="w-8 h-8 rounded-xl bg-amber-400 text-slate-950 font-mono font-black text-xs flex items-center justify-center shrink-0">03</span>
                            <div>
                                <p class="text-sm font-black text-amber-300">Konfirmasi Sparepart 1-Klik</p>
                                <p class="text-xs sm:text-sm text-slate-200 mt-0.5">Temuan komponen darurat/opsional dikirim langsung beserta estimasi harga.</p>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-2xl bg-emerald-950/35 border border-emerald-500/35 flex items-start gap-3.5">
                            <span class="w-8 h-8 rounded-xl bg-emerald-400 text-slate-950 font-mono font-black text-xs flex items-center justify-center shrink-0">04</span>
                            <div>
                                <p class="text-sm font-black text-emerald-300">Quality Control & Kasir Digital</p>
                                <p class="text-xs sm:text-sm text-slate-200 mt-0.5">Notifikasi selesai otomatis via WhatsApp dan rincian nota transparan.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="keunggulan-sistem" class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="abg-glass rounded-3xl border border-slate-800 p-6 space-y-2.5">
                <span class="inline-flex w-10 h-10 rounded-2xl bg-cyan-500/20 border border-cyan-400/30 text-cyan-300 items-center justify-center font-black">01</span>
                <h3 class="text-base font-black text-white">Garasi Digital Pelanggan & Komunitas</h3>
                <p class="text-sm text-slate-300 leading-relaxed">Simpan beberapa unit kendaraan dalam satu akun lengkap dengan spesifikasi mesin, rekomendasi oli, serta riwayat servis terverifikasi.</p>
            </div>

            <div class="abg-glass rounded-3xl border border-slate-800 p-6 space-y-2.5">
                <span class="inline-flex w-10 h-10 rounded-2xl bg-amber-500/20 border border-amber-400/30 text-amber-300 items-center justify-center font-black">02</span>
                <h3 class="text-base font-black text-white">Kontrol Kuota Pit Anti-Antre Sia-Sia</h3>
                <p class="text-sm text-slate-300 leading-relaxed">Sistem kuota harian otomatis memastikan kapasitas pit selalu terukur sehingga kendaraan tidak menumpuk tanpa kepastian waktu.</p>
            </div>

            <div class="abg-glass rounded-3xl border border-slate-800 p-6 space-y-2.5">
                <span class="inline-flex w-10 h-10 rounded-2xl bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 items-center justify-center font-black">03</span>
                <h3 class="text-base font-black text-white">Dukungan Servis, Kombo & Cuci Express</h3>
                <p class="text-sm text-slate-300 leading-relaxed">Layanan lengkap mulai dari perawatan berkala, diagnosa kaki-kaki & mesin, hingga paket cuci cepat dalam satu ekosistem terpadu.</p>
            </div>
        </section>
    </main>

    <footer class="border-t border-slate-800/80 bg-slate-950/90 py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs sm:text-sm text-slate-300">
            <p class="font-bold text-white">Auto Barito Garage • Jl. Imogiri Tim., Nglebeng, Tamanan, Banguntapan, Bantul, DIY</p>
            <p class="font-mono text-xs text-slate-400">ABG ENTERPRISE WORKSHOP SYSTEM</p>
        </div>
    </footer>

</body>
</html>
