@php
    $user = Auth::user();
    $nowWib = \Carbon\Carbon::now('Asia/Jakarta');
    $jamAwalWib = $nowWib->format('H:i:s');
    $tanggalAwalWib = $nowWib->translatedFormat('l, d F Y');
    $isOpenNow = ($nowWib->hour >= 8 && $nowWib->hour < 17);

    $totalUnitCount = isset($kendaraans)
        ? $kendaraans->count()
        : \App\Models\Kendaraan::where('user_id', $user->id)->count();

    $totalTiketAktif = isset($bookingAktif)
        ? $bookingAktif->count()
        : \App\Models\Booking::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'confirmed', 'processing', 'waiting_payment'])
            ->count();

    $totalServisSelesai = \App\Models\Booking::where('user_id', $user->id)
        ->whereIn('status', ['completed', 'paid', 'finished'])
        ->count();

    // Pemindaian otomatis logo resmi bengkel di folder public/
    $logoUrl = asset('logo.png');
    $publicBase = rtrim(str_replace('\\', '/', public_path()), '/');
    $searchDirs = ['', 'images', 'img', 'assets', 'uploads'];
    $allowedExt = ['png', 'jpg', 'jpeg', 'webp', 'svg'];

    foreach ($searchDirs as $dir) {
        $fullDir = $dir === '' ? public_path() : public_path($dir);
        if (!is_dir($fullDir)) {
            continue;
        }

        $files = @scandir($fullDir) ?: [];
        usort($files, function ($a, $b) {
            $aHasLogo = stripos($a, 'logo') !== false ? 0 : 1;
            $bHasLogo = stripos($b, 'logo') !== false ? 0 : 1;
            return $aHasLogo <=> $bHasLogo;
        });

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            $fullPath = $fullDir . DIRECTORY_SEPARATOR . $file;
            if (!is_file($fullPath)) {
                continue;
            }

            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (in_array($ext, $allowedExt, true)) {
                $normalizedFile = str_replace('\\', '/', $fullPath);
                $relativePath = ltrim(str_replace($publicBase, '', $normalizedFile), '/');
                $logoUrl = asset($relativePath);
                break 2;
            }
        }
    }
@endphp

