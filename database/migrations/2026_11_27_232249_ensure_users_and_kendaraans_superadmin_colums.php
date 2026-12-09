<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'role')) {
                    $table->string('role', 30)->default('customer')->after('email');
                }
                if (!Schema::hasColumn('users', 'phone')) {
                    $table->string('phone', 25)->nullable()->after('role');
                }
                if (!Schema::hasColumn('users', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('phone');
                }
            });

            // Sinkronisasi jika sebelumnya memakai kolom phone_number
            if (Schema::hasColumn('users', 'phone_number') && Schema::hasColumn('users', 'phone')) {
                DB::statement('UPDATE users SET phone = phone_number WHERE phone IS NULL AND phone_number IS NOT NULL');
            }
        }

        if (Schema::hasTable('kendaraans')) {
            Schema::table('kendaraans', function (Blueprint $table) {
                if (!Schema::hasColumn('kendaraans', 'tipe_kendaraan_id')) {
                    $table->unsignedBigInteger('tipe_kendaraan_id')->nullable()->after('user_id');
                }
                if (!Schema::hasColumn('kendaraans', 'catatan_khusus')) {
                    $table->text('catatan_khusus')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }

        if (Schema::hasTable('kendaraans') && Schema::hasColumn('kendaraans', 'catatan_khusus')) {
            Schema::table('kendaraans', function (Blueprint $table) {
                $table->dropColumn('catatan_khusus');
            });
        }
    }
};
