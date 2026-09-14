<?php

namespace App\Services\Clinical;

use App\Models\OrderItem;

class LaboratoryModuleHandler implements ClinicalModuleHandler
{
    public function initiate(OrderItem $item): void
    {
        // A laboratory workflow begins when a specimen is collected; creating a result here
        // would incorrectly represent an uncollected sample as an analysis in progress.
    }
}