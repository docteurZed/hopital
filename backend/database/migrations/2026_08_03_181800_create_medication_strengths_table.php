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
        Schema::create('medication_strengths', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medication_id')->constrained('medications')->cascadeOnDelete();
            $table->foreignId('medication_form_id')->nullable()->constrained('medication_forms')->nullOnDelete();
            $table->string('strength');
            $table->timestamps();

            $table->unique(['medication_id', 'medication_form_id', 'strength'], 'medication_strength_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medication_strengths');
    }
};
