<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('care_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('encounter_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('prescribed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('instructions')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('care_plan_occurrences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('care_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('care_execution_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamp('scheduled_at');
            $table->string('status')->default('planned');
            $table->string('dose')->nullable();
            $table->text('instructions')->nullable();
            $table->timestamps();
            $table->unique(['care_plan_id', 'scheduled_at']);
            $table->index(['status', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('care_plan_occurrences');
        Schema::dropIfExists('care_plans');
    }
};