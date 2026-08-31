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
        Schema::create('medications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medication_brand_id')
                ->constrained()
                ->onDelete('cascade');
            $table->foreignId('medication_dci_id')
                ->constrained()
                ->onDelete('cascade');
            $table->foreignId('medication_form_id')
                ->constrained()
                ->onDelete('cascade');
            $table->foreignId('medication_route_id')
                ->constrained()
                ->onDelete('cascade');

            $table->string('code')->nullable()->unique();

            $table->string('dose')->nullable();

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['medication_dci_id', 'medication_form_id']);
            $table->index('medication_brand_id');
            $table->index('medication_route_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medications');
    }
};
