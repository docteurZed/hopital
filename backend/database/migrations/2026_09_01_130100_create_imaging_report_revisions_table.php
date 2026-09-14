<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imaging_report_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('imaging_report_id')->constrained()->cascadeOnDelete();
            $table->enum('action', ['saved', 'validated']);
            $table->longText('report')->nullable();
            $table->json('attachments')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['imaging_report_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imaging_report_revisions');
    }
};
