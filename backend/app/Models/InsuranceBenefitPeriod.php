<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InsuranceBenefitPeriod extends Model
{
    protected $fillable = ['insurance_id', 'patient_id', 'period_starts_on', 'period_ends_on', 'ceiling_amount', 'used_amount'];

    protected function casts(): array { return ['period_starts_on' => 'date', 'period_ends_on' => 'date', 'ceiling_amount' => 'decimal:2', 'used_amount' => 'decimal:2']; }

    public function insurance() { return $this->belongsTo(Insurance::class); }
    public function patient() { return $this->belongsTo(Patient::class); }
}