<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('encounter_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_encounter_id')->constrained('encounters')->cascadeOnDelete();
            $table->foreignId('target_encounter_id')->constrained('encounters')->cascadeOnDelete();
            $table->enum('link_type', [
                'follow_up',    // Contrôle / suivi de
                'referral',     // Orientation vers
                'consultation', // Consultation complémentaire
            ])->default('follow_up');
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->unique(['source_encounter_id', 'target_encounter_id']);
            $table->index(['link_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('encounter_links');
    }
};
