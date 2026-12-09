<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kendaraans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('tipe_kendaraan_id')->nullable()->index();
            $table->string('plate_number')->index();
            $table->string('vehicle_name');
            $table->string('brand')->nullable();
            $table->integer('jumlah_roda')->default(4);
            $table->string('year')->nullable();
            $table->string('color')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kendaraans');
    }
};
