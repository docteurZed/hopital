<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_parameter_ranges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_parameter_id')->constrained()->cascadeOnDelete();
            $table->enum('gender', ['male', 'female', 'both'])->default('both');
            $table->unsignedInteger('min_age_days')->nullable();
            $table->unsignedInteger('max_age_days')->nullable();
            $table->decimal('reference_min', 12, 3)->nullable();
            $table->decimal('reference_max', 12, 3)->nullable();
            $table->string('reference_text', 255)->nullable();
            $table->timestamps();

            $table->index(['exam_parameter_id', 'gender']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_parameter_ranges');
    }
};