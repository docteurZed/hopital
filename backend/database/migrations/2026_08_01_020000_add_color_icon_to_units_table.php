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
        Schema::table('units', function (Blueprint $table) {
            if (!Schema::hasColumn('units', 'code')) {
                $table->string('code')->nullable()->after('name');
            }
            if (!Schema::hasColumn('units', 'color')) {
                $table->string('color', 20)->nullable()->after('description');
            }
            if (!Schema::hasColumn('units', 'icon')) {
                $table->string('icon', 50)->nullable()->after('color');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $columns = [];

            if (Schema::hasColumn('units', 'code')) {
                $columns[] = 'code';
            }
            if (Schema::hasColumn('units', 'color')) {
                $columns[] = 'color';
            }
            if (Schema::hasColumn('units', 'icon')) {
                $columns[] = 'icon';
            }

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
