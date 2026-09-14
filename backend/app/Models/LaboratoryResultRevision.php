<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaboratoryResultRevision extends Model
{
    protected $fillable = ['laboratory_result_id', 'action', 'conclusion', 'items_snapshot', 'recorded_by', 'recorded_at'];

    protected function casts(): array
    {
        return ['items_snapshot' => 'array', 'recorded_at' => 'datetime'];
    }

    public function result()
    {
        return $this->belongsTo(LaboratoryResult::class, 'laboratory_result_id');
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
