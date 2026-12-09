@php
    $firstUnit = $showroomFleet[0] ?? [
        'id' => null,
        'plate_number' => 'BG 1356 HH',
        'title' => 'TOYOTA Fortuner 2.8 VRZ / GR Sport',
        'roda' => 4,
        'body_type' => 'SUV',
        'chassis_code' => 'GUN156',
        'engine_code' => '1GD-FTV 2.8L VNT Turbo Diesel',
        'transmission' => 'Automatic',
        'oil_spec' => '5W-30 ACEA C3 (7.5–8.0 Liter)',
        'color' => 'Putih Solid (Super White)',
        'velg_style' => 'OEM_TWO_TONE',
        'engine_layout' => 'INLINE_4_TURBO_DIESEL',
        'owner_name' => 'Kasir Utama Barito',
        'owner_code' => 'ABG-0001',
        'model_slug' => 'fortuner',
        'has_real_3d' => false,
    ];
@endphp

<div id="garageShowroom3dSection" class="hidden mt-5 rounded-3xl bg-gradient-to-br from-[#070A12] via-[#0D1322] to-[#111827] border-2 border-amber-500/40 text-white shadow-[0_25px_60px_-15px_rgba(2,6,23,0.85)] overflow-hidden">
    {{-- Top Telemetry HUD Bar --}}
    <div class="px-5 py-3.5 bg-black/50 border-b border-white/10 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span id="srPlateBadge" class="px-3 py-1 rounded-lg bg-amber-400 text-slate-950 font-mono text-xs font-black tracking-wider shadow">
                {{ $firstUnit['plate_number'] ?? 'PREVIEW' }}
            </span>
            <div>
                <div class="flex items-center gap-2">
                    <h2 id="srTitle" class="font-hud text-base sm:text-lg font-bold text-white tracking-wide">
                        {{ $firstUnit['title'] ?? 'Unit Kendaraan' }}
                    </h2>
                    <span id="sr3dModeBadge" class="px-2 py-0.5 rounded bg-slate-800 text-slate-300 border border-white/15 font-mono text-[9.5px] font-extrabold">
                        {{ !empty($firstUnit['has_real_3d']) ? '✨ REAL-LIFE 3D (.GLB)' : '3D STANDAR' }}
                    </span>
                </div>
                <div id="srSamsat" class="text-[11px] font-mono text-cyan-300 font-bold">
                    {{ $firstUnit['samsat_region'] ?? 'TNKB Terdaftar • Auto Barito Garage' }}
                </div>
            </div>
        </div>

        {{-- Camera, Liftable Hood & X-Ray Controls --}}
        <div class="flex flex-wrap items-center gap-1.5">
            <button type="button" onclick="window.ABGShowroom3D?.setCameraPreset('hero')"
                    class="px-2.5 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-mono text-[10px] font-bold cursor-pointer">
                🎥 Hero 3/4
            </button>
            <button type="button" onclick="window.ABGShowroom3D?.setCameraPreset('side')"
                    class="px-2.5 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-mono text-[10px] font-bold cursor-pointer">
                📐 Side
            </button>
            <button type="button" onclick="window.ABGShowroom3D?.setCameraPreset('front')"
                    class="px-2.5 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-mono text-[10px] font-bold cursor-pointer">
                🔦 Front
            </button>
            <button type="button" onclick="window.ABGShowroom3D?.setCameraPreset('rear')"
                    class="px-2.5 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-mono text-[10px] font-bold cursor-pointer">
                🔥 Rear
            </button>
            <button type="button" id="srBtnHood" onclick="window.ABGShowroom3D?.setCameraPreset('hood')"
                    class="px-3 py-1.5 rounded-xl bg-white/10 text-emerald-300 border border-emerald-400/30 font-mono text-[11px] font-bold cursor-pointer">
                🔧 Buka Kap Mesin
            </button>
            <button type="button" id="srBtnDoors" onclick="window.ABGShowroom3D.toggleDoors()" class="px-3 py-1.5 rounded-xl bg-white/10 text-emerald-300 border border-emerald-400/30 font-mono text-[11px] font-bold cursor-pointer">
                🚪 Buka Pintu
            </button>
            <button type="button" id="srBtnTrunk" onclick="window.ABGShowroom3D.toggleTrunk()" class="px-3 py-1.5 rounded-xl bg-white/10 text-emerald-300 border border-emerald-400/30 font-mono text-[11px] font-bold cursor-pointer">
                🧳 Buka Bagasi
            </button>
            <button type="button" id="srBtnXray" onclick="window.ABGShowroom3D?.setCameraPreset('xray')"
                    class="px-3 py-1.5 rounded-xl bg-white/10 text-cyan-300 border border-cyan-400/30 font-mono text-[11px] font-bold cursor-pointer">
                🩻 X-Ray
            </button>
            <button type="button" id="srBtnLights" onclick="window.ABGShowroom3D?.toggleHeadlights()"
                    class="px-3 py-1.5 rounded-xl bg-yellow-300 text-slate-950 font-mono text-[11px] font-black cursor-pointer">
                💡 Lights
            </button>
            <button type="button" id="srBtnSpin" onclick="window.ABGShowroom3D?.toggleAutoSpin()"
                    class="px-3 py-1.5 rounded-xl bg-amber-400 text-slate-950 font-mono text-[11px] font-black cursor-pointer">
                🔄 Spin
            </button>
        </div>
    </div>

    {{-- Main 3D Stage + Right Telemetry, Real-Life .GLB Uploader & Live Spec Calibrator --}}
    <div class="grid grid-cols-1 lg:grid-cols-12">
        <div class="lg:col-span-8 relative min-h-[450px] sm:min-h-[540px] bg-[radial-gradient(circle_at_center,#1e293b_0%,#060911_82%)]">
            <div id="abgShowroomCanvasHost" class="w-full h-[450px] sm:h-[540px]"></div>

            {{-- Floating Engine Architecture Callout --}}
            <div class="absolute top-3 left-4 px-3 py-1.5 rounded-xl bg-black/75 border border-cyan-400/40 text-[10.5px] font-mono text-cyan-200 font-bold pointer-events-none">
                <span id="srHudEngineTag">ENGINE: {{ $firstUnit['engine_code'] ?? 'OEM' }} • CHASSIS: {{ $firstUnit['chassis_code'] ?? 'OEM' }}</span>
            </div>

            <div class="absolute bottom-3 left-4 px-3 py-1 rounded-full bg-black/70 border border-white/10 text-[10.5px] font-mono text-slate-300 pointer-events-none">
                🖱️ Drag putar 360° • Scroll Zoom • Pilih <b>Area Pengecatan</b> untuk cat ulang total atau per-panel
            </div>
        </div>

        {{-- Right Telemetry & Real-Life Customization Panel --}}
        <div class="lg:col-span-4 p-4 sm:p-5 bg-slate-950/90 border-t lg:border-t-0 lg:border-l border-white/10 flex flex-col justify-between space-y-2.5 text-xs">
            <div class="space-y-2.5">
                {{-- REAL-LIFE 3D .GLB MODEL UPLOADER --}}
                <form method="POST" action="{{ route('superadmin.kendaraan.upload_3d') }}" enctype="multipart/form-data"
                      class="p-2.5 rounded-2xl bg-gradient-to-br from-cyan-950/70 to-slate-900 border border-cyan-400/40 space-y-1.5">
                    @csrf
                    <input type="hidden" name="model_slug" id="srUploadModelSlug" value="{{ $firstUnit['model_slug'] ?? 'default' }}">
                    <input type="hidden" name="vehicle_label" id="srUploadVehicleLabel" value="{{ $firstUnit['title'] ?? 'Kendaraan' }}">

                    <div class="flex items-center justify-between">
                        <span class="text-[9.5px] font-mono font-extrabold text-cyan-300 uppercase tracking-wider">
                            ✨ MODEL 3D REAL-LIFE (.GLB)
                        </span>
                        <span id="srUploadSlugTag" class="font-mono text-[9.5px] text-slate-400">{{ ($firstUnit['model_slug'] ?? 'default') }}.glb</span>
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="file" name="glb_file" id="srGlbFileInput" accept=".glb,.gltf" required
                               onchange="window.ABGShowroom3D?.previewLocalFile(this.files[0])"
                               class="block w-full text-[10px] text-slate-300 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[10px] file:font-extrabold file:bg-cyan-400 file:text-slate-950 hover:file:bg-cyan-300 cursor-pointer">
                        <button type="submit"
                                class="shrink-0 px-3 py-1 rounded-lg bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-black text-[10.5px] cursor-pointer">
                            Upload
                        </button>
                    </div>
                </form>

                {{-- Telemetry Info (Synced with Database) --}}
                <div class="grid grid-cols-2 gap-2">
                    <div class="p-2 rounded-xl bg-white/5 border border-white/10">
                        <div class="text-[9px] font-mono text-slate-400">BODY & CHASSIS</div>
                        <div id="srBodyClass" class="font-bold text-white text-[11px] mt-0.5">
                            R{{ $firstUnit['roda'] ?? 4 }} • {{ $firstUnit['body_type'] ?? 'Standard' }} ({{ $firstUnit['chassis_code'] ?? 'OEM' }})
                        </div>
                    </div>
                    <div class="p-2 rounded-xl bg-white/5 border border-white/10">
                        <div class="text-[9px] font-mono text-slate-400">PEMILIK UNIT</div>
                        <div id="srOwnerInfo" class="font-bold text-slate-100 text-[11px] mt-0.5 truncate">
                            {{ $firstUnit['owner_name'] ?? 'Pelanggan' }} ({{ $firstUnit['owner_code'] ?? '-' }})
                        </div>
                    </div>
                </div>

                <div class="p-2 rounded-xl bg-white/5 border border-white/10">
                    <div class="text-[9px] font-mono text-slate-400">MESIN & REKOMENDASI OLI</div>
                    <div id="srEngineSpec" class="font-bold text-cyan-200 text-[11px] mt-0.5">
                        {{ $firstUnit['engine_code'] ?? 'OEM Engine' }} • {{ $firstUnit['transmission'] ?? 'Auto/Manual' }}
                    </div>
                    <div id="srOilSpec" class="font-semibold text-amber-300 text-[10.5px] mt-0.5">
                        {{ $firstUnit['oil_spec'] ?? '5W-30 / 0W-20 API SP' }}
                    </div>
                </div>

                {{-- LIVE CALIBRATOR: REQUEST AREA PENGECATAN, WARNA BODI, VELG & MESIN --}}
                <div class="p-3 rounded-2xl bg-white/[0.04] border border-amber-400/30 space-y-2.5">
                    {{-- Pemilih Area Pengecatan (Full Repaint vs Request Panel) --}}
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <span class="text-[9px] font-mono font-extrabold text-cyan-300 uppercase">
                                🖌️ AREA REQUEST PENGECATAN
                            </span>
                            <button type="button" onclick="window.ABGShowroom3D?.resetAllZonesToBase()"
                                    class="text-[9px] font-mono font-bold text-amber-300 hover:underline cursor-pointer">
                                Samakan Semua Bodi
                            </button>
                        </div>
                        <select id="srPaintZoneSelector" onchange="window.ABGShowroom3D?.setPaintZone(this.value)"
                                class="w-full rounded-lg bg-slate-900 border border-cyan-400/35 px-2.5 py-1.5 text-[10.5px] font-extrabold text-cyan-100 focus:outline-none focus:border-amber-400">
                            <option value="ALL">🚘 Semua Bodi (Cat Ulang Full Body)</option>
                            <option value="HOOD">🔧 Kap Mesin Saja (Hood Custom)</option>
                            <option value="ROOF">🔝 Atap & Pilar (Two-Tone Roof)</option>
                            <option value="BUMPERS">🛡️ Bumper Depan & Belakang</option>
                            <option value="SIDES">🚪 Pintu & Fender Samping</option>
                            <option value="ACCENTS">🪞 Spion & Bodykit Bawah</option>
                        </select>
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <span class="text-[9.5px] font-mono font-extrabold text-slate-300 uppercase">
                                🎨 WARNA CAT PILIHAN
                            </span>
                            <span id="srActiveColorLabel" class="text-[10px] font-mono font-bold text-amber-300 truncate max-w-[165px]">
                                {{ $firstUnit['color'] ?? 'Putih Solid (Super White)' }}
                            </span>
                        </div>
                        <div id="srPaintPalette" class="flex flex-wrap gap-1.5"></div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-0.5">
                        <div>
                            <label class="block text-[9px] font-mono font-extrabold text-slate-400 uppercase mb-1">
                                🛞 MODEL VELG (RIM)
                            </label>
                            <select id="srVelgSelector" onchange="window.ABGShowroom3D?.setWheelStyle(this.value)"
                                    class="w-full rounded-lg bg-slate-900 border border-white/15 px-2 py-1.5 text-[10.5px] font-bold text-white focus:outline-none focus:border-amber-400">
                                <option value="OEM_TWO_TONE">OEM Two-Tone Alloy</option>
                                <option value="GR_GLOSS_BLACK">GR Sport Gloss Black</option>
                                <option value="OFFROAD_MATTE">TRD Offroad Satin Dark</option>
                                <option value="RACING_BRONZE">Racing Bronze / Gold</option>
                                <option value="CHROME_LUXURY">Chrome Luxury</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[9px] font-mono font-extrabold text-slate-400 uppercase mb-1">
                                ⚙️ KONFIGURASI MESIN
                            </label>
                            <select id="srEngineSelector" onchange="window.ABGShowroom3D?.setEngineArchitecture(this.value)"
                                    class="w-full rounded-lg bg-slate-900 border border-white/15 px-2 py-1.5 text-[10.5px] font-bold text-white focus:outline-none focus:border-cyan-400">
                                <option value="INLINE_4_TURBO_DIESEL">Turbo Diesel (1GD/2GD)</option>
                                <option value="INLINE_4_NA">Bensin NA (VVT-i/VTEC)</option>
                                <option value="INLINE_4_TURBO_GAS">Turbo Bensin (1.5T/2.0T)</option>
                                <option value="HYBRID_EV">Hybrid Synergy Drive</option>
                                <option value="MOTO_SINGLE">Motor Matic / Single</option>
                                <option value="MOTO_SPORT">Motor Sport / Twin-4</option>
                            </select>
                        </div>
                    </div>

                    <button type="button" id="srBtnSaveSync" onclick="window.ABGShowroom3D?.saveUnitCalibration()"
                            class="w-full py-2 px-3 rounded-xl bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-300 hover:to-amber-400 text-slate-950 font-black text-[11px] shadow cursor-pointer transition">
                        💾 Simpan Warna, Velg & Mesin ke Unit Ini
                    </button>
                    <div id="srSyncFeedback" class="hidden text-[10px] font-bold text-emerald-300 text-center"></div>
                </div>
            </div>

            <div class="pt-1 border-t border-white/10 flex items-center justify-between gap-2">
                <button type="button" onclick="openAiSpecModal()"
                        class="flex-1 py-1.5 px-3 rounded-xl bg-cyan-500/20 hover:bg-cyan-500/30 text-cyan-200 border border-cyan-400/40 font-extrabold text-[10.5px] cursor-pointer">
                    🤖 Uji Model dari AI Spec
                </button>
                <button type="button" onclick="switchFleetViewMode('table')"
                        class="py-1.5 px-3 rounded-xl bg-white/10 hover:bg-white/20 text-slate-200 font-bold text-[10.5px] cursor-pointer">
                    Tutup 3D
                </button>
            </div>
        </div>
    </div>

    {{-- Bottom Fleet Carousel Selector (Synced with Database) --}}
    <div class="px-5 py-3 bg-black/70 border-t border-white/10">
        <div class="text-[10px] font-mono font-extrabold text-slate-400 uppercase tracking-wider mb-2">
            PILIH UNIT DARI GARASI TERDAFTAR ({{ count($showroomFleet) }} UNIT)
        </div>
        <div class="flex items-center gap-2.5 overflow-x-auto pb-1">
            @foreach ($showroomFleet as $idx => $sf)
                <button type="button"
                        data-unit-id="{{ $sf['id'] }}"
                        data-vehicle="{{ json_encode($sf) }}"
                        onclick="selectShowroomUnit(JSON.parse(this.dataset.vehicle), this)"
                        class="sr-deck-card shrink-0 text-left px-3.5 py-2 rounded-2xl border transition cursor-pointer
                        {{ $idx === 0 ? 'bg-amber-400/20 border-amber-400 text-white' : 'bg-white/5 border-white/10 text-slate-300 hover:bg-white/10' }}">
                    <div class="flex items-center justify-between gap-2.5">
                        <span class="font-mono text-[10px] font-black text-amber-300">{{ $sf['plate_number'] }}</span>
                        @if (!empty($sf['has_real_3d']))
                            <span class="px-1.5 py-0.5 rounded bg-emerald-500/25 text-emerald-300 border border-emerald-400/40 font-mono text-[8.5px] font-black">✨ REAL 3D</span>
                        @else
                            <span class="px-1.5 py-0.5 rounded bg-white/10 font-mono text-[8.5px] text-slate-300">{{ $sf['chassis_code'] }}</span>
                        @endif
                    </div>
                    <div class="font-extrabold text-xs mt-0.5 truncate max-w-[210px]">{{ $sf['title'] }}</div>
                </button>
            @endforeach
        </div>
    </div>
</div>
