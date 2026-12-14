@extends('layouts.app')
@section('title', 'Monitor Operasional (Kanban)')

@section('content')
@php
    $listMenunggu   = $menunggu ?? collect();
    $listProses     = $proses ?? collect();
    $listKonfirmasi = $konfirmasi ?? collect();
    $listSelesai    = $selesai ?? collect();

    $totalUnitAktif = $listMenunggu->count() + $listProses->count() + $listKonfirmasi->count() + $listSelesai->count();
    $overdueCount   = $listKonfirmasi->filter(function ($b) {
        $first = ($b->pendingPartItems ?? collect())->first();
        return $first && $first->created_at && $first->created_at->diffInMinutes(now()) >= 3;
    })->count();
    $siapBayarTotal = $listSelesai->sum(function ($b) {
        return (int) ($b->total_price ?: ($b->approvedItems ?? collect())->sum('agreed_price'));
    });

    $quickPresets = \App\Support\WorkshopPresenter::quickPartPresets();
@endphp

@include('kasir.antrean.partials.hud-styles')

<div id="kanbanWorkspaceRoot" class="hud-arena hud-grid-pattern rounded-[2rem] p-4 sm:p-6 max-w-[1720px] mx-auto space-y-5 border border-slate-800/90 shadow-2xl text-slate-100">

    <div id="instantActionToast" class="hidden fixed bottom-6 right-6 z-50 bg-slate-950/95 backdrop-blur-xl text-white border border-cyan-400/50 px-5 py-3.5 rounded-2xl shadow-[0_0_30px_rgba(6,182,212,0.3)] items-center gap-3">
        <span id="instantToastBadge" class="w-8 h-8 rounded-xl bg-gradient-to-br from-cyan-400 to-emerald-400 text-slate-950 flex items-center justify-center font-black text-xs shadow-lg">⚡</span>
        <div>
            <p id="instantToastTitle" class="text-xs font-black uppercase tracking-widest text-cyan-400">TELEMETRY SYNCED</p>
            <p id="instantToastMsg" class="text-xs font-bold text-slate-100">Status unit diperbarui.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-emerald-950/90 text-emerald-100 border border-emerald-500/40 px-5 py-3.5 rounded-2xl flex items-center justify-between shadow-lg">
            <div class="flex items-center gap-3">
                <span class="w-7 h-7 rounded-lg bg-emerald-400 text-slate-950 flex items-center justify-center font-black text-xs">✓</span>
                <p class="text-sm font-extrabold">{{ session('success') }}</p>
            </div>
            <button type="button" data-no-loader="true" onclick="this.parentElement.remove()" class="text-emerald-300 hover:text-white font-bold text-sm cursor-pointer">✕</button>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-rose-950/90 text-rose-100 border border-rose-500/40 px-5 py-3.5 rounded-2xl flex items-center justify-between shadow-lg">
            <p class="text-sm font-extrabold">{{ session('error') }}</p>
            <button type="button" data-no-loader="true" onclick="this.parentElement.remove()" class="text-rose-300 hover:text-white font-bold text-sm cursor-pointer">✕</button>
        </div>
    @endif

    @include('kasir.antrean.partials.hud-header', [
        'totalUnitAktif' => $totalUnitAktif,
        'listProses'     => $listProses,
        'listKonfirmasi' => $listKonfirmasi,
        'listSelesai'    => $listSelesai,
        'overdueCount'   => $overdueCount,
        'siapBayarTotal' => $siapBayarTotal,
    ])

    <div id="kanbanColumnsGrid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 items-start">
        @include('kasir.antrean.partials.lane-waiting', ['listMenunggu' => $listMenunggu])
        @include('kasir.antrean.partials.lane-processing', ['listProses' => $listProses])
        @include('kasir.antrean.partials.lane-confirmation', ['listKonfirmasi' => $listKonfirmasi, 'quickPresets' => $quickPresets])
        @include('kasir.antrean.partials.lane-completed', ['listSelesai' => $listSelesai])
    </div>
</div>

@include('kasir.antrean.partials.part-escalation-modal')
@include('kasir.antrean.partials.alerts-and-guide-modals')
@include('kasir.antrean.partials.kanban-scripts')
@endsection
