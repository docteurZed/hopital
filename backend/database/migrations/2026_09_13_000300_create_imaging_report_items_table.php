<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imaging_report_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('imaging_report_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('parameter_id')->nullable();
            $table->string('parameter_key');
            $table->string('parameter_label');
            $table->text('value')->nullable();
            $table->string('unit')->nullable();
            $table->timestamps();

            $table->index(['imaging_report_id', 'parameter_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imaging_report_items');
    }
};
