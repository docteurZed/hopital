<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_items', function (Blueprint $table) {
            $table->foreignId('order_item_id')->nullable()->change();
            $table->foreignId('medication_id')->nullable()->after('order_item_id')->constrained('medications')->nullOnDelete();
            $table->foreignId('consumable_id')->nullable()->after('medication_id')->constrained('consumables')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('billing_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('medication_id');
            $table->dropConstrainedForeignId('consumable_id');
            $table->foreignId('order_item_id')->nullable(false)->change();
        });
    }
};
