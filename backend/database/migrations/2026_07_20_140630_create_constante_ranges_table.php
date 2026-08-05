<?php

use App\Enums\UserGenderEnum;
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
        Schema::create('constante_ranges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('constante_id')->constrained('constantes')->cascadeOnDelete();

            $table->enum('gender', ['male', 'female', 'both'])
                ->default('both');

            $table->enum('period', ['postnatal', 'fetal'])
                ->default('postnatal');

            $table->unsignedInteger('min_age_days')->default(0);
            $table->unsignedInteger('max_age_days')->nullable();
            $table->enum('reference_type', ['range', 'value'])
                ->default('range');

            $table->decimal('reference_value', 10, 2)->nullable();
            $table->decimal('reference_min', 10, 2)->nullable();
            $table->decimal('reference_max', 10, 2)->nullable();
            $table->timestamps();

            $table->index([
                'constante_id',
                'gender',
                'min_age_days',
                'max_age_days'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('constante_ranges');
    }
};
