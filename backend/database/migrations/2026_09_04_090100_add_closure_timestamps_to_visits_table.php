<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->timestamp('clinical_closed_at')->nullable()->after('closed_at');
            $table->timestamp('administrative_closed_at')->nullable()->after('clinical_closed_at');
            $table->timestamp('financial_closed_at')->nullable()->after('administrative_closed_at');
        });
    }

    public function down(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->dropColumn(['clinical_closed_at', 'administrative_closed_at', 'financial_closed_at']);
        });
    }
};