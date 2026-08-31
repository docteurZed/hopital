<?php

use App\Enums\ModuleTypeEnum;
use App\Enums\PrestationTypeEnum;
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
        Schema::dropIfExists('prestations');

        Schema::create('prestations', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();

            $table->string('name');
            $table->enum('type', PrestationTypeEnum::values());
            $table->enum('module_type', ModuleTypeEnum::values())->default('none');
            $table->text('description')->nullable();

            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prestations');
    }
};
