<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bookings') && Schema::hasTable('kuota_harians')) {
            if (!Schema::hasColumn('bookings', 'kuota_harian_id')) {
                Schema::table('bookings', function (Blueprint $table) {
                    $table->foreignId('kuota_harian_id')
                        ->nullable()
                        ->after('layanan_id')
                        ->constrained('kuota_harians')
                        ->nullOnDelete();
                });
            }

            $globalDefault = DB::table('kuota_harians')->whereNull('tanggal')->first();
            $defaultServis = (int) ($globalDefault->kuota_servis ?? 10);
            $defaultKombo  = (int) ($globalDefault->kuota_kombo ?? 5);
            $defaultCuci   = (int) ($globalDefault->kuota_cuci ?? 0);
            $autoLock      = (int) ($globalDefault->auto_lock_on_zero ?? 1);

            $missingDates = DB::table('bookings')
                ->whereNotNull('booking_date')
                ->select('booking_date')
                ->distinct()
                ->pluck('booking_date');

            $activeExcluded = ['cancelled', 'batal', 'dibatalkan', 'rejected', 'expired', 'hangus'];
            $now            = now();

            foreach ($missingDates as $rawDate) {
                $dateStr = substr((string) $rawDate, 0, 10);
                if ($dateStr === '') {
                    continue;
                }

                $kuotaRow = DB::table('kuota_harians')->where('tanggal', $dateStr)->first();

                if (!$kuotaRow) {
                    $usedServis = DB::table('bookings')
                        ->where('booking_date', $dateStr)
                        ->whereRaw('LOWER(booking_type) = ?', ['servis'])
                        ->whereNotIn(DB::raw('LOWER(status)'), $activeExcluded)
                        ->count();

                    $usedKombo = DB::table('bookings')
                        ->where('booking_date', $dateStr)
                        ->whereIn(DB::raw('LOWER(booking_type)'), ['combo', 'kombo'])
                        ->whereNotIn(DB::raw('LOWER(status)'), $activeExcluded)
                        ->count();

                    $usedCuci = DB::table('bookings')
                        ->where('booking_date', $dateStr)
                        ->whereIn(DB::raw('LOWER(booking_type)'), ['cuci', 'wash'])
                        ->whereNotIn(DB::raw('LOWER(status)'), $activeExcluded)
                        ->count();

                    $kuotaId = DB::table('kuota_harians')->insertGetId([
                        'tanggal'            => $dateStr,
                        'kuota_servis'       => max($defaultServis, $usedServis),
                        'terpakai_servis'    => $usedServis,
                        'kuota_kombo'        => max($defaultKombo, $usedKombo),
                        'terpakai_kombo'     => $usedKombo,
                        'kuota_cuci'         => $defaultCuci > 0 ? max($defaultCuci, $usedCuci) : 0,
                        'terpakai_cuci'      => $usedCuci,
                        'is_open'            => 1,
                        'auto_lock_on_zero'  => $autoLock,
                        'status_operasional' => 'buka',
                        'catatan'            => 'Sinkronisasi otomatis histori booking',
                        'weekly_closed_days' => null,
                        'created_at'         => $now,
                        'updated_at'         => $now,
                    ]);
                } else {
                    $kuotaId = $kuotaRow->id;
                }

                DB::table('bookings')
                    ->where('booking_date', $dateStr)
                    ->whereNull('kuota_harian_id')
                    ->update(['kuota_harian_id' => $kuotaId]);
            }
        }

        if (Schema::hasTable('service_reviews')) {
            $existingFks = collect(DB::select(
                "SELECT CONSTRAINT_NAME
                 FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'service_reviews'
                   AND REFERENCED_TABLE_NAME IS NOT NULL"
            ))->pluck('CONSTRAINT_NAME')->all();

            Schema::table('service_reviews', function (Blueprint $table) use ($existingFks) {
                if (
                    Schema::hasColumn('service_reviews', 'user_id')
                    && Schema::hasTable('users')
                    && !in_array('service_reviews_user_id_foreign', $existingFks, true)
                ) {
                    $table->foreign('user_id', 'service_reviews_user_id_foreign')
                        ->references('id')
                        ->on('users')
                        ->nullOnDelete();
                }

                if (
                    Schema::hasColumn('service_reviews', 'kendaraan_id')
                    && Schema::hasTable('kendaraans')
                    && !in_array('service_reviews_kendaraan_id_foreign', $existingFks, true)
                ) {
                    $table->foreign('kendaraan_id', 'service_reviews_kendaraan_id_foreign')
                        ->references('id')
                        ->on('kendaraans')
                        ->nullOnDelete();
                }

                if (
                    Schema::hasColumn('service_reviews', 'replied_by')
                    && Schema::hasTable('users')
                    && !in_array('service_reviews_replied_by_foreign', $existingFks, true)
                ) {
                    $table->foreign('replied_by', 'service_reviews_replied_by_foreign')
                        ->references('id')
                        ->on('users')
                        ->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('service_reviews')) {
            Schema::table('service_reviews', function (Blueprint $table) {
                foreach ([
                    'service_reviews_user_id_foreign',
                    'service_reviews_kendaraan_id_foreign',
                    'service_reviews_replied_by_foreign',
                ] as $fkName) {
                    try {
                        $table->dropForeign($fkName);
                    } catch (\Throwable $e) {
                    }
                }
            });
        }

        if (Schema::hasTable('bookings') && Schema::hasColumn('bookings', 'kuota_harian_id')) {
            Schema::table('bookings', function (Blueprint $table) {
                try {
                    $table->dropForeign(['kuota_harian_id']);
                } catch (\Throwable $e) {
                }
                $table->dropColumn('kuota_harian_id');
            });
        }
    }
};
