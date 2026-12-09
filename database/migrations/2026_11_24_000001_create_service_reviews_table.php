<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedBigInteger('kendaraan_id')->nullable()->index();

            $table->string('reviewer_name')->nullable();
            $table->string('service_category', 30)->nullable()->index(); // cuci, servis, kombo

            $table->unsignedTinyInteger('rating'); // 1 - 5 bintang keseluruhan
            $table->unsignedTinyInteger('rating_mechanic')->nullable(); // 1 - 5 kualitas hasil kerja
            $table->unsignedTinyInteger('rating_speed')->nullable();    // 1 - 5 kecepatan pengerjaan
            $table->unsignedTinyInteger('rating_service')->nullable();  // 1 - 5 keramahan kasir & layanan

            $table->json('tags')->nullable();
            $table->text('comment')->nullable();

            $table->text('kasir_reply')->nullable();
            $table->unsignedBigInteger('replied_by')->nullable()->index();
            $table->timestamp('replied_at')->nullable();

            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_reviews');
    }
};
