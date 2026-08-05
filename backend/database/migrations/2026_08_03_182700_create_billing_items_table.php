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
        Schema::create('billing_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_id')->constrained('billings')->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained('order_items')->restrictOnDelete();
            $table->foreignId('prestation_unit_price_id')->nullable()->constrained('prestation_unit_prices')->nullOnDelete();
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->decimal('gross_amount', 14, 2)->default(0);
            $table->foreignId('insurance_id')->nullable()->constrained('insurances')->nullOnDelete();
            $table->decimal('insurance_rate', 7, 2)->default(0);
            $table->decimal('insurance_amount', 14, 2)->default(0);
            $table->decimal('patient_amount', 14, 2)->default(0);
            $table->enum('status', ['unpaid', 'partially_paid', 'paid', 'exempted'])->default('unpaid');
            $table->timestamps();

            $table->unique(['billing_id', 'order_item_id']);
            $table->index(['billing_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('billing_items');
    }
};
