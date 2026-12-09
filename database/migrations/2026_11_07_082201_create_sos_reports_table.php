<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sos_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); // Kasir yang melaporkan
            $table->foreignId('transaksi_id')->nullable()->constrained('transaksis')->onDelete('set null'); // Transaksi terkait
            $table->enum('jenis_error', ['Salah Harga', 'Salah Tipe Kendaraan', 'Batal Sepihak', 'Sistem Error', 'Lainnya']);
            $table->text('keterangan_kasir');
            $table->enum('status_resolusi', ['Menunggu', 'Disetujui', 'Ditolak'])->default('Menunggu');
            $table->text('tanggapan_owner')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sos_reports');
    }
};
