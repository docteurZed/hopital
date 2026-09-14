<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('care_executions', function (Blueprint $table): void {
            $table->foreignId('clinical_form_template_id')->nullable()->after('order_item_id')->constrained('clinical_form_templates')->nullOnDelete();
        });

        Schema::create('care_execution_form_values', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('care_execution_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clinical_form_field_id')->constrained()->restrictOnDelete();
            $table->text('value_text')->nullable();
            $table->decimal('value_decimal', 16, 4)->nullable();
            $table->boolean('value_boolean')->nullable();
            $table->date('value_date')->nullable();
            $table->time('value_time')->nullable();
            $table->json('value_json')->nullable();
            $table->timestamps();
            $table->unique(['care_execution_id', 'clinical_form_field_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('care_execution_form_values');
        Schema::table('care_executions', function (Blueprint $table): void {
            $table->dropForeign(['clinical_form_template_id']);
            $table->dropColumn('clinical_form_template_id');
        });
    }
};
