<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_medical_information_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('medical_information_definition_id')->constrained('medical_infos')->restrictOnDelete();
            $table->json('value')->nullable();
            $table->text('comment')->nullable();
            $table->timestamp('recorded_at')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['patient_id', 'medical_information_definition_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_medical_information_values');
    }
};
