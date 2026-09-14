<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laboratory_result_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboratory_result_id')->constrained()->cascadeOnDelete();
            $table->enum('action', ['saved', 'validated']);
            $table->text('conclusion')->nullable();
            $table->json('items_snapshot')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['laboratory_result_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laboratory_result_revisions');
    }
};
