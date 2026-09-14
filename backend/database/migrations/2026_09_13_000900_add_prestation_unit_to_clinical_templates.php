<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinical_form_templates', function (Blueprint $table): void {
            $table->foreignId('prestation_unit_id')->nullable()->after('unit_id')->constrained('prestation_units')->nullOnDelete();
        });

        Schema::table('clinical_form_templates', function (Blueprint $table): void {
            $table->dropUnique('clinical_form_templates_unit_module_unique');
            $table->unique(['prestation_unit_id', 'module_type'], 'clinical_templates_prestation_module_unique');
            $table->index(['unit_id', 'module_type']);
        });
    }

    public function down(): void
    {
        Schema::table('clinical_form_templates', function (Blueprint $table): void {
            $table->dropUnique('clinical_templates_prestation_module_unique');
            $table->dropIndex(['unit_id', 'module_type']);
            $table->unique(['unit_id', 'module_type'], 'clinical_form_templates_unit_module_unique');
            $table->dropForeign(['prestation_unit_id']);
            $table->dropColumn('prestation_unit_id');
        });
    }
};
