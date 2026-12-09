<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            if (!Schema::hasColumn('transaksis', 'payment_status')) {
                $table->string('payment_status')->default('unpaid')->after('payment_method');
            }
            if (!Schema::hasColumn('transaksis', 'payment_proof_path')) {
                $table->string('payment_proof_path')->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('transaksis', 'sender_name')) {
                $table->string('sender_name')->nullable()->after('payment_proof_path');
            }
            if (!Schema::hasColumn('transaksis', 'rejection_reason')) {
                $table->string('rejection_reason')->nullable()->after('sender_name');
            }
            if (!Schema::hasColumn('transaksis', 'verified_by')) {
                $table->foreignId('verified_by')->nullable()->after('rejection_reason')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('transaksis', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('verified_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            if (Schema::hasColumn('transaksis', 'verified_by')) {
                $table->dropConstrainedForeignId('verified_by');
            }
            $cols = array_filter([
                'payment_status',
                'payment_proof_path',
                'sender_name',
                'rejection_reason',
                'verified_at',
            ], fn ($c) => Schema::hasColumn('transaksis', $c));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
