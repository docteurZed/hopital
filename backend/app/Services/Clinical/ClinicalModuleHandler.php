<?php

namespace App\Services\Clinical;

use App\Models\OrderItem;

interface ClinicalModuleHandler
{
    public function initiate(OrderItem $item): void;
}