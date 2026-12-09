@php
    $user = Auth::user();
    $waText = rawurlencode("Halo Admin Auto Barito Garage, saya {$user->name} ingin berkonsultasi mengenai layanan bengkel.");
@endphp

<div class="bg-white rounded-3xl p-5 md:p-6 border border-slate-200 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <div class="flex items-start sm:items-center gap-4">
        <div class="w-11 h-11 rounded-2xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center shrink-0 font-black text-base">
            ?
        </div>
        <div>
            <h3 class="text-sm md:text-base font-black text-slate-900">
                Baru Pertama Kali Menggunakan Portal Ini?
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">
                Pelajari 3 langkah singkat cara mendaftarkan kendaraan hingga memantau progres servis.
            </p>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <button type="button" onclick="openPortalGuideModal()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-extrabold transition-all cursor-pointer">
            Lihat Panduan
        </button>
        <a href="https://wa.me/6282110744982?text={{ $waText }}"
           target="_blank"
           class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold transition-all flex items-center gap-2 shadow-sm">
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824z"/></svg>
            Hubungi WhatsApp
        </a>
    </div>
</div>

<!-- MODAL PANDUAN 3 LANGKAH -->
<div id="portalGuideModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/85 backdrop-blur-md p-4">
    <div class="bg-[#0A0F1C] rounded-3xl max-w-xl w-full border border-slate-800 text-white shadow-2xl overflow-hidden">
        <div class="h-1 w-full luxury-gold-line"></div>
        <div class="p-6 border-b border-slate-800 flex items-center justify-between">
            <div>
                <span class="font-mono text-[10px] font-black uppercase tracking-widest text-cyan-400">QUICK ONBOARDING</span>
                <h3 class="text-lg font-black mt-0.5">3 Langkah Servis di Auto Barito Garage</h3>
            </div>
            <button type="button" onclick="closePortalGuideModal()" class="w-8 h-8 rounded-lg bg-slate-800 text-slate-400 hover:text-white flex items-center justify-center cursor-pointer">✕</button>
        </div>

        <div class="p-6 space-y-4">
            <div class="p-4 rounded-2xl bg-slate-900/90 border border-slate-800 flex gap-3.5">
                <span class="w-8 h-8 rounded-xl bg-cyan-500/20 border border-cyan-400/40 text-cyan-300 font-mono font-black text-sm flex items-center justify-center shrink-0">1</span>
                <div>
                    <h4 class="text-sm font-extrabold text-white">Daftarkan Unit di Garasi Profil</h4>
                    <p class="text-xs text-slate-400 mt-1 leading-relaxed">Masukkan plat nomor, merek, dan tipe kendaraan Anda agar sistem otomatis menyesuaikan paket layanan yang tersedia.</p>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-900/90 border border-slate-800 flex gap-3.5">
                <span class="w-8 h-8 rounded-xl bg-amber-500/20 border border-amber-400/40 text-amber-300 font-mono font-black text-sm flex items-center justify-center shrink-0">2</span>
                <div>
                    <h4 class="text-sm font-extrabold text-white">Pilih Layanan & Jadwal Kedatangan (WIB)</h4>
                    <p class="text-xs text-slate-400 mt-1 leading-relaxed">Tentukan paket servis, cuci hidrolik, atau combo pada jam operasional 08:00 – 17:00 WIB untuk mendapatkan E-Ticket VIP Pit Pass.</p>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-900/90 border border-slate-800 flex gap-3.5">
                <span class="w-8 h-8 rounded-xl bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 font-mono font-black text-sm flex items-center justify-center shrink-0">3</span>
                <div>
                    <h4 class="text-sm font-extrabold text-white">Scan QR E-Ticket di Meja Kasir</h4>
                    <p class="text-xs text-slate-400 mt-1 leading-relaxed">Tunjukkan QR Code E-Ticket saat tiba di bengkel. Setelah transaksi selesai, Struk Digital otomatis tersimpan di menu Riwayat.</p>
                </div>
            </div>
        </div>

        <div class="p-5 border-t border-slate-800 flex justify-end">
            <button type="button" onclick="closePortalGuideModal()" class="px-6 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 font-black text-xs uppercase tracking-wider cursor-pointer">
                Mengerti & Tutup
            </button>
        </div>
    </div>
</div>
