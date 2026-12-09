<div id="resetPasswordModal" class="fixed inset-0 z-50 hidden bg-slate-950/70 backdrop-blur-xs p-4 flex items-center justify-center"
     onclick="if (event.target === this) closeResetPasswordModal()">
    <div class="bg-white w-full max-w-md rounded-2xl border border-amber-300 shadow-2xl overflow-hidden">
        <div class="px-5 py-4 bg-slate-950 text-white flex items-center justify-between border-b border-amber-500/30">
            <div>
                <span id="resetPwdTargetCode" class="text-[10px] font-mono font-extrabold text-amber-300 uppercase">SECURITY OVERRIDE</span>
                <h3 id="resetPwdTargetName" class="font-hud text-base font-bold text-white">Reset Kata Sandi</h3>
            </div>
            <button type="button" onclick="closeResetPasswordModal()" class="text-slate-400 hover:text-white font-mono text-sm font-bold cursor-pointer">✕</button>
        </div>

        <form id="resetPasswordForm" method="POST" action="" class="p-5 space-y-4 text-xs">
            @csrf
            @method('PATCH')

            <div>
                <label class="block font-extrabold text-slate-800 mb-1">Kata Sandi Baru *</label>
                <input id="resetPwdInput" type="password" name="new_password" required minlength="6" placeholder="Minimal 6 karakter"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-amber-500">
            </div>

            <div>
                <label class="block font-extrabold text-slate-800 mb-1">Konfirmasi Kata Sandi Baru *</label>
                <input id="resetPwdConfirmInput" type="password" name="new_password_confirmation" required minlength="6" placeholder="Ketik ulang kata sandi baru"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-amber-500">
            </div>

            <div class="flex items-center justify-between">
                <button type="button" onclick="generateRandomPassword('resetPwdInput', 'resetPwdConfirmInput', 'resetPwdPreviewBadge')"
                        class="text-[11px] font-extrabold text-amber-700 hover:text-amber-900 underline cursor-pointer">
                    Generate Sandi Baru Otomatis
                </button>
                <span id="resetPwdPreviewBadge" class="hidden font-mono text-[11px] font-bold text-slate-700 bg-slate-100 px-2 py-0.5 rounded"></span>
            </div>

            <div>
                <label class="block font-extrabold text-slate-800 mb-1">Alasan Reset Sandi</label>
                <input type="text" name="reason" placeholder="Contoh: Pengguna lupa kata sandi login"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:border-amber-500">
            </div>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-200">
                <button type="button" onclick="closeResetPasswordModal()"
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-extrabold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold cursor-pointer">
                    Terapkan Sandi Baru
                </button>
            </div>
        </form>
    </div>
</div>
