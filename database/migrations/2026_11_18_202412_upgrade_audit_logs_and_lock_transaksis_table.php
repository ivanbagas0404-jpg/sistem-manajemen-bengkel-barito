<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('audit_logs', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('audit_logs', 'action')) {
                $table->string('action', 80)->after('user_id'); // UNLOCK_TRANSAKSI, EDIT_NOMINAL, LOCK_TRANSAKSI, UPDATE_KUOTA, dll
            }
            if (!Schema::hasColumn('audit_logs', 'target_type')) {
                $table->string('target_type', 80)->nullable()->after('action'); // Transaksi, KuotaHarian, User, Kendaraan
            }
            if (!Schema::hasColumn('audit_logs', 'target_id')) {
                $table->unsignedBigInteger('target_id')->nullable()->after('target_type');
            }
            if (!Schema::hasColumn('audit_logs', 'reference_code')) {
                $table->string('reference_code', 80)->nullable()->after('target_id'); // INV-xxx atau Kode Booking
            }
            if (!Schema::hasColumn('audit_logs', 'old_values')) {
                $table->json('old_values')->nullable()->after('reference_code');
            }
            if (!Schema::hasColumn('audit_logs', 'new_values')) {
                $table->json('new_values')->nullable()->after('old_values');
            }
            if (!Schema::hasColumn('audit_logs', 'reason')) {
                $table->text('reason')->nullable()->after('new_values');
            }
            if (!Schema::hasColumn('audit_logs', 'ip_address')) {
                $table->string('ip_address', 45)->nullable()->after('reason');
            }
        });

        Schema::table('transaksis', function (Blueprint $table) {
            if (!Schema::hasColumn('transaksis', 'is_locked')) {
                $table->boolean('is_locked')->default(true)->after('paid_at');
            }
            if (!Schema::hasColumn('transaksis', 'unlocked_by')) {
                $table->foreignId('unlocked_by')->nullable()->after('is_locked')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('transaksis', 'unlock_reason')) {
                $table->string('unlock_reason')->nullable()->after('unlocked_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            if (Schema::hasColumn('transaksis', 'unlocked_by')) {
                $table->dropConstrainedForeignId('unlocked_by');
            }
            $cols = array_filter(['is_locked', 'unlock_reason'], fn ($c) => Schema::hasColumn('transaksis', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            if (Schema::hasColumn('audit_logs', 'user_id')) {
                $table->dropConstrainedForeignId('user_id');
            }
            $cols = array_filter([
                'action', 'target_type', 'target_id', 'reference_code',
                'old_values', 'new_values', 'reason', 'ip_address',
            ], fn ($c) => Schema::hasColumn('audit_logs', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
