<?php

namespace App\Services\Admin;

use App\Models\Holiday;
use App\Models\PrestationUnitPrice;
use App\Models\Setting;
use Carbon\Carbon;

class PricingService
{
    public function resolveContext(?Carbon $at = null): string
    {
        $date = ($at ?? now())->copy();

        if (Holiday::isHoliday($date)) {
            return 'holiday';
        }

        if ($this->isWeekend($date)) {
            return 'weekend';
        }

        $hours = $this->establishmentHours();
        $dayStart = $hours['day_start'];
        $dayEnd = $hours['day_end'];

        $time = $date->format('H:i');
        if ($time < $dayStart || $time >= $dayEnd) {
            return 'night';
        }

        return 'day';
    }

    public function resolvePrice(int $prestationUnitId, ?int $insuranceId, ?Carbon $at = null): ?PrestationUnitPrice
    {
        $context = $this->resolveContext($at);
        $contexts = array_values(array_unique([$context, 'unique']));

        if ($insuranceId) {
            $insurancePrice = PrestationUnitPrice::query()
                ->where('prestation_unit_id', $prestationUnitId)
                ->where('insurance_id', $insuranceId)
                ->whereIn('context', $contexts)
                ->orderByRaw("CASE WHEN context = ? THEN 0 ELSE 1 END", [$context])
                ->first();

            if ($insurancePrice) {
                return $insurancePrice;
            }
        }

        $basePrice = PrestationUnitPrice::query()
            ->where('prestation_unit_id', $prestationUnitId)
            ->whereNull('insurance_id')
            ->whereIn('context', $contexts)
            ->orderByRaw("CASE WHEN context = ? THEN 0 ELSE 1 END", [$context])
            ->first();

        if ($basePrice) {
            return $basePrice;
        }

        return PrestationUnitPrice::query()
            ->where('prestation_unit_id', $prestationUnitId)
            ->latest('id')
            ->first();
    }

    protected function isWeekend(Carbon $date): bool
    {
        return $date->isWeekend();
    }

    protected function establishmentHours(): array
    {
        $dayStart = Setting::query()
            ->where('group', 'establishment')
            ->where('key', 'hours.day_start')
            ->value('value');

        $dayEnd = Setting::query()
            ->where('group', 'establishment')
            ->where('key', 'hours.day_end')
            ->value('value');

        $dayStart = $dayStart ?: config('app.establishment.hours.day_start', '08:00');
        $dayEnd = $dayEnd ?: config('app.establishment.hours.day_end', '18:00');

        return [
            'day_start' => $this->normalizeTime($dayStart),
            'day_end' => $this->normalizeTime($dayEnd),
        ];
    }

    protected function normalizeTime(string $value): string
    {
        $time = trim($value);
        if (!preg_match('/^\d{1,2}:\d{2}$/', $time)) {
            return '08:00';
        }

        [$hour, $minute] = array_map('intval', explode(':', $time));
        $hour = max(0, min(23, $hour));
        $minute = max(0, min(59, $minute));

        return sprintf('%02d:%02d', $hour, $minute);
    }
}
