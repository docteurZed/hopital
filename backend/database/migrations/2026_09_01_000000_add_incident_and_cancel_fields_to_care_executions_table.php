<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('care_executions', function (Blueprint $table) {
            $table->string('dose')->nullable()->after('details');
            $table->boolean('has_incident')->default(false)->after('dose');
            $table->text('incident_notes')->nullable()->after('has_incident');
            $table->foreignId('cancelled_by')->nullable()->after('incident_notes')->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable()->after('cancelled_by');
            $table->string('cancellation_reason')->nullable()->after('cancelled_at');
        });
    }

    public function down(): void
    {
        Schema::table('care_executions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn(['dose', 'has_incident', 'incident_notes', 'cancelled_at', 'cancellation_reason']);
        });
    }
};
