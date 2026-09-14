<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('care_plans', function (Blueprint $table) {
            $table->foreignId('medication_id')->nullable()->after('prescribed_by')->constrained('medications')->nullOnDelete();
            $table->string('frequency')->nullable()->after('title');
        });

        Schema::table('care_plan_occurrences', function (Blueprint $table) {
            $table->string('time_label')->nullable()->after('scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::table('care_plan_occurrences', function (Blueprint $table) {
            $table->dropColumn('time_label');
        });
        Schema::table('care_plans', function (Blueprint $table) {
            $table->dropForeign(['medication_id']);
            $table->dropColumn(['medication_id', 'frequency']);
        });
    }
};
