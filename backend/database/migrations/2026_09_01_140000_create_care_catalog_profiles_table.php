<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('care_catalog_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prestation_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('category')->nullable();
            $table->unsignedSmallInteger('default_duration_days')->nullable();
            $table->string('default_frequency')->nullable();
            $table->json('default_schedule_times')->nullable();
            $table->text('default_instructions')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('care_catalog_profiles');
    }
};
