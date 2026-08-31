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
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('prestation_unit_id')
                ->constrained('prestation_units')
                ->restrictOnDelete();

            $table->decimal('quantity', 10, 2)->default(1);

            $table->enum('workflow_status', [
                'created', 'waiting_payment', 'waiting_insurance',
                'ready', 'in_progress', 'completed', 'cancelled'
            ])->default('created');

            // null tant que l'item n'a pas encore ete integre a une facture
            $table->string('billing_status')->nullable()->default(null);

            $table->foreignId('performed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('notes')->nullable();

            $table->timestamp('performed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'workflow_status']);
            $table->index(['billing_status', 'workflow_status']);
            $table->index('performed_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
