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
        Schema::create('medication_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medication_id')
                ->constrained('medications')
                ->cascadeOnDelete();
            $table->foreignId('medication_packaging_id')
                ->constrained('medication_packagings')
                ->cascadeOnDelete();
            $table->foreignId('insurance_id')
                ->nullable()
                ->constrained()
                ->onDelete('cascade');

            $table->decimal('price', 10, 2);
            $table->decimal('pbr', 10, 2)->nullable();

            $table->enum('coverage_type', ['percentage', 'fixed_amount'])->nullable();
            $table->decimal('coverage_value', 10, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Run the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medication_prices');
    }
};
