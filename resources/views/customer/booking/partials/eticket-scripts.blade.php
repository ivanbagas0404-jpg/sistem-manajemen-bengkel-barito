<script>
    const TICKET_DATA = {
        kodeBooking:      @json($kodeBooking),
        nomorAntrean:     @json($nomorAntrean),
        jenisBooking:     @json(strtoupper($jenisBooking)),
        statusBooking:    @json($statusBooking),
        platNomor:        @json($platNomor),
        namaKendaraan:    @json($namaKendaraan),
        namaPemilik:      @json($namaPemilik),
        tanggalFormatted: @json($tanggalFormatted),
        jamBooking:       @json($jamBooking . ' WIB'),
        jamOperasional:   @json($jamOperasional),
        namaLayanan:      @json($namaLayanan),
        hargaFormatted:   @json($hargaFormatted),
        keluhanSpk:       @json($keluhanSpk ?: 'Perawatan berkala standar bengkel sesuai paket layanan.')
    };

    document.addEventListener('DOMContentLoaded', function () {
        const qrContainer = document.getElementById('qrcodeBox');
        if (!qrContainer) return;

        if (typeof QRCode !== 'undefined') {
            qrContainer.innerHTML = '';
            new QRCode(qrContainer, {
                text: TICKET_DATA.kodeBooking,
                width: 172,
                height: 172,
                colorDark: '#0f172a',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.H
            });
        } else {
            qrContainer.innerHTML = `
                <div class="p-3 text-center font-mono text-xs font-black text-slate-800">
                    KODE BOOKING:<br>${TICKET_DATA.kodeBooking}
                </div>
            `;
        }
    });

    function drawWrappedLines(ctx, text, x, y, maxWidth, lineHeight, maxLines) {
        const words = String(text).split(' ');
        let line = '';
        let lineCount = 0;

        for (let i = 0; i < words.length; i++) {
            const testLine = line ? line + ' ' + words[i] : words[i];
            if (ctx.measureText(testLine).width > maxWidth && line) {
                lineCount++;
                if (lineCount >= maxLines) {
                    ctx.fillText(line + '...', x, y);
                    return;
                }
                ctx.fillText(line, x, y);
                line = words[i];
                y += lineHeight;
            } else {
                line = testLine;
            }
        }
        if (line) {
            ctx.fillText(line, x, y);
        }
    }

    function downloadETicketPng() {
        const btn     = document.getElementById('btnDownloadTicket');
        const btnText = document.getElementById('btnDownloadText');

        btn.disabled = true;
        btnText.textContent = 'MENYIMPAN E-TICKET...';

        try {
            const canvas = document.createElement('canvas');
            canvas.width  = 1280;
            canvas.height = 760;
            const ctx = canvas.getContext('2d');

            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);

            const holoGrad = ctx.createLinearGradient(0, 0, canvas.width, 0);
            holoGrad.addColorStop(0, '#06b6d4');
            holoGrad.addColorStop(0.35, '#3b82f6');
            holoGrad.addColorStop(0.7, '#f59e0b');
            holoGrad.addColorStop(1, '#10b981');
            ctx.fillStyle = holoGrad;
            ctx.fillRect(0, 0, canvas.width, 14);
            ctx.fillRect(0, canvas.height - 14, canvas.width, 14);

            ctx.fillStyle = '#070b14';
            ctx.fillRect(0, 14, canvas.width, 210);

            ctx.strokeStyle = 'rgba(255,255,255,0.04)';
            ctx.lineWidth = 1;
            for (let gx = 0; gx < canvas.width; gx += 28) {
                ctx.beginPath(); ctx.moveTo(gx, 14); ctx.lineTo(gx, 224); ctx.stroke();
            }
            for (let gy = 14; gy < 224; gy += 28) {
                ctx.beginPath(); ctx.moveTo(0, gy); ctx.lineTo(canvas.width, gy); ctx.stroke();
            }

            ctx.fillStyle = 'rgba(16, 185, 129, 0.18)';
            ctx.fillRect(48, 42, 410, 32);
            ctx.strokeStyle = 'rgba(52, 211, 153, 0.5)';
            ctx.strokeRect(48, 42, 410, 32);
            ctx.fillStyle = '#6ee7b7';
            ctx.font = 'bold 14px monospace';
            ctx.fillText(`TIKET RESMI • ${TICKET_DATA.jenisBooking} PIT PASS`, 64, 63);

            ctx.font = 'italic 900 40px sans-serif';
            const titlePart1 = 'JADWAL SERVIS ';
            ctx.fillStyle = '#ffffff';
            ctx.fillText(titlePart1, 48, 125);

            const titlePart1Width = ctx.measureText(titlePart1).width;
            ctx.fillStyle = '#22d3ee';
            ctx.fillText('TERDAFTAR', 48 + titlePart1Width, 125);

            ctx.fillStyle = '#cbd5e1';
            ctx.font = '16px sans-serif';
            ctx.fillText('Auto Barito Garage • Tunjukkan QR Code di kanan kepada Kasir saat tiba di bengkel.', 48, 162);
            ctx.fillStyle = '#94a3b8';
            ctx.font = '14px sans-serif';
            ctx.fillText('Jl. Imogiri Timur KM 7.5, Banguntapan, Bantul • WhatsApp Kasir: 0821-1074-4982', 48, 190);

            ctx.fillStyle = '#020617';
            ctx.fillRect(1010, 42, 220, 152);
            ctx.strokeStyle = '#22d3ee';
            ctx.lineWidth = 3;
            ctx.strokeRect(1010, 42, 220, 152);

            ctx.fillStyle = '#94a3b8';
            ctx.font = 'bold 13px monospace';
            ctx.textAlign = 'center';
            ctx.fillText('NOMOR ANTREAN', 1120, 72);

            ctx.fillStyle = '#22d3ee';
            ctx.font = '900 48px monospace';
            ctx.fillText(TICKET_DATA.nomorAntrean, 1120, 132);

            ctx.fillStyle = '#34d399';
            ctx.font = 'bold 13px monospace';
            ctx.fillText(`STATUS: ${TICKET_DATA.statusBooking}`, 1120, 172);
            ctx.textAlign = 'left';

            ctx.fillStyle = '#f8fafc';
            ctx.fillRect(835, 224, 445, 522);

            ctx.save();
            ctx.setLineDash([10, 8]);
            ctx.strokeStyle = '#cbd5e1';
            ctx.lineWidth = 3;
            ctx.beginPath();
            ctx.moveTo(835, 234);
            ctx.lineTo(835, 736);
            ctx.stroke();
            ctx.restore();

            ctx.fillStyle = '#f8fafc';
            ctx.fillRect(48, 254, 365, 155);
            ctx.strokeStyle = '#e2e8f0';
            ctx.lineWidth = 2;
            ctx.strokeRect(48, 254, 365, 155);

            ctx.fillStyle = '#64748b';
            ctx.font = 'bold 12px monospace';
            ctx.fillText('UNIT KENDARAAN', 68, 282);

            ctx.fillStyle = '#1d4ed8';
            ctx.font = '900 20px monospace';
            ctx.fillText(TICKET_DATA.platNomor, 68, 312);

            ctx.fillStyle = '#0f172a';
            ctx.font = 'bold 18px sans-serif';
            drawWrappedLines(ctx, TICKET_DATA.namaKendaraan, 68, 342, 325, 24, 2);

            ctx.fillStyle = '#475569';
            ctx.font = '14px sans-serif';
            ctx.fillText(`Pemilik: ${TICKET_DATA.namaPemilik}`, 68, 392);

            ctx.fillStyle = '#f8fafc';
            ctx.fillRect(435, 254, 365, 155);
            ctx.strokeStyle = '#e2e8f0';
            ctx.strokeRect(435, 254, 365, 155);

            ctx.fillStyle = '#64748b';
            ctx.font = 'bold 12px monospace';
            ctx.fillText('JADWAL KEDATANGAN', 455, 282);

            ctx.fillStyle = '#0f172a';
            ctx.font = 'bold 19px sans-serif';
            ctx.fillText(TICKET_DATA.tanggalFormatted, 455, 314);

            ctx.fillStyle = '#0e7490';
            ctx.font = '900 22px monospace';
            ctx.fillText(`Pukul ${TICKET_DATA.jamBooking}`, 455, 348);

            ctx.fillStyle = '#475569';
            ctx.font = '14px sans-serif';
            ctx.fillText(`Operasional Bengkel: ${TICKET_DATA.jamOperasional}`, 455, 392);

            ctx.fillStyle = '#fffbeb';
            ctx.fillRect(48, 430, 752, 112);
            ctx.strokeStyle = '#fde68a';
            ctx.strokeRect(48, 430, 752, 112);

            ctx.fillStyle = '#92400e';
            ctx.font = 'bold 12px monospace';
            ctx.fillText('PAKET LAYANAN DIPILIH', 68, 458);

            ctx.fillStyle = '#0f172a';
            ctx.font = 'bold 19px sans-serif';
            drawWrappedLines(ctx, TICKET_DATA.namaLayanan, 68, 488, 460, 24, 2);

            ctx.textAlign = 'right';
            ctx.fillStyle = '#92400e';
            ctx.font = 'bold 12px monospace';
            ctx.fillText('ESTIMASI MULAI DARI', 780, 458);

            ctx.fillStyle = '#0f172a';
            ctx.font = '900 24px monospace';
            ctx.fillText(TICKET_DATA.hargaFormatted, 780, 492);
            ctx.textAlign = 'left';

            ctx.fillStyle = '#0f172a';
            ctx.fillRect(48, 562, 752, 130);
            ctx.fillStyle = '#22d3ee';
            ctx.fillRect(48, 562, 8, 130);

            ctx.fillStyle = '#22d3ee';
            ctx.font = 'bold 12px monospace';
            ctx.fillText('CATATAN KELUHAN / SPK MEKANIK', 74, 590);

            ctx.fillStyle = '#e2e8f0';
            ctx.font = '15px sans-serif';
            drawWrappedLines(ctx, TICKET_DATA.keluhanSpk, 74, 620, 705, 22, 3);

            ctx.textAlign = 'center';
            ctx.fillStyle = '#0f172a';
            ctx.fillRect(945, 254, 225, 32);
            ctx.fillStyle = '#22d3ee';
            ctx.font = 'bold 13px monospace';
            ctx.fillText('SCAN DI MEJA KASIR', 1057, 275);

            ctx.fillStyle = '#1e293b';
            ctx.font = 'bold 15px sans-serif';
            ctx.fillText('QR CODE VALIDASI CHECK-IN', 1057, 314);

            ctx.fillStyle = '#ffffff';
            ctx.fillRect(932, 332, 250, 250);
            ctx.strokeStyle = '#0f172a';
            ctx.lineWidth = 4;
            ctx.strokeRect(932, 332, 250, 250);

            const qrCanvas = document.querySelector('#qrcodeBox canvas');
            const qrImg    = document.querySelector('#qrcodeBox img');
            if (qrCanvas) {
                ctx.drawImage(qrCanvas, 952, 352, 210, 210);
            } else if (qrImg) {
                ctx.drawImage(qrImg, 952, 352, 210, 210);
            } else {
                ctx.fillStyle = '#0f172a';
                ctx.font = '900 22px monospace';
                ctx.fillText(TICKET_DATA.kodeBooking, 1057, 462);
            }

            ctx.fillStyle = '#ffffff';
            ctx.fillRect(882, 602, 350, 88);
            ctx.strokeStyle = '#cbd5e1';
            ctx.lineWidth = 2;
            ctx.strokeRect(882, 602, 350, 88);

            ctx.fillStyle = '#64748b';
            ctx.font = 'bold 12px monospace';
            ctx.fillText('KODE BOOKING UNIK', 1057, 628);

            ctx.fillStyle = '#0f172a';
            ctx.font = '900 28px monospace';
            ctx.fillText(TICKET_DATA.kodeBooking, 1057, 668);

            ctx.fillStyle = '#475569';
            ctx.font = '13px sans-serif';
            ctx.fillText(`Unik untuk unit ${TICKET_DATA.platNomor}`, 1057, 718);
            ctx.textAlign = 'left';

            const triggerDownload = (url) => {
                const link = document.createElement('a');
                link.download = `E-Ticket-${TICKET_DATA.kodeBooking}.png`;
                link.href = url;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);

                btnText.textContent = 'BERHASIL TERSIMPAN! DOWNLOAD LAGI';
                btn.disabled = false;
            };

            if (canvas.toBlob) {
                canvas.toBlob((blob) => {
                    const blobUrl = URL.createObjectURL(blob);
                    triggerDownload(blobUrl);
                    setTimeout(() => URL.revokeObjectURL(blobUrl), 5000);
                }, 'image/png');
            } else {
                triggerDownload(canvas.toDataURL('image/png'));
            }
        } catch (err) {
            console.error('Error render E-Ticket:', err);
            btnText.textContent = 'DOWNLOAD E-TICKET (SIMPAN KE GALERI)';
            btn.disabled = false;
            window.print();
        }
    }
</script>
