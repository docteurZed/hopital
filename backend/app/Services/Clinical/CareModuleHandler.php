<?php

namespace App\Services\Clinical;

use App\Enums\CareExecutionStatusEnum;
use App\Models\CareExecution;
use App\Models\OrderItem;

class CareModuleHandler implements ClinicalModuleHandler
{
    public function initiate(OrderItem $item): void
    {
        CareExecution::query()->firstOrCreate(
            ['order_item_id' => $item->id],
            ['status' => CareExecutionStatusEnum::PLANNED->value],
        );
    }
}