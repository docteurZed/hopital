<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insurance_authorizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('insurance_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('visit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('encounter_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference')->unique();
            $table->string('status')->default('requested');
            $table->decimal('requested_amount', 14, 2)->nullable();
            $table->decimal('approved_amount', 14, 2)->nullable();
            $table->decimal('consumed_amount', 14, 2)->default(0);
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['patient_id', 'insurance_id', 'status']);
        });

        Schema::create('insurance_benefit_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('insurance_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->date('period_starts_on');
            $table->date('period_ends_on');
            $table->decimal('ceiling_amount', 14, 2);
            $table->decimal('used_amount', 14, 2)->default(0);
            $table->timestamps();
            $table->unique(['insurance_id', 'patient_id', 'period_starts_on']);
        });

        Schema::table('prestation_unit_prices', function (Blueprint $table) {
            $table->boolean('requires_prior_authorization')->default(false)->after('coverage_value');
        });

        Schema::table('billings', function (Blueprint $table) {
            $table->foreignId('insurance_authorization_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('insurance_benefit_period_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('billings', function (Blueprint $table) { $table->dropConstrainedForeignId('insurance_authorization_id'); $table->dropConstrainedForeignId('insurance_benefit_period_id'); });
        Schema::table('prestation_unit_prices', function (Blueprint $table) { $table->dropColumn('requires_prior_authorization'); });
        Schema::dropIfExists('insurance_benefit_periods');
        Schema::dropIfExists('insurance_authorizations');
    }
};