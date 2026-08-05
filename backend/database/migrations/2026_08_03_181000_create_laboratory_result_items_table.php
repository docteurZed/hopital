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
        Schema::create('laboratory_result_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboratory_result_id')->constrained('laboratory_results')->cascadeOnDelete();
            $table->string('analyte_name');
            $table->string('value')->nullable();
            $table->string('unit')->nullable();
            $table->string('normal_range')->nullable();
            $table->boolean('is_abnormal')->default(false);
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->index(['laboratory_result_id', 'is_abnormal']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laboratory_result_items');
    }
};
