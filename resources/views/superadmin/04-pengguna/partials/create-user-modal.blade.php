<div id="createUserModal" class="fixed inset-0 z-50 hidden bg-slate-950/70 backdrop-blur-xs p-4 flex items-center justify-center overflow-y-auto"
     onclick="if (event.target === this) closeCreateUserModal()">
    <div class="bg-white w-full max-w-lg rounded-2xl border border-amber-300 shadow-2xl overflow-hidden my-auto">
        <div class="px-5 py-4 bg-slate-950 text-white flex items-center justify-between border-b border-amber-500/30">
            <div>
                <span class="text-[10px] font-mono font-extrabold text-amber-300 uppercase tracking-widest">NEW ACCOUNT PROVISIONING</span>
                <h3 class="font-hud text-lg font-bold text-white">Tambah Pengguna Baru</h3>
            </div>
            <button type="button" onclick="closeCreateUserModal()" class="text-slate-400 hover:text-white font-mono text-sm font-bold cursor-pointer">✕</button>
        </div>

        <form method="POST" action="{{ route('superadmin.pengguna.store') }}" class="p-5 space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-extrabold text-slate-800 mb-1">Nama Lengkap *</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Raka Pratama"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-amber-500">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block font-extrabold text-slate-800 mb-1">Email Login *</label>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@email.com"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-amber-500">
                </div>
                <div>
                    <label class="block font-extrabold text-slate-800 mb-1">Nomor WhatsApp / HP</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxxx"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono font-bold text-slate-900 focus:outline-none focus:border-amber-500">
                </div>
            </div>

            <div>
                <label class="block font-extrabold text-slate-800 mb-1">Peran Otoritas Sistem *</label>
                <select id="createUserRoleSelect" name="role" required onchange="updateRoleHint(this.value)"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-extrabold text-slate-900 bg-slate-50 focus:outline-none focus:border-amber-500">
                    <option value="kasir" {{ old('role') === 'kasir' ? 'selected' : '' }}>Kasir & Frontdesk (Konsol POS, Antrean & Validasi SPK)</option>
                    <option value="customer" {{ old('role') === 'customer' ? 'selected' : '' }}>Pelanggan Terdaftar (Portal Booking, Garasi & Tracking)</option>
                    <option value="superadmin" {{ old('role') === 'superadmin' ? 'selected' : '' }}>Super Admin / Owner (Akses Penuh Central Command)</option>
                </select>
                <p id="createRoleHintText" class="mt-1.5 text-[11px] font-semibold text-blue-700 bg-blue-50 px-3 py-1.5 rounded-lg border border-blue-200">
                    Hak akses: Mengelola Walk-In, Check-In SPK, Kanban Antrean Mekanik, dan Pembayaran Kasir POS.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block font-extrabold text-slate-800 mb-1">Kata Sandi *</label>
                    <input id="createPwdInput" type="password" name="password" required minlength="6" placeholder="Min. 6 karakter"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-amber-500">
                </div>
                <div>
                    <label class="block font-extrabold text-slate-800 mb-1">Ulangi Kata Sandi *</label>
                    <input id="createPwdConfirmInput" type="password" name="password_confirmation" required minlength="6" placeholder="Konfirmasi sandi"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-amber-500">
                </div>
            </div>

            <div class="flex items-center justify-between">
                <button type="button" onclick="generateRandomPassword('createPwdInput', 'createPwdConfirmInput')"
                        class="text-[11px] font-extrabold text-amber-700 hover:text-amber-900 underline cursor-pointer">
                    Buat Sandi Acak Aman
                </button>
                <span id="createPwdPreviewBadge" class="hidden font-mono text-[11px] font-bold text-slate-700 bg-slate-100 px-2 py-0.5 rounded"></span>
            </div>

            <label class="flex items-center gap-2.5 p-3 rounded-xl bg-emerald-50 border border-emerald-200 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 accent-emerald-600">
                <span class="font-bold text-emerald-900">Aktifkan akses login segera setelah akun dibuat</span>
            </label>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-200">
                <button type="button" onclick="closeCreateUserModal()"
                        class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-extrabold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-slate-950 hover:bg-slate-800 text-amber-300 font-extrabold shadow-md cursor-pointer">
                    Simpan Akun Baru
                </button>
            </div>
        </form>
    </div>
</div>
