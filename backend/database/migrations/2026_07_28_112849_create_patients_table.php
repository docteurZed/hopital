<?php

use App\Enums\UserGenderEnum;
use App\Enums\MaritalStatusEnum;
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
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();

            $table->enum('gender', UserGenderEnum::values())->nullable();

            $table->string('first_name');
            $table->string('last_name');

            $table->date('birth_date')->nullable();
            $table->boolean('uncertain_birth_date')->default(false);
            $table->unsignedTinyInteger('estimated_age')->nullable();

            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->text('address')->nullable();

            $table->string('profession')->nullable();
            $table->enum('marital_status', MaritalStatusEnum::values())->nullable();

            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone')->nullable();
            $table->string('emergency_contact_relationship')->nullable();

            $table->timestamps();

            $table->index('reference');
            $table->index(['last_name', 'first_name']);
            $table->index('phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
