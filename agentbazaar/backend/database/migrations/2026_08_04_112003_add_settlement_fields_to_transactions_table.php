<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            // "simulated" (in-DB ledger, current default) or "live" (real GOAT settlement).
            $table->string('settlement_mode')->default('simulated')->after('fee');
            // Real on-chain settlement tx hash, populated only when settlement_mode = "live".
            $table->string('tx_hash')->nullable()->after('settlement_mode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['settlement_mode', 'tx_hash']);
        });
    }
};
