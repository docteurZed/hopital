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
        Schema::create('prestation_unit_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prestation_unit_id')
                ->constrained()
                ->onDelete('cascade');
            $table->foreignId('insurance_id')
                ->nullable()
                ->constrained()
                ->onDelete('cascade');

            $table->enum('context', [
                'unique',
                'day',
                'night',
                'weekend',
                'holiday'
            ])->default('unique');

            $table->decimal('price', 10, 2);
            $table->decimal('pbr', 10, 2)->nullable();

            $table->enum('coverage_type', ['percentage', 'fixed_amount'])->nullable();
            $table->decimal('coverage_value', 10, 2)->nullable();

            $table->timestamps();

            $table->unique(['prestation_unit_id', 'insurance_id', 'context']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prestation_unit_prices');
    }
};
