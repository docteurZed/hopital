<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hospitalizations', function (Blueprint $table) {
            $table->foreignId('hospital_bed_id')->nullable()->after('order_item_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('hospitalizations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('hospital_bed_id');
        });
    }
};
