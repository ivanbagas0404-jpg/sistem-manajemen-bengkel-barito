<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('kuota_harians')) {
            return;
        }

        Schema::table('kuota_harians', function (Blueprint $table) {
            if (Schema::hasColumn('kuota_harians', 'tanggal')) {
                $table->date('tanggal')->nullable()->change();
            }
            if (!Schema::hasColumn('kuota_harians', 'kuota_kombo')) {
                $table->integer('kuota_kombo')->default(8)->after('terpakai_servis');
            }
            if (!Schema::hasColumn('kuota_harians', 'terpakai_kombo')) {
                $table->integer('terpakai_kombo')->default(0)->after('kuota_kombo');
            }
            if (!Schema::hasColumn('kuota_harians', 'auto_lock_on_zero')) {
                $table->boolean('auto_lock_on_zero')->default(true)->after('is_open');
            }
            if (!Schema::hasColumn('kuota_harians', 'status_operasional')) {
                $table->string('status_operasional', 20)->default('buka')->after('auto_lock_on_zero');
            }
            if (!Schema::hasColumn('kuota_harians', 'catatan')) {
                $table->string('catatan', 255)->nullable()->after('status_operasional');
            }
            if (!Schema::hasColumn('kuota_harians', 'weekly_closed_days')) {
                $table->string('weekly_closed_days', 50)->nullable()->after('catatan');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('kuota_harians')) {
            return;
        }

        Schema::table('kuota_harians', function (Blueprint $table) {
            $cols = array_filter([
                'kuota_kombo',
                'terpakai_kombo',
                'auto_lock_on_zero',
                'status_operasional',
                'catatan',
                'weekly_closed_days',
            ], fn ($c) => Schema::hasColumn('kuota_harians', $c));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
