<?php

namespace App\Models;

use App\Enums\LaboratorySpecimenStatusEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LaboratorySpecimen extends Model
{
    protected $fillable = [
        'visit_id',
        'reference',
        'type',
        'container',
        'collected_by',
        'collected_at',
        'received_at',
        'status',
        'notes',
    ];

    public function casts(): array
    {
        return [
            'collected_at' => 'datetime',
            'received_at' => 'datetime',
            'status' => LaboratorySpecimenStatusEnum::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $specimen): void {
            if (empty($specimen->reference)) {
                $specimen->reference = self::generateReference();
            }
        });
    }

    protected static function generateReference(): string
    {
        $year = now()->format('Y');
        $last = self::query()
            ->where('reference', 'like', "SPC-{$year}-%")
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('reference');

        $next = 1;
        if ($last) {
            $suffix = Str::afterLast($last, '-');
            if (ctype_digit($suffix)) {
                $next = (int) $suffix + 1;
            }
        }

        return sprintf('SPC-%s-%05d', $year, $next);
    }

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function collector()
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    public function orderItems()
    {
        return $this->belongsToMany(
            OrderItem::class,
            'laboratory_specimen_items',
            'laboratory_specimen_id',
            'order_item_id'
        )->withTimestamps();
    }
}
