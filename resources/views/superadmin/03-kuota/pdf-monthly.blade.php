<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Analisa Kuota & Operasional 1 Bulan - {{ $monthlyReport['month_label'] }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
        body { margin: 0; padding: 0; color: #0f172a; font-size: 11px; background: #fff; }
        .no-print { background: #0f172a; color: #fff; padding: 10px 16px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; border-radius: 8px; }
        .no-print button { background: #e11d48; color: #fff; border: none; padding: 8px 16px; font-weight: bold; border-radius: 6px; cursor: pointer; }
        @media print { .no-print { display: none !important; } }

        .header { border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: flex-end; }
        .header h1 { margin: 0; font-size: 18px; letter-spacing: 0.5px; text-transform: uppercase; }
        .header p { margin: 3px 0 0; color: #475569; font-size: 11px; }
        .meta { text-align: right; font-size: 10px; color: #334155; }

        .kpi-grid { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .kpi-grid td { width: 25%; border: 1px solid #cbd5e1; padding: 8px 10px; vertical-align: top; background: #f8fafc; }
        .kpi-title { font-size: 9px; font-weight: bold; text-transform: uppercase; color: #64748b; }
        .kpi-val { font-size: 15px; font-weight: bold; margin: 4px 0; color: #0f172a; }
        .kpi-sub { font-size: 10px; color: #334155; }

        .eval-box { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .eval-box td { width: 50%; border: 1px solid #94a3b8; padding: 10px; vertical-align: top; }
        .eval-title { font-size: 11px; font-weight: bold; text-transform: uppercase; margin-bottom: 4px; color: #1e293b; }
        .eval-text { font-size: 10.5px; line-height: 1.45; color: #334155; }

        table.data { width: 100%; border-collapse: collapse; font-size: 10px; }
        table.data th { background: #0f172a; color: #fff; padding: 6px 7px; text-align: left; text-transform: uppercase; font-size: 9px; }
        table.data td { border-bottom: 1px solid #e2e8f0; padding: 5px 7px; }
        table.data tr.holiday { background: #ffe4e6; color: #881337; }
        table.data tr:nth-child(even):not(.holiday) { background: #f8fafc; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .badge-libur { font-weight: bold; color: #be123c; }
        .footer { margin-top: 12px; font-size: 9.5px; color: #64748b; text-align: right; }
    </style>
</head>
<body @if(empty($isDomPdf)) onload="window.print()" @endif>

    @if(empty($isDomPdf))
        <div class="no-print">
            <span>Pratinjau Dokumen PDF — Laporan Analisa Kuota & Operasional Bulan {{ $monthlyReport['month_label'] }}</span>
            <button type="button" onclick="window.print()">🖨️ Simpan / Cetak PDF Sekarang</button>
        </div>
    @endif

    <div class="header">
        <div>
            <h1>AUTO BARITO GARAGE — LAPORAN ANALISA KUOTA & OPERASIONAL 1 BULAN</h1>
            <p>Periode Laporan: <strong>{{ $monthlyReport['month_label'] }}</strong> • Evaluasi Kapasitas Servis, Kombo, Cuci (Unlimited) & Hari Libur</p>
        </div>
        <div class="meta">
            <div>Dicetak pada: <strong>{{ $printedAt }}</strong></div>
            <div>Aturan Aktif: Servis {{ $globalDefaults['kuota_servis'] }}/hari • Kombo {{ $globalDefaults['kuota_kombo'] }}/hari • Cuci Unlimited</div>
        </div>
    </div>

    @php
        $srv = $monthlyReport['servis_eval'];
        $kmb = $monthlyReport['kombo_eval'];
        $sum = $monthlyReport['summary'];
    @endphp

    <table class="kpi-grid">
        <tr>
            <td>
                <div class="kpi-title">Rata-Rata Servis / Hari</div>
                <div class="kpi-val">{{ $srv['avg_used'] }} / {{ $srv['avg_quota'] }} Kuota</div>
                <div class="kpi-sub">Sisa rata-rata: <strong>{{ $srv['avg_sisa'] }} slot/hari</strong> • Selesai: {{ $srv['avg_selesai'] }}/hari</div>
            </td>
            <td>
                <div class="kpi-title">Rata-Rata Kombo / Hari</div>
                <div class="kpi-val">{{ $kmb['avg_used'] }} / {{ $kmb['avg_quota'] }} Kuota</div>
                <div class="kpi-sub">Sisa rata-rata: <strong>{{ $kmb['avg_sisa'] }} slot/hari</strong> • Selesai: {{ $kmb['avg_selesai'] }}/hari</div>
            </td>
            <td>
                <div class="kpi-title">Total Unit Selesai (1 Bulan)</div>
                <div class="kpi-val">{{ $sum['total_selesai'] }} / {{ $sum['total_unit'] }} Unit</div>
                <div class="kpi-sub">Tingkat Selesai: <strong>{{ $sum['completion_rate'] }}%</strong> • Batal/Hangus: {{ $sum['total_batal'] }}</div>
            </td>
            <td>
                <div class="kpi-title">Cuci (Unlimited) & Omzet Lunas</div>
                <div class="kpi-val">Rp {{ number_format($sum['total_omzet'], 0, ',', '.') }}</div>
                <div class="kpi-sub">Total Cuci: <strong>{{ $sum['total_cuci'] }} unit</strong> (R4: {{ $sum['cuci_r4'] ?? 0 }}, R2: {{ $sum['cuci_r2'] ?? 0 }}) • Libur: {{ $monthlyReport['holiday_days_count'] }} hari</div>
            </td>
        </tr>
    </table>

    <table class="eval-box">
        <tr>
            <td>
                <div class="eval-title">Evaluasi Kuota Servis ({{ $srv['status_label'] }})</div>
                <div class="eval-text">{{ $srv['advice'] }}</div>
            </td>
            <td>
                <div class="eval-title">Evaluasi Kuota Kombo ({{ $kmb['status_label'] }})</div>
                <div class="eval-text">{{ $kmb['advice'] }}</div>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Status</th>
                <th class="text-center">Kuota Servis</th>
                <th class="text-center">Servis Terpakai</th>
                <th class="text-center">Sisa Servis</th>
                <th class="text-center">Kuota Kombo</th>
                <th class="text-center">Kombo Terpakai</th>
                <th class="text-center">Sisa Kombo</th>
                <th class="text-center">Cuci (∞)</th>
                <th class="text-center">Unit Selesai</th>
                <th class="text-center">Batal/Hangus</th>
                <th class="text-right">Omzet Lunas</th>
            </tr>
        </thead>
        <tbody>
            @foreach($monthlyReport['daily_rows'] as $row)
                <tr class="{{ !$row['is_open'] ? 'holiday' : '' }}">
                    <td><strong>{{ $row['hari_label'] }}, {{ $row['short_date'] }}</strong></td>
                    <td>
                        @if(!$row['is_open'])
                            <span class="badge-libur">LIBUR ({{ $row['catatan'] ?? 'Tutup' }})</span>
                        @elseif($row['is_future'])
                            Terjadwal
                        @else
                            Operasional
                        @endif
                    </td>
                    <td class="text-center">{{ $row['is_open'] ? $row['kuota_servis'] : '-' }}</td>
                    <td class="text-center">{{ $row['is_open'] ? $row['terpakai_servis'] : '-' }}</td>
                    <td class="text-center"><strong>{{ $row['is_open'] ? $row['sisa_servis'] : '-' }}</strong></td>
                    <td class="text-center">{{ $row['is_open'] ? $row['kuota_kombo'] : '-' }}</td>
                    <td class="text-center">{{ $row['is_open'] ? $row['terpakai_kombo'] : '-' }}</td>
                    <td class="text-center"><strong>{{ $row['is_open'] ? $row['sisa_kombo'] : '-' }}</strong></td>
                    <td class="text-center">{{ $row['is_open'] ? $row['terpakai_cuci'] : '-' }}</td>
                    <td class="text-center"><strong>{{ (!$row['is_future'] && $row['is_open']) ? $row['selesai_unit'] : '-' }}</strong></td>
                    <td class="text-center">{{ (!$row['is_future'] && $row['batal_unit'] > 0) ? $row['batal_unit'] : '-' }}</td>
                    <td class="text-right">{{ (!$row['is_future'] && $row['omzet_lunas'] > 0) ? 'Rp ' . number_format($row['omzet_lunas'], 0, ',', '.') : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Dokumen evaluasi kapasitas internal Auto Barito Garage • Dihasilkan otomatis oleh sistem real-time.
    </div>
</body>
</html>
