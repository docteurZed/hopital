<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('care_executions', function (Blueprint $table) {
            $table->text('patient_complaint')->nullable()->after('details');
            $table->index('patient_complaint');
        });
    }

    public function down(): void
    {
        Schema::table('care_executions', function (Blueprint $table) {
            $table->dropIndex(['patient_complaint']);
            $table->dropColumn('patient_complaint');
        });
    }
};
