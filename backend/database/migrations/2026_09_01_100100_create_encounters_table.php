<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('encounters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('episode_of_care_id')->constrained('episodes_of_care')->cascadeOnDelete();
            $table->foreignId('visit_id')->nullable()->constrained()->nullOnDelete(); // Lien optionnel vers visit
            $table->enum('type', [
                'initial',           // Première consultation
                'follow_up',         // Contrôle / suivi
                'referral',          // Orientation
                'emergency',         // Urgence
            ])->default('initial');
            $table->enum('status', [
                'scheduled',    // Programmé
                'in_progress',  // En cours
                'completed',    // Terminé
                'cancelled',    // Annulé
            ])->default('scheduled');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['patient_id', 'created_at']);
            $table->index(['episode_of_care_id', 'type']);
            $table->index(['status', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('encounters');
    }
};
