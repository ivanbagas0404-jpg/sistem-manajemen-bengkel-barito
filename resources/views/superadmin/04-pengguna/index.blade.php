@extends('layouts.superadmin')

@section('title', '04. Data Pengguna')

@section('content')
    @include('superadmin.04-pengguna.partials.validation-alerts')
    @include('superadmin.04-pengguna.partials.header-kpi')
    @include('superadmin.04-pengguna.partials.filter-toolbar')
    @include('superadmin.04-pengguna.partials.user-table')

    @include('superadmin.04-pengguna.partials.create-user-modal')
    @include('superadmin.04-pengguna.partials.edit-user-drawer')
    @include('superadmin.04-pengguna.partials.reset-password-modal')
    @include('superadmin.04-pengguna.partials.user-dossier-modal')
@endsection

@push('scripts')
<script>
    const ROLE_HINTS = {
        kasir: 'Hak akses: Mengelola Walk-In, Check-In SPK, Kanban Antrean Mekanik, dan Pembayaran Kasir POS.',
        customer: 'Hak akses: Mengelola Garasi Kendaraan VIP, Booking Online, Tracking Servis, dan Unggah Bukti Bayar.',
        superadmin: 'PERINGATAN: Memberikan kendali penuh ke seluruh 7 modul Central Command dan Audit Keuangan.'
    };

    function updateRoleHint(role) {
        const el = document.getElementById('createRoleHintText');
        if (!el) return;
        el.textContent = ROLE_HINTS[role] || ROLE_HINTS.customer;
        el.className = role === 'superadmin'
            ? 'mt-1.5 text-[11px] font-bold text-amber-900 bg-amber-50 px-3 py-1.5 rounded-lg border border-amber-300'
            : 'mt-1.5 text-[11px] font-semibold text-blue-700 bg-blue-50 px-3 py-1.5 rounded-lg border border-blue-200';
    }

    function generateRandomPassword(inputId, confirmId, badgeId = 'createPwdPreviewBadge') {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        let pwd = 'ABG-';
        for (let i = 0; i < 6; i++) {
            pwd += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        const inp = document.getElementById(inputId);
        const cfm = document.getElementById(confirmId);
        const badge = document.getElementById(badgeId);
        if (inp) { inp.value = pwd; inp.type = 'text'; }
        if (cfm) { cfm.value = pwd; cfm.type = 'text'; }
        if (badge) {
            badge.textContent = `Sandi: ${pwd}`;
            badge.classList.remove('hidden');
        }
    }

    function openCreateUserModal() {
        document.getElementById('createUserModal')?.classList.remove('hidden');
    }
    function closeCreateUserModal() {
        document.getElementById('createUserModal')?.classList.add('hidden');
    }

    function openEditUserDrawer(user) {
        const form = document.getElementById('editUserForm');
        if (!form || !user) return;
        form.action = `{{ url('/superadmin/pengguna') }}/${user.id}`;
        document.getElementById('editUserCodeBadge').textContent = user.code;
        document.getElementById('editUserName').value = user.name || '';
        document.getElementById('editUserEmail').value = user.email || '';
        document.getElementById('editUserPhone').value = user.phone || '';
        document.getElementById('editUserRole').value = user.role || 'customer';
        document.getElementById('editUserActive').checked = Boolean(user.is_active);
        document.getElementById('editUserDrawer')?.classList.remove('hidden');
    }
    function closeEditUserDrawer() {
        document.getElementById('editUserDrawer')?.classList.add('hidden');
    }

    function openResetPasswordModal(id, name, code) {
        const form = document.getElementById('resetPasswordForm');
        if (!form) return;
        form.action = `{{ url('/superadmin/pengguna') }}/${id}/reset-password`;
        document.getElementById('resetPwdTargetCode').textContent = code;
        document.getElementById('resetPwdTargetName').textContent = `Reset Sandi: ${name}`;
        document.getElementById('resetPasswordModal')?.classList.remove('hidden');
    }
    function closeResetPasswordModal() {
        document.getElementById('resetPasswordModal')?.classList.add('hidden');
    }

    async function openUserDossierModal(id) {
        const modal = document.getElementById('userDossierModal');
        const body = document.getElementById('dosBody');
        modal?.classList.remove('hidden');
        body.innerHTML = '<div class="text-center py-8 text-slate-500 font-bold">Mengambil data intelijen pengguna...</div>';

        try {
            const res = await fetch(`{{ url('/superadmin/pengguna') }}/${id}/dossier`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            const u = data.user;

            document.getElementById('dosAvatar').textContent = u.initials || 'AB';
            document.getElementById('dosMemberCode').textContent = `${u.member_code} • ${u.role_label}`;
            document.getElementById('dosName').textContent = u.name;
            document.getElementById('dosMeta').textContent = `${u.email} • HP: ${u.phone} • Bergabung: ${u.joined_at}`;

            const waAction = u.wa_url
                ? `<a href="${u.wa_url}" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-[11px] transition">Chat WhatsApp →</a>`
                : '';

            const vehHtml = (data.vehicles && data.vehicles.length)
                ? data.vehicles.map(v => `
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                        <div>
                            <span class="px-2 py-0.5 rounded bg-slate-950 text-white font-mono font-black text-[11px]">${v.plate_number}</span>
                            <span class="font-extrabold text-slate-900 ml-2">${v.title}</span>
                            ${v.is_primary ? '<span class="ml-1.5 px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 font-mono text-[9px] font-bold">PRIMARY</span>' : ''}
                        </div>
                        <span class="font-mono text-[10px] font-bold text-blue-700 shrink-0">${v.roda} • ${v.tipe}</span>
                    </div>
                `).join('')
                : '<div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-400 italic">Belum ada unit kendaraan terdaftar pada akun ini.</div>';

            const bkHtml = (data.bookings && data.bookings.length)
                ? data.bookings.map(b => `
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                        <div>
                            <span class="font-mono font-black text-blue-700">${b.kode}</span>
                            <span class="text-slate-600 ml-2">${b.tanggal} • Plat <b>${b.plate}</b></span>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="font-mono font-extrabold text-slate-900">${b.nominal_fmt}</span>
                            <span class="ml-1.5 px-1.5 py-0.5 rounded bg-slate-900 text-amber-300 font-mono text-[9px]">${b.status}</span>
                        </div>
                    </div>
                `).join('')
                : '<div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-400 italic">Belum ada riwayat SPK / transaksi.</div>';

            body.innerHTML = `
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200">
                        <div class="text-[10px] font-mono font-extrabold text-amber-800">LIFETIME SPEND (LTV)</div>
                        <div class="font-hud text-lg font-bold text-amber-950 mt-0.5">${u.ltv_fmt}</div>
                        <div class="text-[10px] text-amber-700 font-semibold">${u.total_spk} Total SPK</div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-[10px] font-mono font-extrabold text-slate-500">LOGIN TERAKHIR</div>
                        <div class="font-mono text-xs font-extrabold text-slate-900 mt-1">${u.last_login}</div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-[10px] font-mono font-extrabold text-slate-500">STATUS AKSES</div>
                        <div class="font-mono text-xs font-extrabold ${u.is_active ? 'text-emerald-700' : 'text-rose-700'} mt-1">${u.is_active ? 'AKTIF / NORMAL' : 'SUSPENDED'}</div>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] font-mono font-extrabold text-slate-500 uppercase">ARMADA TERDAFTAR (${data.vehicles.length})</span>
                        <div class="flex items-center gap-2">
                            ${waAction}
                            <a href="{{ route('superadmin.kendaraan') }}?search=${encodeURIComponent(u.name)}"
                               class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-amber-300 font-extrabold text-[11px] transition">
                                Kelola Unit →
                            </a>
                        </div>
                    </div>
                    <div class="space-y-1.5">${vehHtml}</div>
                </div>

                <div>
                    <div class="text-[10px] font-mono font-extrabold text-slate-500 uppercase mb-2">RIWAYAT SPK TERBARU</div>
                    <div class="space-y-1.5">${bkHtml}</div>
                </div>
            `;
        } catch (e) {
            body.innerHTML = '<div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 font-bold">Gagal memuat profil dossier pengguna.</div>';
        }
    }
    function closeUserDossierModal() {
        document.getElementById('userDossierModal')?.classList.add('hidden');
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeCreateUserModal();
            closeEditUserDrawer();
            closeResetPasswordModal();
            closeUserDossierModal();
        }
    });
</script>
@endpush
