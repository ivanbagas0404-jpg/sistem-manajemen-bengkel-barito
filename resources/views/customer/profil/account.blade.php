@extends('layouts.customer')

@section('title', 'Profil & Data Registrasi')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    {{-- Header Banner --}}
    <div class="bg-gradient-to-r from-[#0F172A] via-slate-800 to-blue-950 rounded-2xl p-6 sm:p-8 text-white shadow-lg relative overflow-hidden">
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-blue-600 text-white font-black text-2xl flex items-center justify-center shadow-lg ring-4 ring-white/10 shrink-0">
                    {{ $user->initials }}
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        <span class="px-2.5 py-0.5 rounded-md bg-blue-500/20 border border-blue-400/30 text-blue-200 font-mono text-xs font-bold">
                            {{ $user->member_code }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-md bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-xs font-bold">
                            {{ $user->role_badge_label }}
                        </span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">{{ $user->name }}</h1>
                    <p class="text-xs sm:text-sm text-slate-300 mt-0.5">
                        Terdaftar sejak {{ $user->created_at?->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="px-4 py-2.5 rounded-xl bg-white/10 border border-white/10 text-center">
                    <span class="block text-lg font-extrabold">{{ $totalKendaraan }}</span>
                    <span class="block text-[11px] text-slate-300">Unit Garasi</span>
                </div>
                <div class="px-4 py-2.5 rounded-xl bg-white/10 border border-white/10 text-center">
                    <span class="block text-lg font-extrabold">{{ $totalBooking }}</span>
                    <span class="block text-[11px] text-slate-300">Total Servis</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Alert Sukses / Error --}}
    @if (session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold flex items-center gap-3">
            <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            <p class="font-bold mb-1">Periksa kembali data yang Anda masukkan:</p>
            <ul class="list-disc list-inside text-xs space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        {{-- Kolom Kiri: Data Hasil Registrasi Pelanggan --}}
        <div class="lg:col-span-5 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                            <i data-lucide="file-badge" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900">Data Registrasi Akun</h2>
                            <p class="text-[11px] text-slate-500">Data identitas yang tersimpan di sistem</p>
                        </div>
                    </div>
                </div>

                <div class="p-5 space-y-4 text-sm">
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Nama Pembalap / Pelanggan</span>
                        <span class="block text-base font-extrabold text-slate-900 mt-0.5">{{ $user->name }}</span>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Transmisi / No. Telp (WhatsApp)</span>
                        <span class="block text-sm font-mono font-bold text-slate-900 mt-0.5">
                            {{ $user->phone ?: 'Belum diisi' }}
                        </span>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Alamat Email Terdaftar</span>
                        <span class="block text-sm font-semibold text-slate-900 mt-0.5 break-all">{{ $user->email }}</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">ID Member</span>
                            <span class="block text-xs font-mono font-extrabold text-blue-600 mt-0.5">{{ $user->member_code }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Terakhir Diubah</span>
                            <span class="block text-xs font-semibold text-slate-700 mt-0.5">
                                {{ $user->updated_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Form Ubah Nama & Data Profil + Ganti Password --}}
        <div class="lg:col-span-7 space-y-6">

            {{-- Form Ubah Nama & Kontak --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                        <i data-lucide="pencil-line" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">Ubah Nama & Identitas Pelanggan</h2>
                        <p class="text-[11px] text-slate-500">Perubahan nama akan langsung tampil pada dashboard, navbar, dan tiket booking</p>
                    </div>
                </div>

                <form action="{{ route('customer.profil.update') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="name" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Nama Lengkap / Nama Tampilan <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name', $user->name) }}"
                            required
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 focus:outline-none transition"
                        >
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="phone" class="block text-xs font-bold text-slate-700 mb-1.5">
                                No. Telepon / WhatsApp <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="phone"
                                name="phone"
                                value="{{ old('phone', $user->phone) }}"
                                placeholder="081234567890"
                                required
                                class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-mono font-semibold text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 focus:outline-none transition"
                            >
                        </div>

                        <div>
                            <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Alamat Email <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="{{ old('email', $user->email) }}"
                                required
                                class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 focus:outline-none transition"
                            >
                        </div>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-3">
                        <a href="{{ route('customer.dashboard') }}"
                           class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition">
                            Kembali ke Dashboard
                        </a>
                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#0F172A] hover:bg-blue-600 text-white text-xs font-extrabold tracking-wide transition shadow-sm cursor-pointer"
                        >
                            <i data-lucide="save" class="w-4 h-4"></i>
                            <span>Simpan Perubahan Profil</span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Form Ubah Kata Sandi (Opsional) --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center">
                        <i data-lucide="shield-check" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">Keamanan Kata Sandi</h2>
                        <p class="text-[11px] text-slate-500">Perbarui kata sandi akun secara berkala untuk menjaga keamanan</p>
                    </div>
                </div>

                <form action="{{ route('customer.profil.password') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Kata Sandi Saat Ini
                        </label>
                        <input
                            type="password"
                            id="current_password"
                            name="current_password"
                            required
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 focus:outline-none transition"
                        >
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Kata Sandi Baru (Min. 6 Karakter)
                            </label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                required
                                class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 focus:outline-none transition"
                            >
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Ulangi Kata Sandi Baru
                            </label>
                            <input
                                type="password"
                                id="password_confirmation"
                                name="password_confirmation"
                                required
                                class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 focus:outline-none transition"
                            >
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition cursor-pointer"
                        >
                            <i data-lucide="key-round" class="w-4 h-4"></i>
                            <span>Perbarui Kata Sandi</span>
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>
@endsection
