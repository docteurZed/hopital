<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dispensations', function (Blueprint $table) {
            $table->foreignId('prescription_id')->nullable()->change();
            $table->foreignId('visit_id')->nullable()->after('prescription_id')->constrained('visits')->nullOnDelete();
        });

        // Retro-remplit visit_id des dispensations existantes a partir de leur prescription.
        \Illuminate\Support\Facades\DB::statement(
            'UPDATE dispensations SET visit_id = (SELECT visit_id FROM prescriptions WHERE prescriptions.id = dispensations.prescription_id) WHERE prescription_id IS NOT NULL'
        );
    }

    public function down(): void
    {
        Schema::table('dispensations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('visit_id');
            $table->foreignId('prescription_id')->nullable(false)->change();
        });
    }
};
