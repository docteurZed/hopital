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
        Schema::create('laboratory_specimen_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboratory_specimen_id')->constrained('laboratory_specimens')->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['laboratory_specimen_id', 'order_item_id'], 'lab_specimen_item_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laboratory_specimen_items');
    }
};
