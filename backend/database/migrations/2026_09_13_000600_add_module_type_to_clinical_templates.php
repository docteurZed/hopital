<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinical_form_templates', function (Blueprint $table): void {
            $table->string('module_type')->default('consultation')->after('unit_id');
        });

        Schema::table('clinical_form_templates', function (Blueprint $table): void {
            $table->dropUnique('clinical_form_templates_unit_id_unique');
            $table->unique(['unit_id', 'module_type'], 'clinical_form_templates_unit_module_unique');
        });
    }

    public function down(): void
    {
        Schema::table('clinical_form_templates', function (Blueprint $table): void {
            $table->dropUnique('clinical_form_templates_unit_module_unique');
            $table->unique('unit_id', 'clinical_form_templates_unit_id_unique');
            $table->dropColumn('module_type');
        });
    }
};
