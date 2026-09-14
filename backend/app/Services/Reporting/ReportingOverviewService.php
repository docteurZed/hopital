<?php

namespace App\Services\Reporting;

use App\Enums\BillingDocumentStatusEnum;
use App\Enums\ModuleTypeEnum;
use App\Enums\OrderItemWorkflowStatusEnum;
use App\Models\Billing;
use App\Models\CareExecution;
use App\Models\Consultation;
use App\Models\HospitalBed;
use App\Models\Hospitalization;
use App\Models\ImagingReport;
use App\Models\LaboratoryResult;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Visit;
use App\Models\User;
use Carbon\CarbonPeriod;

class ReportingOverviewService
{
    public function __construct(private readonly ReportingFilterResolver $filters) {}

    public function overview(array $input = [], ?User $user = null): array
    {
        $filter = $this->filters->resolve($input);
        $from = $filter['from'];
        $to = $filter['to'];
        $unitId = $filter['unit_id'];

        $clinicalItems = fn (string $module) => OrderItem::query()
            ->whereHas('prestationUnit.prestation', fn ($query) => $query->where('module_type', $module))
            ->when($unitId, fn ($query) => $query->whereHas('order', fn ($order) => $order->where('unit_id', $unitId)));

        $trendFrom = $from->startOfMonth();
        $trendTo = $to->endOfMonth();
        $months = [];
        foreach (CarbonPeriod::create($trendFrom, '1 month', $trendTo) as $month) {
            $monthStart = $month->startOfMonth();
            $monthEnd = $month->endOfMonth();
            $months[] = [
                'label' => $monthStart->format('M Y'),
                'patients' => Patient::query()->whereBetween('created_at', [$monthStart, $monthEnd])->count(),
                'visits' => Visit::query()->whereBetween('arrival_at', [$monthStart, $monthEnd])->count(),
            ];
        }

        return [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'patients_created' => Patient::query()->whereBetween('created_at', [$from, $to])->count(),
            'visits_opened' => Visit::query()->whereBetween('arrival_at', [$from, $to])->count(),
            'consultations_completed' => $clinicalItems(ModuleTypeEnum::CONSULTATION->value)->where('workflow_status', OrderItemWorkflowStatusEnum::COMPLETED->value)->whereBetween('performed_at', [$from, $to])->count(),
            'laboratory_validated' => LaboratoryResult::query()->whereBetween('validated_at', [$from, $to])->when($unitId, fn ($query) => $query->whereHas('orderItem.order', fn ($order) => $order->where('unit_id', $unitId)))->count(),
            'imaging_validated' => ImagingReport::query()->whereBetween('validated_at', [$from, $to])->when($unitId, fn ($query) => $query->whereHas('orderItem.order', fn ($order) => $order->where('unit_id', $unitId)))->count(),
            'cares_completed' => CareExecution::query()->whereBetween('completed_at', [$from, $to])->when($unitId, fn ($query) => $query->whereHas('orderItem.order', fn ($order) => $order->where('unit_id', $unitId)))->count(),
            'hospitalized_now' => Hospitalization::query()->where('status', 'admitted')->count(),
            'beds' => [
                'total' => HospitalBed::query()->count(),
                'available' => HospitalBed::query()->where('status', 'available')->count(),
                'occupied' => HospitalBed::query()->where('status', 'occupied')->count(),
                'unavailable' => HospitalBed::query()->whereIn('status', ['maintenance', 'inactive'])->count(),
            ],
            'billed_amount' => (float) Billing::query()->where('status', '!=', BillingDocumentStatusEnum::CANCELLED->value)->whereBetween('created_at', [$from, $to])->sum('total_amount'),
            'collected_amount' => (float) Payment::query()->whereBetween('paid_at', [$from, $to])->sum('amount'),
            'receivables' => (float) Billing::query()->where('status', '!=', BillingDocumentStatusEnum::CANCELLED->value)->sum('balance_due'),
            'trends' => ['monthly' => $months],
        ];
    }
}
