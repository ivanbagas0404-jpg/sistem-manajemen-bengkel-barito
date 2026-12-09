<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kuota_harians')) {
            Schema::table('kuota_harians', function (Blueprint $table) {
                if (!Schema::hasColumn('kuota_harians', 'kuota_kombo')) {
                    $table->unsignedInteger('kuota_kombo')->default(10)->after('kuota_servis');
                }
                if (!Schema::hasColumn('kuota_harians', 'terpakai_kombo')) {
                    $table->unsignedInteger('terpakai_kombo')->default(0)->after('kuota_kombo');
                }
                if (!Schema::hasColumn('kuota_harians', 'is_open')) {
                    $table->boolean('is_open')->default(true);
                }
                if (!Schema::hasColumn('kuota_harians', 'catatan')) {
                    $table->string('catatan')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('kuota_harians')) {
            Schema::table('kuota_harians', function (Blueprint $table) {
                foreach (['kuota_kombo', 'terpakai_kombo', 'catatan'] as $col) {
                    if (Schema::hasColumn('kuota_harians', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
