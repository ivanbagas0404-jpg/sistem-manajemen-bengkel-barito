<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipe_kendaraans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_tipe')->unique();
            $table->integer('jumlah_roda');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::table('kendaraans', function (Blueprint $table) {
            $table->foreign('tipe_kendaraan_id')
                  ->references('id')
                  ->on('tipe_kendaraans')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('kendaraans', function (Blueprint $table) {
            $table->dropForeign(['tipe_kendaraan_id']);
        });
        Schema::dropIfExists('tipe_kendaraans');
    }
};
