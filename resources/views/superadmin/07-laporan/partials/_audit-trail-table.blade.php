<div class="lux-card rounded-2xl bg-white border border-slate-200/90 overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200/80 bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <div class="text-[10px] font-mono font-extrabold uppercase tracking-widest text-amber-400 flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                IMMUTABLE FORENSIC AUDIT TRAIL
            </div>
            <h2 class="font-hud text-lg font-bold tracking-wide mt-0.5">
                Rekam Jejak Perubahan & Override Sistem
            </h2>
        </div>

        @if (method_exists($auditLogs, 'total'))
            <div class="text-xs font-mono font-bold text-slate-300">
                Menampilkan {{ $auditLogs->firstItem() ?? 0 }}–{{ $auditLogs->lastItem() ?? 0 }} dari {{ $auditLogs->total() }} entri
            </div>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-100 text-slate-700 text-[10px] font-mono font-extrabold uppercase tracking-wider border-b border-slate-200">
                    <th class="py-3.5 px-4">Waktu (WIB)</th>
                    <th class="py-3.5 px-4">Risiko & Aksi</th>
                    <th class="py-3.5 px-4">Aktor Pelaksana</th>
                    <th class="py-3.5 px-4">Target & Referensi</th>
                    <th class="py-3.5 px-4">Alasan / Catatan Forensik</th>
                    <th class="py-3.5 px-4 text-right">Inspeksi Diff</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs bg-white">
                @forelse ($auditLogs as $log)
                    @php
                        $riskBadge = match ($log->risk_level) {
                            'CRITICAL' => 'bg-rose-600 text-white',
                            'WARNING'  => 'bg-amber-500 text-slate-950',
                            default    => 'bg-emerald-600 text-white',
                        };
                    @endphp
                    <tr class="odd:bg-white even:bg-slate-50/50 hover:bg-amber-50/40 transition">
                        {{-- Waktu & IP --}}
                        <td class="py-3.5 px-4 align-top font-mono">
                            <div class="font-bold text-slate-900 text-[11px]">
                                {{ optional($log->created_at)->timezone('Asia/Jakarta')->format('d M Y') }}
                            </div>
                            <div class="text-[11px] text-slate-600">
                                {{ optional($log->created_at)->timezone('Asia/Jakarta')->format('H:i:s') }} WIB
                            </div>
                            <div class="text-[9.5px] text-slate-400 mt-0.5">
                                IP: {{ $log->ip_address ?? '-' }}
                            </div>
                        </td>

                        {{-- Risiko & Aksi --}}
                        <td class="py-3.5 px-4 align-top">
                            <div class="flex flex-col items-start gap-1">
                                <span class="px-2 py-0.5 rounded font-mono text-[9px] font-black uppercase tracking-wider {{ $riskBadge }}">
                                    {{ $log->risk_level }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-md border font-mono text-[10.5px] font-extrabold {{ $log->action_badge_class }}">
                                    {{ $log->action }}
                                </span>
                            </div>
                        </td>

                        {{-- Aktor --}}
                        <td class="py-3.5 px-4 align-top">
                            <div class="font-bold text-slate-900">{{ $log->user->name ?? 'System / Otomatis' }}</div>
                            <div class="text-[10px] font-mono uppercase text-slate-500 mt-0.5">
                                {{ $log->user->role ?? 'SYSTEM' }}
                            </div>
                        </td>

                        {{-- Target & Referensi --}}
                        <td class="py-3.5 px-4 align-top font-mono">
                            <div class="font-black text-indigo-700 text-[11.5px]">
                                {{ $log->reference_code ?? '-' }}
                            </div>
                            <div class="text-[10.5px] text-slate-500 mt-0.5">
                                {{ $log->target_type ?? '-' }}{{ $log->target_id ? " #{$log->target_id}" : '' }}
                            </div>
                        </td>

                        {{-- Alasan --}}
                        <td class="py-3.5 px-4 align-top max-w-xs">
                            <p class="text-slate-700 font-medium leading-relaxed">
                                {{ $log->reason ?: 'Tidak ada catatan.' }}
                            </p>
                        </td>

                        {{-- Inspeksi Diff --}}
                        <td class="py-3.5 px-4 align-top text-right">
                            <button type="button"
                                    onclick="openAuditDiffModal({{ $log->id }})"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-amber-300 font-mono text-[10.5px] font-extrabold transition cursor-pointer">
                                Diff JSON ↗
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-500 font-semibold">
                            Belum ada jejak audit yang sesuai dengan filter periode saat ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if (method_exists($auditLogs, 'hasPages') && $auditLogs->hasPages())
        <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/70">
            {{ $auditLogs->links() }}
        </div>
    @endif
</div>
