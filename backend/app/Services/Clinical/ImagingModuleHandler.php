<?php

namespace App\Services\Clinical;

use App\Models\ImagingReport;
use App\Models\OrderItem;

class ImagingModuleHandler implements ClinicalModuleHandler
{
    public function initiate(OrderItem $item): void
    {
        ImagingReport::query()->firstOrCreate(['order_item_id' => $item->id]);
    }
}