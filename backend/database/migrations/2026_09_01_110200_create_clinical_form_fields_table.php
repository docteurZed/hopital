<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_form_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinical_form_section_id')->constrained()->cascadeOnDelete();
            $table->string('field_key');
            $table->string('label');
            $table->enum('field_type', ['text', 'long_text', 'integer', 'decimal', 'date', 'time', 'boolean', 'single_choice', 'multiple_choice']);
            $table->string('unit')->nullable();
            $table->json('options')->nullable();
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['clinical_form_section_id', 'field_key']);
            $table->index(['clinical_form_section_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_form_fields');
    }
};
