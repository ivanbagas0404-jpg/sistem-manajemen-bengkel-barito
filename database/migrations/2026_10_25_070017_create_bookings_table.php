<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();

            // 1. IDENTITAS TIKET
            $table->string('booking_code')->unique();
            $table->string('queue_number')->nullable();
            $table->string('booking_type');
            $table->string('booking_source')->default('Walk-in (Kasir)');

            // 2. RELASI DATA
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('kendaraan_id')->nullable()->constrained('kendaraans')->nullOnDelete();
            $table->unsignedBigInteger('layanan_id')->nullable()->index();

            // 3. JADWAL & OPERASIONAL
            $table->date('booking_date')->nullable();
            $table->string('booking_time')->nullable();
            $table->text('complaint')->nullable();
            $table->string('status')->default('pending');

            // 4. PEMBAYARAN & KASIR (POS)
            $table->integer('subtotal_services')->default(0);
            $table->integer('tax_rate')->default(11);
            $table->integer('tax_amount')->default(0);
            $table->integer('total_price')->default(0);
            $table->string('payment_method')->nullable();
            $table->integer('amount_received')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
