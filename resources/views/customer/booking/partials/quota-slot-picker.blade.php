<form action="{{ route('customer.booking.store') }}" method="POST" class="space-y-6">
    @csrf
    <input type="hidden" name="kendaraan_id" value="{{ $kendaraan->id }}">
    <input type="hidden" name="layanan_id" value="{{ $layanan->id }}">

    {{-- 1. Pilih Tanggal Kedatangan --}}
    <div class="space-y-2">
        <div class="flex items-center justify-between">
            <label class="text-xs font-black uppercase tracking-wider text-slate-900">
                1. Pilih Tanggal Kedatangan <span class="text-red-500">*</span>
            </label>
            @if(!$isCuciOnly)
                <span class="font-mono text-[11px] font-bold px-2.5 py-0.5 {{ $quotaInfo['sisa'] > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                    KUOTA PIT: {{ $quotaInfo['sisa'] }} / {{ $quotaInfo['maksimal'] }} TERSEDIA
                </span>
            @else
                <span class="font-mono text-[11px] font-bold px-2.5 py-0.5 bg-cyan-100 text-cyan-800">
                    WASH BAY: TANPA BATAS KUOTA SERVIS
                </span>
            @endif
        </div>

        <input type="date"
               name="booking_date"
               value="{{ old('booking_date', $selectedDate) }}"
               min="{{ now()->toDateString() }}"
               onchange="window.location.href='{{ route('customer.booking.jadwal') }}?kendaraan_id={{ $kendaraan->id }}&layanan_id={{ $layanan->id }}&tanggal=' + this.value"
               required
               class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 focus:bg-white focus:border-blue-600 outline-none font-mono text-sm font-bold text-slate-900">
    </div>

    {{-- 2. Pilih Sesi Jam Kedatangan --}}
    <div class="space-y-2.5">
        <label class="block text-xs font-black uppercase tracking-wider text-slate-900">
            2. Pilih Estimasi Jam Kedatangan <span class="text-red-500">*</span>
        </label>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            @foreach($timeSlots as $idx => $slot)
                @php
                    $terisi = $bookedSlotsCount[$slot['jam']] ?? 0;
                    $isSelected = old('booking_time', $timeSlots[0]['jam']) === $slot['jam'];
                @endphp
                <button type="button"
                        onclick="selectTimeSlot('{{ $slot['jam'] }}', this)"
                        class="slot-btn text-left p-3.5 border-2 transition-all flex items-center justify-between hud-btn {{ $isSelected ? 'border-cyan-500 bg-slate-900 text-white' : 'border-slate-200 bg-slate-50 hover:border-slate-900 text-slate-900' }}">
                    <div>
                        <span class="font-mono text-sm font-black block">{{ $slot['jam'] }} WIB</span>
                        <span class="text-[11px] opacity-80">{{ $slot['label'] }}</span>
                    </div>
                    <span class="font-mono text-[10px] font-bold px-2 py-0.5 {{ $isSelected ? 'bg-cyan-400 text-slate-950' : 'bg-slate-200 text-slate-700' }}">
                        {{ $terisi }} ANTRE
                    </span>
                </button>
            @endforeach
        </div>

        <input type="hidden" name="booking_time" id="bookingTimeInput" value="{{ old('booking_time', $timeSlots[0]['jam']) }}" required>
    </div>

    {{-- 3. Catatan / Keluhan Unit (Masuk ke SPK Kasir & Mekanik) --}}
    <div class="space-y-2">
        <label class="block text-xs font-black uppercase tracking-wider text-slate-900">
            3. {{ $isCuciOnly ? 'Catatan Khusus Cuci (Opsional)' : 'Keluhan Kendaraan / Permintaan Tambahan (Masuk SPK Mekanik)' }}
        </label>
        <textarea name="complaint"
                  rows="3"
                  placeholder="{{ $isCuciOnly ? 'Contoh: Tolong bersihkan bagian kolong spakbor lebih detail...' : 'Contoh: Ganti oli mesin, cek bunyi kaki-kaki depan kanan saat jalan bergelombang...' }}"
                  class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 focus:bg-white focus:border-blue-600 outline-none text-xs font-semibold text-slate-900">{{ old('complaint') }}</textarea>
    </div>

    {{-- Tombol Konfirmasi Final --}}
    <div class="pt-3 border-t border-slate-200 flex justify-end">
        <button type="submit"
                {{ (!$isCuciOnly && $quotaInfo['sisa'] <= 0) ? 'disabled' : '' }}
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-7 py-4 bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-orange-500 hover:to-red-600 disabled:opacity-40 text-white text-xs font-black uppercase tracking-widest shadow-lg shadow-blue-600/25 hud-btn transition-all">
            <i data-lucide="check-circle-2" class="w-4 h-4"></i>
            <span>{{ $isCuciOnly ? 'Terbitkan Tiket Cuci Sekarang' : 'Konfirmasi & Kunci Jadwal Pit' }}</span>
        </button>
    </div>
</form>

@push('scripts')
<script>
    function selectTimeSlot(jam, activeBtn) {
        document.getElementById('bookingTimeInput').value = jam;
        document.querySelectorAll('.slot-btn').forEach(btn => {
            btn.className = 'slot-btn text-left p-3.5 border-2 border-slate-200 bg-slate-50 hover:border-slate-900 text-slate-900 transition-all flex items-center justify-between hud-btn';
            const badge = btn.querySelector('span:last-child');
            if (badge) badge.className = 'font-mono text-[10px] font-bold px-2 py-0.5 bg-slate-200 text-slate-700';
        });

        activeBtn.className = 'slot-btn text-left p-3.5 border-2 border-cyan-500 bg-slate-900 text-white transition-all flex items-center justify-between hud-btn';
        const activeBadge = activeBtn.querySelector('span:last-child');
        if (activeBadge) activeBadge.className = 'font-mono text-[10px] font-bold px-2 py-0.5 bg-cyan-400 text-slate-950';
    }
</script>
@endpush
