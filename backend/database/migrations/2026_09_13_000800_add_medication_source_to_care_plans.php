<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('care_plans', function (Blueprint $table): void {
            $table->string('medication_source')->nullable()->after('medication_id');
        });
    }

    public function down(): void
    {
        Schema::table('care_plans', function (Blueprint $table): void {
            $table->dropColumn('medication_source');
        });
    }
};
