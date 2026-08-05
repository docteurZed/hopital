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
        Schema::create('medical_infos', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();

            $table->string('label');
            $table->enum('type', [
                'text',
                'long_text',
                'number',
                'boolean',
                'date',
                'select',
                'multi_select'
            ])->default('text');

            $table->json('options')->nullable();
            $table->boolean('is_active')->default(true);

            $table->string('group')->nullable();

            $table->timestamps();

            $table->index(['code', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medical_infos');
    }
};
