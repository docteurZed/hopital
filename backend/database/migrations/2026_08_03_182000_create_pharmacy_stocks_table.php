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
        Schema::create('pharmacy_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('medication_id')->constrained('medications')->cascadeOnDelete();
            $table->foreignId('medication_strength_id')->nullable()->constrained('medication_strengths')->nullOnDelete();
            $table->decimal('quantity_on_hand', 14, 2)->default(0);
            $table->decimal('reorder_level', 14, 2)->default(0);
            $table->timestamps();

            $table->unique(['unit_id', 'medication_id', 'medication_strength_id'], 'pharmacy_stock_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pharmacy_stocks');
    }
};
