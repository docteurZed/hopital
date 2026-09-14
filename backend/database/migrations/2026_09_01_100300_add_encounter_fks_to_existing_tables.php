<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ajouter encounter_id à visits
        Schema::table('visits', function (Blueprint $table) {
            $table->foreignId('encounter_id')->nullable()->after('patient_id')->constrained('encounters')->nullOnDelete();
            $table->index(['encounter_id']);
        });

        // Ajouter encounter_id à consultations
        Schema::table('consultations', function (Blueprint $table) {
            $table->foreignId('encounter_id')->nullable()->after('order_item_id')->constrained('encounters')->nullOnDelete();
            $table->index(['encounter_id']);
        });

        // Ajouter encounter_id à orders
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('encounter_id')->nullable()->after('visit_id')->constrained('encounters')->nullOnDelete();
            $table->index(['encounter_id']);
        });

        // Ajouter encounter_id à order_items
        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('encounter_id')->nullable()->after('order_id')->constrained('encounters')->nullOnDelete();
            $table->index(['encounter_id']);
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeignKeyIfExists(['encounter_id']);
            $table->dropIndex(['encounter_id']);
            $table->dropColumn('encounter_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeignKeyIfExists(['encounter_id']);
            $table->dropIndex(['encounter_id']);
            $table->dropColumn('encounter_id');
        });

        Schema::table('consultations', function (Blueprint $table) {
            $table->dropForeignKeyIfExists(['encounter_id']);
            $table->dropIndex(['encounter_id']);
            $table->dropColumn('encounter_id');
        });

        Schema::table('visits', function (Blueprint $table) {
            $table->dropForeignKeyIfExists(['encounter_id']);
            $table->dropIndex(['encounter_id']);
            $table->dropColumn('encounter_id');
        });
    }
};
