<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImagingReportRevision extends Model
{
    protected $fillable = ['imaging_report_id', 'action', 'report', 'attachments', 'recorded_by', 'recorded_at'];

    protected function casts(): array
    {
        return ['attachments' => 'array', 'recorded_at' => 'datetime'];
    }

    public function reportRecord()
    {
        return $this->belongsTo(ImagingReport::class, 'imaging_report_id');
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
