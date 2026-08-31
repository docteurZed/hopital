<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_parameters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prestation_id')->constrained()->cascadeOnDelete();
            $table->string('field_key');
            $table->string('label');
            $table->enum('field_type', ['text', 'number', 'boolean', 'select'])->default('text');
            $table->json('options')->nullable();
            $table->string('unit', 50)->nullable();
            $table->decimal('reference_min', 12, 3)->nullable();
            $table->decimal('reference_max', 12, 3)->nullable();
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['prestation_id', 'field_key']);
            $table->index(['prestation_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_parameters');
    }
};