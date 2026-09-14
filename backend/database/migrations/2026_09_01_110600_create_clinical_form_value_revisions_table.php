<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_form_value_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinical_form_value_id')->constrained()->cascadeOnDelete();
            $table->enum('action', ['created', 'updated', 'cleared']);
            $table->text('value_text')->nullable();
            $table->decimal('value_decimal', 16, 4)->nullable();
            $table->boolean('value_boolean')->nullable();
            $table->date('value_date')->nullable();
            $table->time('value_time')->nullable();
            $table->json('value_json')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('changed_at');
            $table->timestamps();

            $table->index(['clinical_form_value_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_form_value_revisions');
    }
};