<div class="showroom-carbon rounded-3xl border border-slate-800 shadow-2xl overflow-hidden relative">
    <!-- Garis Aksen Atas Emas-Cyan -->
    <div class="h-1.5 w-full luxury-gold-line"></div>

    <!-- Watermark Halus Logo Bengkel di Latar Belakang -->
    <img src="{{ $logoUrl }}"
         alt=""
         aria-hidden="true"
         class="pointer-events-none select-none hidden md:block absolute right-64 -bottom-10 w-64 h-64 object-contain opacity-[0.055] grayscale contrast-125">

    <div class="p-6 md:p-8 lg:p-9 text-white flex flex-col lg:flex-row lg:items-center justify-between gap-7 relative z-10">
        <!-- Kiri: Pedestal Emblem Resmi Besar & Identitas Pelanggan -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-5 md:gap-6">
            <!-- Luxury Emblem Showcase -->
            <div class="relative group shrink-0">
                <!-- Pendaran Cahaya Emas & Cyan di Belakang Logo -->
                <div class="absolute -inset-1.5 rounded-[26px] bg-gradient-to-br from-amber-400/45 via-cyan-400/25 to-emerald-400/35 blur-md opacity-85 group-hover:opacity-100 transition-opacity"></div>

                <div class="relative w-24 h-24 sm:w-28 sm:h-28 md:w-[116px] md:h-[116px] rounded-3xl p-1.5 flex items-center justify-center border-2 border-amber-300/80 shadow-[0_12px_32px_rgba(0,0,0,0.65)] overflow-hidden"
                     style="background: radial-gradient(circle at 50% 32%, #ffffff 0%, #f8fafc 66%, #cbd5e1 100%);">
                    <img src="{{ $logoUrl }}"
                         alt="Logo Resmi Auto Barito Garage"
                         class="w-full h-full object-contain drop-shadow-[0_3px_6px_rgba(15,23,42,0.22)] transition-transform duration-300 group-hover:scale-105"
                         style="filter: contrast(1.08) saturate(1.12);">
                </div>

                <!-- Label Emblem Resmi -->
                <div class="mt-2 text-center">
                    <span class="inline-block px-2 py-0.5 rounded-full bg-slate-950/90 border border-amber-400/40 font-mono text-[8.5px] font-black tracking-widest text-amber-300 uppercase">
                        OFFICIAL GARAGE
                    </span>
                </div>
            </div>

            <!-- Teks Sambutan & Telemetri -->
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-md bg-cyan-500/15 border border-cyan-400/40 text-cyan-300 font-mono text-[10px] font-black uppercase tracking-widest">
                        AUTO BARITO GARAGE • VIP PORTAL
                    </span>
                    <span id="customerLiveWibDate" class="text-xs font-semibold text-slate-300">
                        {{ $tanggalAwalWib }}
                    </span>
                </div>

                <h1 class="text-2xl sm:text-3xl lg:text-[32px] font-black tracking-tight leading-tight">
                    Selamat Datang, <span class="text-transparent bg-clip-text bg-gradient-to-r from-white via-cyan-200 to-amber-300">{{ $user->name }}</span>
                </h1>

                <p class="text-xs md:text-sm text-slate-300/90 max-w-xl leading-relaxed">
                    Kelola kendaraan Anda di Garasi Profil, jadwalkan servis berkala, dan pantau progres pengerjaan pit secara langsung.
                </p>

                <!-- Strip Statistik Ringkas -->
                <div class="pt-2 flex flex-wrap items-center gap-3 text-[11px] font-mono">
                    <div class="px-3 py-1 rounded-lg bg-white/[0.04] border border-white/10 flex items-center gap-1.5 text-slate-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-cyan-400"></span>
                        <span>UNIT GARASI: <strong class="text-white">{{ $totalUnitCount }}</strong></span>
                    </div>
                    <div class="px-3 py-1 rounded-lg bg-white/[0.04] border border-white/10 flex items-center gap-1.5 text-slate-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                        <span>TIKET AKTIF: <strong class="text-amber-300">{{ $totalTiketAktif }}</strong></span>
                    </div>
                    <div class="px-3 py-1 rounded-lg bg-white/[0.04] border border-white/10 flex items-center gap-1.5 text-slate-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        <span>SERVIS SELESAI: <strong class="text-emerald-300">{{ $totalServisSelesai }}</strong></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kanan: Jam Digital Live WIB (Jam : Menit : Detik) -->
        <div class="lg:w-72 rounded-2xl bg-slate-950/90 border border-slate-700/80 p-4 backdrop-blur-md shadow-xl shrink-0 space-y-2.5">
            <div class="flex items-center justify-between">
                <span class="font-mono text-[10px] font-black uppercase tracking-widest text-slate-400">
                    LIVE CLOCK (WIB)
                </span>
                <span id="customerPitStatusBadge" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-mono text-[9px] font-black uppercase {{ $isOpenNow ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/40' : 'bg-rose-500/20 text-rose-300 border border-rose-400/40' }}">
                    <span id="customerPitStatusDot" class="w-1.5 h-1.5 rounded-full {{ $isOpenNow ? 'bg-emerald-400 animate-ping' : 'bg-rose-400' }}"></span>
                    <span id="customerPitStatusLabel">{{ $isOpenNow ? 'PIT OPERASIONAL' : 'PIT TUTUP' }}</span>
                </span>
            </div>

            <div class="py-2.5 px-3 rounded-xl bg-slate-900 border border-cyan-500/35 flex items-baseline justify-center gap-1.5 shadow-inner">
                <span id="customerLiveWibClock" class="font-mono text-2xl md:text-[28px] font-black tracking-wider text-cyan-300 tabular-nums">
                    {{ $jamAwalWib }}
                </span>
                <span class="font-mono text-xs font-black text-amber-400">WIB</span>
            </div>

            <div class="flex items-center justify-between text-[11px] pt-1 border-t border-slate-800/80">
                <span class="text-slate-400 font-semibold">Jam Operasional</span>
                <span class="font-mono font-extrabold text-white">08:00 – 17:00 WIB</span>
            </div>
        </div>
    </div>
</div>
