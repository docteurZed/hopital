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
        Schema::create('consultation_constantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained('consultations')->cascadeOnDelete();
            $table->foreignId('constante_id')->constrained('constantes')->restrictOnDelete();
            $table->string('value')->nullable();
            $table->string('unit')->nullable();
            $table->string('normality_status')->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['consultation_id', 'constante_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('consultation_constantes');
    }
};
