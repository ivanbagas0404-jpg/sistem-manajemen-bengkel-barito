<div class="lux-card rounded-2xl border border-slate-200/80 overflow-hidden mt-5">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-950 text-slate-200 text-[10px] font-mono uppercase tracking-wider border-b border-amber-500/30">
                    <th class="py-3.5 px-4">ID & Identitas Pengguna</th>
                    <th class="py-3.5 px-4">Peran Otoritas</th>
                    <th class="py-3.5 px-4">Kontak Langsung</th>
                    <th class="py-3.5 px-4 text-center">Aset & Riwayat</th>
                    <th class="py-3.5 px-4 text-center">Status & Login</th>
                    <th class="py-3.5 px-4 text-right">Kendali SuperAdmin</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                @forelse ($users as $u)
                    @php
                        $isActiveUser = !$hasIsActive || (bool) $u->is_active;
                        $roleBadgeClass = match (true) {
                            $u->isSuperAdmin() => 'bg-amber-100 text-amber-950 border-amber-300',
                            $u->isKasir()      => 'bg-blue-100 text-blue-950 border-blue-300',
                            default            => 'bg-emerald-100 text-emerald-950 border-emerald-300',
                        };
                        $avatarRingClass = match (true) {
                            $u->isSuperAdmin() => 'border-amber-400 text-amber-300',
                            $u->isKasir()      => 'border-blue-400 text-blue-300',
                            default            => 'border-emerald-400 text-emerald-300',
                        };
                        $normalizedRole = $u->isSuperAdmin() ? 'superadmin' : ($u->isKasir() ? 'kasir' : 'customer');
                        $userPayload = [
                            'id'        => $u->id,
                            'code'      => $u->member_code,
                            'name'      => $u->name,
                            'email'     => $u->email,
                            'phone'     => $u->phone ?? '',
                            'role'      => $normalizedRole,
                            'is_active' => $isActiveUser,
                        ];
                    @endphp
                    <tr class="hover:bg-amber-50/40 transition {{ !$isActiveUser ? 'bg-rose-50/40' : '' }}">
                        {{-- Identitas --}}
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-slate-950 font-hud font-bold text-xs flex items-center justify-center shrink-0 border-2 {{ $avatarRingClass }} shadow-2xs">
                                    {{ $u->initials }}
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-mono text-[10px] font-black text-blue-700 bg-blue-50 px-1.5 py-0.5 rounded border border-blue-200">
                                            {{ $u->member_code }}
                                        </span>
                                        <span class="font-extrabold text-slate-900 truncate">{{ $u->name }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 truncate mt-0.5">{{ $u->email }}</div>
                                </div>
                            </div>
                        </td>

                        {{-- Peran --}}
                        <td class="py-3.5 px-4">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg border text-[10px] font-mono font-extrabold {{ $roleBadgeClass }}">
                                {{ $u->role_badge_label }}
                            </span>
                        </td>

                        {{-- Kontak WhatsApp --}}
                        <td class="py-3.5 px-4 font-mono text-[11px]">
                            @if (!empty($u->phone))
                                @php
                                    $waNum = preg_replace('/[^0-9]/', '', $u->phone);
                                    if (str_starts_with($waNum, '0')) {
                                        $waNum = '62' . substr($waNum, 1);
                                    }
                                @endphp
                                <a href="https://wa.me/{{ $waNum }}" target="_blank" rel="noopener"
                                   title="Buka chat WhatsApp langsung"
                                   class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold transition">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>{{ $u->phone }}</span>
                                </a>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>

                        {{-- Aset & Aktivitas --}}
                        <td class="py-3.5 px-4 text-center">
                            <div class="inline-flex items-center gap-1.5 text-[10px] font-mono font-bold">
                                <a href="{{ route('superadmin.kendaraan', ['search' => $u->name]) }}"
                                   title="Lihat kendaraan milik {{ $u->name }} di Modul 05"
                                   class="px-2 py-0.5 rounded bg-slate-100 hover:bg-amber-100 text-slate-800 border border-slate-200 transition">
                                    {{ $u->kendaraans_count }} Unit
                                </a>
                                <button type="button" onclick="openUserDossierModal({{ $u->id }})"
                                        title="Buka Dossier 360°"
                                        class="px-2 py-0.5 rounded bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 transition cursor-pointer">
                                    {{ $u->bookings_count }} SPK
                                </button>
                            </div>
                        </td>

                        {{-- Status & Login Terakhir --}}
                        <td class="py-3.5 px-4 text-center">
                            <div class="inline-flex flex-col items-center">
                                @if ($isActiveUser)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-300 text-[10px] font-mono font-extrabold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        AKTIF
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 border border-rose-300 text-[10px] font-mono font-extrabold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                        SUSPENDED
                                    </span>
                                @endif
                                @if ($hasLastLogin)
                                    <span class="text-[9.5px] font-mono text-slate-400 mt-1">
                                        {{ $u->last_login_at ? 'Login: ' . $u->last_login_at->diffForHumans() : 'Belum login' }}
                                    </span>
                                @endif
                            </div>
                        </td>

                        {{-- Kendali SuperAdmin (Grouped Pill Controls) --}}
                        <td class="py-3.5 px-4 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button"
                                        onclick="openUserDossierModal({{ $u->id }})"
                                        class="px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-extrabold shadow-2xs transition cursor-pointer">
                                    Dossier 360°
                                </button>

                                <button type="button"
                                        onclick='openEditUserDrawer(@json($userPayload))'
                                        class="px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-amber-300 text-[11px] font-bold transition cursor-pointer">
                                    Edit
                                </button>

                                <button type="button"
                                        onclick='openResetPasswordModal({{ $u->id }}, @json($u->name), @json($u->member_code))'
                                        class="px-2.5 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 text-[11px] font-bold transition cursor-pointer">
                                    Sandi
                                </button>

                                @if ($hasIsActive && auth('superadmin')->id() !== $u->id)
                                    <form method="POST" action="{{ route('superadmin.pengguna.toggle_status', $u->id) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                onclick="return confirm('Ubah status akses login untuk {{ addslashes($u->name) }}?')"
                                                class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold border transition cursor-pointer
                                                {{ $isActiveUser
                                                    ? 'bg-rose-50 hover:bg-rose-100 text-rose-700 border-rose-200'
                                                    : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200' }}">
                                            {{ $isActiveUser ? 'Suspend' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @endif

                                @if (auth('superadmin')->id() !== $u->id && $u->bookings_count === 0 && $u->transaksis_count === 0)
                                    <form method="POST" action="{{ route('superadmin.pengguna.destroy', $u->id) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                onclick="return confirm('Hapus permanen akun {{ addslashes($u->name) }}?')"
                                                class="px-2 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-bold transition cursor-pointer"
                                                title="Hapus Akun Permanen">
                                            ✕
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-500 text-xs font-bold">
                            Tidak ada data pengguna yang sesuai dengan filter pencarian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($users->hasPages())
        <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">
            {{ $users->links() }}
        </div>
    @endif
</div>
