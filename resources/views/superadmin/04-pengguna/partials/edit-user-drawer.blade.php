<div id="editUserDrawer" class="fixed inset-0 z-50 hidden bg-slate-950/65 backdrop-blur-xs flex justify-end"
     onclick="if (event.target === this) closeEditUserDrawer()">
    <div class="bg-white w-full max-w-md h-full shadow-2xl border-l border-amber-300 flex flex-col overflow-y-auto">
        <div class="px-5 py-4 bg-slate-950 text-white flex items-center justify-between border-b border-amber-500/30">
            <div>
                <span id="editUserCodeBadge" class="text-[10px] font-mono font-extrabold text-amber-300 uppercase tracking-widest">#ABG-0000</span>
                <h3 class="font-hud text-lg font-bold text-white">Edit Profil & Otoritas</h3>
            </div>
            <button type="button" onclick="closeEditUserDrawer()" class="text-slate-400 hover:text-white font-mono text-sm font-bold cursor-pointer">✕</button>
        </div>

        <form id="editUserForm" method="POST" action="" class="p-5 space-y-4 text-xs flex-1">
            @csrf
            @method('PUT')

            <div>
                <label class="block font-extrabold text-slate-800 mb-1">Nama Lengkap *</label>
                <input id="editUserName" type="text" name="name" required
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-amber-500">
            </div>

            <div>
                <label class="block font-extrabold text-slate-800 mb-1">Email Login *</label>
                <input id="editUserEmail" type="email" name="email" required
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-amber-500">
            </div>

            <div>
                <label class="block font-extrabold text-slate-800 mb-1">Nomor WhatsApp / HP</label>
                <input id="editUserPhone" type="text" name="phone"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono font-bold text-slate-900 focus:outline-none focus:border-amber-500">
            </div>

            <div>
                <label class="block font-extrabold text-slate-800 mb-1">Peran Otoritas *</label>
                <select id="editUserRole" name="role" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-extrabold text-slate-900 bg-slate-50 focus:outline-none focus:border-amber-500">
                    <option value="customer">Pelanggan Terdaftar</option>
                    <option value="kasir">Kasir & Frontdesk</option>
                    <option value="superadmin">Super Admin / Owner</option>
                </select>
            </div>

            <label class="flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                <input id="editUserActive" type="checkbox" name="is_active" value="1" class="w-4 h-4 accent-emerald-600">
                <span class="font-bold text-slate-800">Status Akun Aktif (Izinkan Login)</span>
            </label>

            <div>
                <label class="block font-extrabold text-slate-800 mb-1">Catatan Audit Perubahan (Opsional)</label>
                <input type="text" name="reason" placeholder="Contoh: Promosi staf menjadi Kasir POS"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:border-amber-500">
            </div>

            <div class="pt-3 flex items-center justify-end gap-2 border-t border-slate-200">
                <button type="button" onclick="closeEditUserDrawer()"
                        class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-extrabold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-amber-400 to-yellow-500 text-slate-950 font-extrabold shadow-md cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
