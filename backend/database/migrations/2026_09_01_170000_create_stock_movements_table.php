<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_stock_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('consumable_stock_id')->nullable()->constrained()->cascadeOnDelete();
            $table->enum('movement_type', ['receipt', 'adjustment', 'dispensation', 'issuance']);
            $table->decimal('quantity', 14, 2);
            $table->decimal('quantity_before', 14, 2);
            $table->decimal('quantity_after', 14, 2);
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['pharmacy_stock_id', 'occurred_at']);
            $table->index(['consumable_stock_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
