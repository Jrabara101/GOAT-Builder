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
        Schema::table('agents', function (Blueprint $table) {
            // Real EVM wallet address on GOAT Network (0x...), distinct from the
            // simulated identity_hash. Null until the agent registers a live wallet.
            $table->string('wallet_address')->nullable()->after('identity_hash');
            // ERC-8004 on-chain registration tx hash, once real registration runs.
            $table->string('erc8004_tx_hash')->nullable()->after('wallet_address');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->dropColumn(['wallet_address', 'erc8004_tx_hash']);
        });
    }
};
