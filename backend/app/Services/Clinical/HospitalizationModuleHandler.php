<?php

namespace App\Services\Clinical;

use App\Enums\HospitalizationStatusEnum;
use App\Models\Hospitalization;
use App\Models\OrderItem;

class HospitalizationModuleHandler implements ClinicalModuleHandler
{
    public function initiate(OrderItem $item): void
    {
        $item->loadMissing('order');

        Hospitalization::query()->firstOrCreate(
            ['order_item_id' => $item->id],
            [
                'visit_id' => $item->order->visit_id,
                'status' => HospitalizationStatusEnum::ADMITTED->value,
                'admitted_at' => now(),
            ],
        );
    }
}