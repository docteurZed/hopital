<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinical_form_templates', function (Blueprint $table): void {
            $table->dropColumn('version');
        });
    }

    public function down(): void
    {
        Schema::table('clinical_form_templates', function (Blueprint $table): void {
            $table->unsignedInteger('version')->default(1)->after('name');
        });
    }
};
