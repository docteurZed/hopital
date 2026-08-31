<?php

namespace App\Listeners;

use App\Enums\ModuleTypeEnum;
use App\Events\OrderItemReadyForExecution;
use App\Services\Clinical\CareModuleHandler;
use App\Services\Clinical\ConsultationModuleHandler;
use App\Services\Clinical\HospitalizationModuleHandler;
use App\Services\Clinical\ImagingModuleHandler;
use App\Services\Clinical\LaboratoryModuleHandler;

class RouteOrderItemToClinicalModule
{
    public function __construct(
        private readonly ConsultationModuleHandler $consultation,
        private readonly LaboratoryModuleHandler $laboratory,
        private readonly ImagingModuleHandler $imaging,
        private readonly CareModuleHandler $care,
        private readonly HospitalizationModuleHandler $hospitalization,
    ) {}

    public function handle(OrderItemReadyForExecution $event): void
    {
        $item = $event->orderItem;
        $item->loadMissing('prestationUnit.prestation');

        $moduleType = $item->prestationUnit?->prestation?->module_type;
        $moduleType = $moduleType instanceof ModuleTypeEnum ? $moduleType : ModuleTypeEnum::tryFrom((string) $moduleType);

        match ($moduleType) {
            ModuleTypeEnum::CONSULTATION => $this->consultation->initiate($item),
            ModuleTypeEnum::LABORATORY => $this->laboratory->initiate($item),
            ModuleTypeEnum::IMAGING => $this->imaging->initiate($item),
            ModuleTypeEnum::CARE => $this->care->initiate($item),
            ModuleTypeEnum::HOSPITALIZATION => $this->hospitalization->initiate($item),
            default => null,
        };
    }
}