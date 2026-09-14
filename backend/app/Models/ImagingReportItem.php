<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImagingReportItem extends Model
{
    protected $fillable = [
        'imaging_report_id',
        'parameter_id',
        'parameter_key',
        'parameter_label',
        'value',
        'unit',
    ];

    public function imagingReport()
    {
        return $this->belongsTo(ImagingReport::class);
    }
}
