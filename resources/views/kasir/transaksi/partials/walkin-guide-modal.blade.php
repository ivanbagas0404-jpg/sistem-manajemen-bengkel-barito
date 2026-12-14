<!-- MODAL PANDUAN WALK-IN CONCIERGE -->
<div id="walkinTutorialModal"
     onclick="if(event.target === this) closeWalkinTutorial()"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-[#050B14]/90 backdrop-blur-md p-4 transition-all duration-300">
    <div class="bg-[#0A0F1C] rounded-2xl max-w-2xl w-full overflow-hidden shadow-[0_0_50px_rgba(245,158,11,0.18)] border border-slate-700 relative">
        <div class="p-6 border-b border-slate-800 flex items-center justify-between bg-slate-900/70">
            <div>
                <span class="text-xs font-black text-amber-300 uppercase tracking-widest block mb-0.5">CONCIERGE WALK-IN GUIDE</span>
                <h3 class="text-base md:text-lg font-black text-white tracking-wide">Cara Membantu Pelanggan Walk-In di Meja Kasir</h3>
            </div>
            <button type="button" onclick="closeWalkinTutorial()" class="min-w-[44px] min-h-[44px] rounded-xl bg-slate-800 border border-slate-600 text-slate-200 hover:text-white flex items-center justify-center font-bold cursor-pointer">✕</button>
        </div>

        <div class="p-6 space-y-3.5">
            <div class="bg-slate-900/90 border border-slate-700 rounded-xl p-4">
                <h4 class="text-sm font-black text-amber-300">1. Ketik Plat Nomor (Otomatis Deteksi Pelanggan Lama)</h4>
                <p class="text-xs md:text-sm text-slate-200 mt-1 leading-relaxed">Jika pelanggan (misal Bapak/Ibu lansia) pernah datang sebelumnya, sistem langsung memunculkan tombol <strong>"Isi Otomatis Data Unit"</strong> sehingga merek, model, tahun, warna, dan nama pemilik langsung terisi.</p>
            </div>
            <div class="bg-slate-900/90 border border-slate-700 rounded-xl p-4">
                <h4 class="text-sm font-black text-amber-300">2. Pilih Kategori Roda & Spesifikasi Unit</h4>
                <p class="text-xs md:text-sm text-slate-200 mt-1 leading-relaxed">Pilih <strong>Roda Empat (Mobil)</strong> atau <strong>Roda Dua (Motor)</strong>. Untuk Motor, sistem otomatis mengunci layanan ke <strong>Cuci Kendaraan</strong> sesuai SOP Auto Barito Garage.</p>
            </div>
            <div class="bg-slate-900/90 border border-slate-700 rounded-xl p-4">
                <h4 class="text-sm font-black text-amber-300">3. Pantau Sisa Kuota Servis & Kombo Live</h4>
                <p class="text-xs md:text-sm text-slate-200 mt-1 leading-relaxed">Kartu <strong>Servis</strong> dan <strong>Kombo</strong> menampilkan sisa slot yang ditetapkan Super Admin (otomatis terkunci jika 0), sedangkan <strong>Cuci Kendaraan</strong> terbuka tanpa batas selama bengkel buka. Isi nama pelanggan, catat keluhan, lalu klik <strong>Daftarkan ke Antrean</strong>.</p>
            </div>
        </div>

        <div class="p-5 border-t border-slate-800 flex justify-end">
            <button type="button" onclick="closeWalkinTutorial()" class="min-h-[44px] px-8 py-3 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs md:text-sm font-black uppercase tracking-wider cursor-pointer">
                Mengerti, Mulai Bantu Pelanggan!
            </button>
        </div>
    </div>
</div>
