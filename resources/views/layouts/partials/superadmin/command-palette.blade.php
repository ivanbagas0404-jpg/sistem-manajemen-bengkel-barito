<div id="saCommandPalette"
     role="dialog"
     aria-modal="true"
     aria-labelledby="saCmdPaletteTitle"
     onclick="if (event.target === this) closeCommandPalette()"
     class="fixed inset-0 z-50 hidden bg-slate-950/75 backdrop-blur-xs p-4 items-start justify-center pt-12 sm:pt-20">
    <div class="bg-white w-full max-w-2xl rounded-2xl border-2 border-amber-400/80 shadow-[0_25px_70px_-15px_rgba(0,0,0,0.65)] overflow-hidden">
        <div class="px-4 py-3.5 bg-gradient-to-r from-slate-950 via-slate-900 to-slate-950 text-white flex items-center justify-between border-b border-amber-500/30">
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded bg-amber-400 text-slate-950 font-mono text-[10px] font-black">OMNI COMMAND</span>
                <span id="saCmdPaletteTitle" class="text-xs font-bold text-slate-200">Pencarian Lintas Modul, Invoice, Plat Nomor & Pengguna</span>
            </div>
            <button type="button" onclick="closeCommandPalette()" class="min-w-[44px] min-h-[32px] text-slate-300 hover:text-white font-mono text-xs font-bold cursor-pointer">ESC ✕</button>
        </div>

        <div class="p-3 bg-slate-50 border-b border-slate-200 relative">
            <input id="saCmdSearchInput" type="text" autocomplete="off"
                   placeholder="Ketik modul (Kuota, Audit) atau cari langsung INV-..., ABG-..., AB 1234 XY, nama pelanggan..."
                   oninput="handleCommandPaletteInput(this.value)"
                   class="w-full px-4 py-3 rounded-xl bg-white border border-slate-300 text-xs sm:text-sm font-bold text-slate-900 focus:outline-none focus:border-amber-500 shadow-2xs">
        </div>

        <div class="max-h-96 overflow-y-auto divide-y divide-slate-100 text-xs">
            <div id="saCmdLiveSection" class="hidden">
                <div class="px-4 py-1.5 bg-amber-50 text-[10px] font-mono font-black uppercase tracking-wider text-amber-900 border-b border-amber-200/70">
                    Hasil Pencarian Data Real-Time
                </div>
                <div id="saCmdLiveResults" class="divide-y divide-slate-100"></div>
            </div>

            <div id="saCmdModuleList" class="divide-y divide-slate-100">
                <a href="{{ route('superadmin.dashboard') }}" data-cmd="01 dashboard ringkasan eksekutif kpi" class="sa-cmd-item sa-cmd-nav flex items-center justify-between px-4 py-3.5 hover:bg-amber-50 transition">
                    <div><span class="font-mono font-black text-blue-700 mr-2">01</span><span class="font-extrabold text-slate-900">Dashboard Eksekutif</span></div>
                    <span class="text-[11px] text-slate-500">Ringkasan KPI & Telemetry</span>
                </a>
                <a href="{{ route('superadmin.monitoring') }}" data-cmd="02 monitoring aktivitas pit wash spk sos jam buka tutup" class="sa-cmd-item sa-cmd-nav flex items-center justify-between px-4 py-3.5 hover:bg-amber-50 transition">
                    <div><span class="font-mono font-black text-blue-700 mr-2">02</span><span class="font-extrabold text-slate-900">Monitoring Aktivitas & S.O.S</span></div>
                    <span class="text-[11px] text-slate-500">Pit, Wash, S.O.S & Jam Operasi</span>
                </a>
                <a href="{{ route('superadmin.kuota') }}" data-cmd="03 kuota harian kapasitas pit slot libur" class="sa-cmd-item sa-cmd-nav flex items-center justify-between px-4 py-3.5 hover:bg-amber-50 transition">
                    <div><span class="font-mono font-black text-blue-700 mr-2">03</span><span class="font-extrabold text-slate-900">Kuota Harian & Jadwal Libur</span></div>
                    <span class="text-[11px] text-slate-500">Atur Slot & Hari Tutup</span>
                </a>
                <a href="{{ route('superadmin.pengguna') }}" data-cmd="04 data pengguna admin kasir pelanggan" class="sa-cmd-item sa-cmd-nav flex items-center justify-between px-4 py-3.5 hover:bg-amber-50 transition">
                    <div><span class="font-mono font-black text-blue-700 mr-2">04</span><span class="font-extrabold text-slate-900">Data Pengguna</span></div>
                    <span class="text-[11px] text-slate-500">Kelola Akun Kasir & Pelanggan</span>
                </a>
                <a href="{{ route('superadmin.kendaraan') }}" data-cmd="05 data kendaraan nopol mobil motor armada tipe" class="sa-cmd-item sa-cmd-nav flex items-center justify-between px-4 py-3.5 hover:bg-amber-50 transition">
                    <div><span class="font-mono font-black text-blue-700 mr-2">05</span><span class="font-extrabold text-slate-900">Data Kendaraan & Tipe</span></div>
                    <span class="text-[11px] text-slate-500">Master Unit, Roda & Riwayat Servis</span>
                </a>
                <a href="{{ route('superadmin.transaksi') }}" data-cmd="06 manajemen transaksi invoice audit lock unlock verifikasi" class="sa-cmd-item sa-cmd-nav flex items-center justify-between px-4 py-3.5 hover:bg-amber-50 transition">
                    <div><span class="font-mono font-black text-blue-700 mr-2">06</span><span class="font-extrabold text-slate-900">Manajemen Transaksi & Audit Lock</span></div>
                    <span class="text-[11px] text-slate-500">Verifikasi Bayar, Kunci & Koreksi</span>
                </a>
                <a href="{{ route('superadmin.laporan') }}" data-cmd="07 laporan audit omzet grafik log export" class="sa-cmd-item sa-cmd-nav flex items-center justify-between px-4 py-3.5 hover:bg-amber-50 transition">
                    <div><span class="font-mono font-black text-blue-700 mr-2">07</span><span class="font-extrabold text-slate-900">Laporan Pendapatan & Audit Log</span></div>
                    <span class="text-[11px] text-slate-500">Analitik & Jejak Aktivitas</span>
                </a>
                <a href="{{ route('kasir.dashboard') }}" target="_blank" data-cmd="kasir pos operasional lapangan supervisi" class="sa-cmd-item sa-cmd-nav flex items-center justify-between px-4 py-3.5 bg-amber-50/70 hover:bg-amber-100 transition">
                    <div><span class="font-mono font-black text-amber-700 mr-2">POS</span><span class="font-extrabold text-slate-900">Buka Konsol Kasir POS (Supervisi)</span></div>
                    <span class="text-[11px] font-bold text-amber-800">Buka Tab Baru ↗</span>
                </a>
            </div>
        </div>

        <div class="px-4 py-2 bg-slate-950 text-slate-300 font-mono text-[10px] flex items-center justify-between">
            <span>Ketik minimal 2 karakter untuk mencari transaksi, plat nomor, atau pengguna</span>
            <span class="text-amber-300">↑↓ Pilih • ↵ Buka • ESC Tutup</span>
        </div>
    </div>
</div>
