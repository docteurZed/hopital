<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_form_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clinical_form_field_id')->constrained()->restrictOnDelete();
            $table->text('value_text')->nullable();
            $table->decimal('value_decimal', 16, 4)->nullable();
            $table->boolean('value_boolean')->nullable();
            $table->date('value_date')->nullable();
            $table->time('value_time')->nullable();
            $table->json('value_json')->nullable();
            $table->timestamps();

            $table->unique(['consultation_id', 'clinical_form_field_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_form_values');
    }
};
