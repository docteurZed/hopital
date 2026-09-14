<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hospital_beds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hospital_room_id')->constrained()->cascadeOnDelete();
            $table->string('code');
            $table->enum('status', ['available', 'occupied', 'maintenance', 'inactive'])->default('available');
            $table->timestamps();

            $table->unique(['hospital_room_id', 'code']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hospital_beds');
    }
};
