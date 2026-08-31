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
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeign(['prestation_unit_id']);
            $table->foreignId('prestation_unit_id')->nullable()->change();
            $table->foreign('prestation_unit_id')->references('id')->on('prestation_units')->restrictOnDelete();
            $table->foreignId('prescription_item_id')->nullable()->after('prestation_unit_id')->constrained('prescription_items')->nullOnDelete();
            $table->unique('prescription_item_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropUnique(['prescription_item_id']);
            $table->dropConstrainedForeignId('prescription_item_id');
            $table->dropForeign(['prestation_unit_id']);
            $table->foreignId('prestation_unit_id')->nullable(false)->change();
            $table->foreign('prestation_unit_id')->references('id')->on('prestation_units')->restrictOnDelete();
        });
    }
};