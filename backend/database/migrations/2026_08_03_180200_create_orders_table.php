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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->nullOnDelete();
            
            $table->string('reference')->unique();
            $table->enum('priority', ['routine', 'urgent'])->default('routine');
            $table->enum('status', [
                'draft', 'requested', 'in_progress',
                'completed', 'cancelled'
            ])->default('requested');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['visit_id', 'priority']);
            $table->index(['unit_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
