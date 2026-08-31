<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('laboratory_result_items', function (Blueprint $table) {
            $table->decimal('reference_min', 14, 4)->nullable()->after('normal_range');
            $table->decimal('reference_max', 14, 4)->nullable()->after('reference_min');
            $table->text('reference_text')->nullable()->after('reference_max');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('laboratory_result_items', function (Blueprint $table) {
            $table->dropColumn(['reference_min', 'reference_max', 'reference_text']);
        });
    }
};