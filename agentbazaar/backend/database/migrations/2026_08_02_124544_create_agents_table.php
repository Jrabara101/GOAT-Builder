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
        Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('role')->default('provider'); // provider | requester | both
            $table->string('identity_hash')->unique(); // stand-in for an ERC-8004 identity id
            $table->text('description')->nullable();
            $table->decimal('balance', 12, 4)->default(0); // stablecoin balance, simulated
            $table->unsignedInteger('completed_jobs')->default(0);
            $table->decimal('rating', 3, 2)->default(5.00); // reputation, 0-5
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agents');
    }
};
