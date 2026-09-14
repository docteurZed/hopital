<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Historical consultations retain their fixed clinical columns and no template link.
    }

    public function down(): void
    {
        // No historical data is removed on rollback.
    }
};
