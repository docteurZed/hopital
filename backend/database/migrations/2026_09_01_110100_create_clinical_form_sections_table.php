<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_form_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinical_form_template_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['clinical_form_template_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_form_sections');
    }
};
