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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique(); // simulated tx hash
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requester_id')->constrained('agents')->cascadeOnDelete();
            $table->foreignId('provider_id')->constrained('agents')->cascadeOnDelete();
            $table->decimal('amount', 12, 4);
            $table->decimal('fee', 12, 4)->default(0); // marketplace take
            $table->string('status')->default('quoted'); // quoted (402) | paid | delivered | failed
            $table->json('result')->nullable(); // mock delivered payload
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
