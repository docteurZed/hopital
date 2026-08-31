<?php

namespace App\Services\Clinical;

use App\Models\Consultation;
use App\Models\OrderItem;

class ConsultationModuleHandler implements ClinicalModuleHandler
{
    public function initiate(OrderItem $item): void
    {
        Consultation::query()->firstOrCreate(['order_item_id' => $item->id]);
    }
}