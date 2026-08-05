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
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained()->cascadeOnDelete(); // provider offering this capability
            $table->string('capability'); // e.g. "sentiment-analysis"
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('price', 12, 4); // price per call, in stablecoin
            $table->string('endpoint'); // simulated capability endpoint identifier
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
