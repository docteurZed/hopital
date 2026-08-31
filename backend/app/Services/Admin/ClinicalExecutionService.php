<?php

namespace App\Services\Admin;

use App\Enums\CareExecutionStatusEnum;
use App\Enums\OrderItemWorkflowStatusEnum;
use App\Enums\ModuleTypeEnum;
use App\Enums\OrderTypeEnum;
use App\Models\CareExecution;
use App\Models\Consultation;
use App\Models\LaboratoryResult;
use App\Models\LaboratorySpecimen;
use App\Models\User;
use App\Models\Visit;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClinicalExecutionService
{
    private readonly ConstanteRangeResolver $constanteRangeResolver;
    private readonly ExamParameterRangeResolver $examParameterRangeResolver;

    public function __construct(
        ?ConstanteRangeResolver $constanteRangeResolver = null,
        ?ExamParameterRangeResolver $examParameterRangeResolver = null,
    )
    {
        $this->constanteRangeResolver = $constanteRangeResolver ?? new ConstanteRangeResolver();
        $this->examParameterRangeResolver = $examParameterRangeResolver ?? new ExamParameterRangeResolver();
    }

    public function upsertConsultation(OrderItem $orderItem, array $data, User $user): Consultation
    {
        $this->assertConsultationItem($orderItem);

        if (in_array($orderItem->workflow_status?->value ?? $orderItem->workflow_status, [
            OrderItemWorkflowStatusEnum::COMPLETED->value,
            OrderItemWorkflowStatusEnum::CANCELLED->value,
        ], true)) {
            throw ValidationException::withMessages([
                'consultation' => ['Cette consultation est clôturée et ne peut plus être modifiée.'],
            ]);
        }

        return DB::transaction(function () use ($orderItem, $data, $user) {
            $consultation = Consultation::query()->updateOrCreate(
                ['order_item_id' => $orderItem->id],
                [
                    'doctor_id' => $user->id,
                    'chief_complaint' => $data['chief_complaint'] ?? null,
                    'history' => $data['history'] ?? null,
                    'physical_exam' => $data['physical_exam'] ?? null,
                    'diagnosis' => $data['diagnostic'] ?? null,
                    'treatment_plan' => $data['treatment_plan'] ?? null,
                ]
            );

            foreach (($data['constantes'] ?? []) as $constante) {
                $consultation->constantes()->updateOrCreate(
                    [
                        'consultation_id' => $consultation->id,
                        'constante_id' => (int) $constante['constante_id'],
                    ],
                    [
                        'value' => $constante['value'] ?? null,
                        'comment' => $constante['comment'] ?? null,
                    ]
                );
            }

            // Les informations medicales (antecedents, allergies...) sont desormais rattachees
            // au patient (PatientMedicalInfoService), pas a la consultation.

            // Sauvegarde en brouillon : ne complete jamais l'item, seule l'action explicite
            // "Terminer la consultation" (completeConsultation) le fait.
            if (!in_array($orderItem->workflow_status?->value ?? $orderItem->workflow_status, [
                OrderItemWorkflowStatusEnum::COMPLETED->value,
                OrderItemWorkflowStatusEnum::CANCELLED->value,
            ], true)) {
                $orderItem->update([
                    'workflow_status' => OrderItemWorkflowStatusEnum::IN_PROGRESS->value,
                    'performed_by' => $consultation->doctor_id,
                ]);
            }

            return $consultation->fresh(['constantes.constante', 'medicalInfos.medicalInfo', 'doctor', 'orderItem.order']);
        });
    }

    /**
     * Action explicite de fin de consultation : exige un diagnostic renseigne.
     */
    public function completeConsultation(OrderItem $orderItem, User $user): Consultation
    {
        $this->assertConsultationItem($orderItem);

        if (in_array($orderItem->workflow_status?->value ?? $orderItem->workflow_status, [
            OrderItemWorkflowStatusEnum::COMPLETED->value,
            OrderItemWorkflowStatusEnum::CANCELLED->value,
        ], true)) {
            throw ValidationException::withMessages([
                'consultation' => ['Cette consultation est déjà clôturée.'],
            ]);
        }

        return DB::transaction(function () use ($orderItem, $user) {
            $consultation = Consultation::query()->firstWhere('order_item_id', $orderItem->id);

            if (!$consultation || !trim((string) $consultation->diagnosis)) {
                throw ValidationException::withMessages([
                    'diagnostic' => ['Le diagnostic doit etre renseigne avant de terminer la consultation.'],
                ]);
            }

            $orderItem->update([
                'workflow_status' => OrderItemWorkflowStatusEnum::COMPLETED->value,
                'performed_by' => $consultation->doctor_id ?? $user->id,
                'performed_at' => now(),
            ]);

            return $consultation->fresh(['constantes.constante', 'medicalInfos.medicalInfo', 'doctor', 'orderItem.order']);
        });
    }

    /**
     * Calcule, pour chaque constante enregistree, la plage de reference applicable et si la
     * valeur saisie est hors norme. Le resultat n'est jamais stocke, uniquement recalcule.
     *
     * @return array<int, array{constante_id: int, abnormal: bool|null, reference_min: float|null, reference_max: float|null}>
     */
    public function resolveConstanteAbnormalFlags(Consultation $consultation): array
    {
        if (!$this->constanteRangeResolver) {
            return [];
        }

        $consultation->loadMissing(['constantes.constante', 'orderItem.order.visit.patient']);
        $patient = $consultation->orderItem?->order?->visit?->patient;

        if (!$patient) {
            return [];
        }

        $flags = [];
        foreach ($consultation->constantes as $consultationConstante) {
            if (!$consultationConstante->constante || $consultationConstante->value === null) {
                continue;
            }

            $range = $this->constanteRangeResolver->resolve($consultationConstante->constante, $patient);
            $flags[$consultationConstante->id] = [
                'constante_id' => $consultationConstante->constante_id,
                'abnormal' => $range ? $this->constanteRangeResolver->isAbnormal($range, (string) $consultationConstante->value) : null,
                'reference_min' => $range?->reference_min !== null ? (float) $range->reference_min : null,
                'reference_max' => $range?->reference_max !== null ? (float) $range->reference_max : null,
            ];
        }

        return $flags;
    }

    public function consultationQueue(User $user, array $filters = [])
    {
        return $this->executionQueue($user, ModuleTypeEnum::CONSULTATION, $filters, true);
    }

    public function executionQueue(User $user, ModuleTypeEnum $moduleType, array $filters = [], bool $includeInProgress = false)
    {
        $isAdministrator = $this->isAdministrator($user);
        $unitIds = $user->units()->pluck('units.id');

        if (!empty($filters['unit_id'])) {
            abort_unless($isAdministrator || $unitIds->contains((int) $filters['unit_id']), 403);
        }

        return OrderItem::query()
            ->whereIn('workflow_status', $includeInProgress
                ? [OrderItemWorkflowStatusEnum::READY->value, OrderItemWorkflowStatusEnum::IN_PROGRESS->value]
                : [OrderItemWorkflowStatusEnum::READY->value])
            ->when(!$isAdministrator, fn ($query) => $query->whereHas('order', fn ($orderQuery) => $orderQuery->whereIn('unit_id', $unitIds)))
            ->when(!empty($filters['unit_id']), fn ($query) => $query->whereHas('order', fn ($orderQuery) => $orderQuery->where('unit_id', (int) $filters['unit_id'])))
            ->whereHas('prestationUnit.prestation', fn ($query) => $query->where('module_type', $moduleType->value))
            ->when(!empty($filters['today']), fn ($query) => $query->whereDate('order_items.created_at', today()))
            ->with([
                'order.visit.patient',
                'order.unit',
                'prestationUnit.prestation',
                'prestationUnit.unit',
                'consultation.constantes.constante',
                'consultation.medicalInfos.medicalInfo',
            ])
            ->when(!empty($filters['status']), fn ($query) => $query->where('workflow_status', $filters['status']))
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->orderByRaw("CASE WHEN orders.priority = 'urgent' THEN 0 ELSE 1 END")
            ->orderBy('order_items.created_at')
            ->select('order_items.*')
            ->paginate((int) ($filters['per_page'] ?? 15), ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function executionItem(OrderItem $orderItem, User $user, ModuleTypeEnum $moduleType): OrderItem
    {
        $orderItem->loadMissing('order');
        if (!$this->canAccessUnit($user, $orderItem->order?->unit_id)) {
            abort(403);
        }

        $itemModule = $orderItem->prestationUnit()->with('prestation')->first()?->prestation?->module_type;
        $itemModule = $itemModule instanceof ModuleTypeEnum ? $itemModule : ModuleTypeEnum::tryFrom((string) $itemModule);
        abort_unless($itemModule === $moduleType, 404);

        return $orderItem->fresh([
            'order.visit.patient', 'order.unit', 'prestationUnit.prestation.examParameters.ranges', 'prestationUnit.unit',
            'consultation.constantes.constante', 'consultation.medicalInfos.medicalInfo', 'consultation.doctor',
            'careExecution.provider', 'imagingReport.validator', 'laboratoryResult.items', 'laboratoryResult.validator',
            'hospitalization.responsibleDoctor',
        ]);
    }

    public function startConsultation(OrderItem $orderItem, User $user): OrderItem
    {
        $this->assertConsultationItem($orderItem);
        $orderItem->loadMissing('order');

        if (!$this->canAccessUnit($user, $orderItem->order?->unit_id)) {
            throw ValidationException::withMessages([
                'order_item_id' => ['Cet item ne correspond pas a une unite de l’utilisateur.'],
            ]);
        }

        if (in_array($orderItem->workflow_status?->value ?? $orderItem->workflow_status, [
            OrderItemWorkflowStatusEnum::COMPLETED->value,
            OrderItemWorkflowStatusEnum::CANCELLED->value,
        ], true)) {
            throw ValidationException::withMessages([
                'workflow_status' => ['Cette consultation ne peut plus être démarrée.'],
            ]);
        }

        $orderItem->update([
            'workflow_status' => OrderItemWorkflowStatusEnum::IN_PROGRESS->value,
            'performed_by' => $user->id,
            'performed_at' => now(),
        ]);

        Consultation::query()->updateOrCreate(
            ['order_item_id' => $orderItem->id],
            ['doctor_id' => $user->id],
        );

        return $orderItem->fresh(['order.visit.patient', 'order.unit', 'prestationUnit.prestation', 'prestationUnit.unit']);
    }

    public function consultationItem(OrderItem $orderItem, User $user): OrderItem
    {
        $this->assertConsultationItem($orderItem);
        $orderItem->loadMissing('order');

        if (!$this->canAccessUnit($user, $orderItem->order?->unit_id)) {
            abort(403);
        }

        return $orderItem->fresh([
            'order.visit.patient',
            'order.unit',
            'prestationUnit.prestation',
            'prestationUnit.unit',
            'consultation.constantes.constante',
            'consultation.medicalInfos.medicalInfo',
            'consultation.doctor',
        ]);
    }

    public function createLaboratorySpecimen(Visit $visit, array $data, User $user): LaboratorySpecimen
    {
        return DB::transaction(function () use ($visit, $data, $user) {
            $itemIds = collect($data['order_item_ids'] ?? [])->map(fn ($id) => (int) $id)->filter()->values();
            if ($itemIds->isEmpty()) {
                throw ValidationException::withMessages([
                    'order_item_ids' => ['Aucun item laboratoire selectionne.'],
                ]);
            }

            $orderItems = OrderItem::query()
                ->whereIn('id', $itemIds)
                ->whereHas('order', fn ($query) => $query->where('visit_id', $visit->id))
                ->whereHas('prestationUnit.prestation', fn ($query) => $query->where('module_type', ModuleTypeEnum::LABORATORY->value))
                ->get();

            if ($orderItems->count() !== $itemIds->count()) {
                throw ValidationException::withMessages([
                    'order_item_ids' => ['Certains items ne correspondent pas a des ordres laboratoire de cette visite.'],
                ]);
            }

            $specimen = LaboratorySpecimen::query()->create([
                'visit_id' => $visit->id,
                'type' => $data['type'] ?? null,
                'container' => $data['container'] ?? null,
                'collected_by' => $user->id,
                'collected_at' => $data['collected_at'] ?? now(),
                'received_at' => $data['received_at'] ?? null,
                'status' => $data['status'] ?? 'collected',
                'notes' => $data['notes'] ?? null,
            ]);

            $specimen->orderItems()->sync($orderItems->pluck('id')->all());

            OrderItem::query()
                ->whereIn('id', $orderItems->pluck('id'))
                ->update([
                    'workflow_status' => OrderItemWorkflowStatusEnum::IN_PROGRESS->value,
                    'performed_by' => $user->id,
                    'performed_at' => now(),
                ]);

            return $specimen->fresh(['orderItems.order', 'collector', 'visit.patient']);
        });
    }

    public function laboratoryAnalysisQueue(User $user, array $filters = [])
    {
        $unitIds = $user->units()->pluck('units.id');
        $isAdministrator = $this->isAdministrator($user);
        if (!empty($filters['unit_id'])) {
            abort_unless($isAdministrator || $unitIds->contains((int) $filters['unit_id']), 403);
        }

        return OrderItem::query()
            ->where('workflow_status', OrderItemWorkflowStatusEnum::IN_PROGRESS->value)
            ->whereHas('prestationUnit.prestation', fn ($query) => $query->where('module_type', ModuleTypeEnum::LABORATORY->value))
            ->whereHas('laboratorySpecimens', fn ($query) => $query->whereIn('status', ['collected', 'received', 'in_analysis']))
            ->doesntHave('laboratoryResult')
            ->when(!$isAdministrator, fn ($query) => $query->whereHas('order', fn ($orderQuery) => $orderQuery->whereIn('unit_id', $unitIds)))
            ->when(!empty($filters['unit_id']), fn ($query) => $query->whereHas('order', fn ($orderQuery) => $orderQuery->where('unit_id', (int) $filters['unit_id'])))
            ->with(['order.visit.patient', 'order.unit', 'prestationUnit.prestation', 'prestationUnit.unit'])
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->orderByRaw("CASE WHEN orders.priority = 'urgent' THEN 0 ELSE 1 END")
            ->orderBy('order_items.created_at')
            ->select('order_items.*')
            ->distinct()
            ->paginate((int) ($filters['per_page'] ?? 15), ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function laboratoryResultTemplate(OrderItem $orderItem, User $user): array
    {
        $item = $this->executionItem($orderItem, $user, ModuleTypeEnum::LABORATORY);
        $patient = $item->order?->visit?->patient;
        $parameters = $item->prestationUnit?->prestation?->examParameters ?? collect();

        return $parameters->map(function ($parameter) use ($patient) {
            $range = $patient && $this->examParameterRangeResolver
                ? $this->examParameterRangeResolver->resolve($parameter, $patient)
                : null;
            return [
                'id' => $parameter->id,
                'field_key' => $parameter->field_key,
                'label' => $parameter->label,
                'field_type' => $parameter->field_type,
                'options' => $parameter->options ?? [],
                'unit' => $parameter->unit,
                'reference_min' => $range?->reference_min !== null ? (float) $range->reference_min : null,
                'reference_max' => $range?->reference_max !== null ? (float) $range->reference_max : null,
                'reference_text' => $range?->reference_text,
                'is_required' => $parameter->is_required,
            ];
        })->all();
    }

    public function upsertLaboratoryResult(OrderItem $orderItem, array $data): LaboratoryResult
    {
        $this->assertModuleType($orderItem, ModuleTypeEnum::LABORATORY);

        return DB::transaction(function () use ($orderItem, $data) {
            $result = LaboratoryResult::query()->updateOrCreate(
                ['order_item_id' => $orderItem->id],
                [
                    'conclusion' => $data['conclusion'] ?? null,
                ]
            );

            if (array_key_exists('items', $data)) {
                $result->items()->delete();
                foreach ($data['items'] as $item) {
                    $result->items()->create([
                        'analyte_name' => $item['analyte_name'],
                        'value' => $item['value'] ?? null,
                        'unit' => $item['unit'] ?? null,
                        'normal_range' => $item['normal_range'] ?? null,
                        'reference_min' => $item['reference_min'] ?? null,
                        'reference_max' => $item['reference_max'] ?? null,
                        'reference_text' => $item['reference_text'] ?? null,
                        'is_abnormal' => (bool) ($item['is_abnormal'] ?? false),
                        'comment' => $item['comment'] ?? null,
                    ]);
                }
            }

            $orderItem->update([
                'workflow_status' => OrderItemWorkflowStatusEnum::IN_PROGRESS->value,
            ]);

            return $result->fresh(['items', 'orderItem.order', 'validator']);
        });
    }

    public function updateLaboratorySpecimenStatus(LaboratorySpecimen $specimen, array $data): LaboratorySpecimen
    {
        return DB::transaction(function () use ($specimen, $data) {
            $status = $data['status'];
            $specimen->update([
                'status' => $status,
                'notes' => $data['notes'] ?? $specimen->notes,
                'received_at' => $status === 'received' ? now() : $specimen->received_at,
            ]);

            if ($status === 'rejected') {
                $specimen->orderItems()->update(['workflow_status' => OrderItemWorkflowStatusEnum::READY->value]);
            }

            if ($status === 'cancelled') {
                $specimen->orderItems()->update([
                    'workflow_status' => OrderItemWorkflowStatusEnum::CANCELLED->value,
                    'cancelled_at' => now(),
                ]);
            }

            return $specimen->fresh(['orderItems.order', 'collector', 'visit.patient']);
        });
    }

    public function validateLaboratoryResult(OrderItem $orderItem, User $user): LaboratoryResult
    {
        $this->assertModuleType($orderItem, ModuleTypeEnum::LABORATORY);

        return DB::transaction(function () use ($orderItem, $user) {
            $result = LaboratoryResult::query()->firstOrCreate(
                ['order_item_id' => $orderItem->id],
                ['conclusion' => null]
            );

            $result->update([
                'validated_by' => $user->id,
                'validated_at' => now(),
            ]);

            $orderItem->update([
                'workflow_status' => OrderItemWorkflowStatusEnum::COMPLETED->value,
                'performed_by' => $user->id,
                'performed_at' => now(),
            ]);

            return $result->fresh(['items', 'orderItem.order', 'validator']);
        });
    }

    public function upsertImagingReport(OrderItem $orderItem, array $data): \App\Models\ImagingReport
    {
        $this->assertModuleType($orderItem, ModuleTypeEnum::IMAGING);

        return DB::transaction(function () use ($orderItem, $data) {
            $report = \App\Models\ImagingReport::query()->updateOrCreate(
                ['order_item_id' => $orderItem->id],
                [
                    'report' => $data['report'] ?? null,
                    'attachments' => $data['attachments'] ?? null,
                ]
            );

            $orderItem->update([
                'workflow_status' => OrderItemWorkflowStatusEnum::IN_PROGRESS->value,
            ]);

            return $report->fresh(['orderItem.order', 'validator']);
        });
    }

    public function startImagingReport(OrderItem $orderItem, User $user): \App\Models\ImagingReport
    {
        $this->assertModuleType($orderItem, ModuleTypeEnum::IMAGING);

        return DB::transaction(function () use ($orderItem, $user) {
            $report = \App\Models\ImagingReport::query()->firstOrCreate(['order_item_id' => $orderItem->id]);
            $orderItem->update([
                'workflow_status' => OrderItemWorkflowStatusEnum::IN_PROGRESS->value,
                'performed_by' => $user->id,
                'performed_at' => $orderItem->performed_at ?? now(),
            ]);

            return $report->fresh(['orderItem.order', 'validator']);
        });
    }

    public function updateHospitalization(OrderItem $orderItem, array $data, User $user): OrderItem
    {
        $this->assertModuleType($orderItem, ModuleTypeEnum::HOSPITALIZATION);
        $hospitalization = $orderItem->hospitalization()->firstOrFail();
        $hospitalization->update([...$data, 'responsible_doctor_id' => $user->id]);
        $orderItem->update(['workflow_status' => OrderItemWorkflowStatusEnum::IN_PROGRESS->value, 'performed_by' => $user->id]);
        return $this->executionItem($orderItem, $user, ModuleTypeEnum::HOSPITALIZATION);
    }

    public function dischargeHospitalization(OrderItem $orderItem, User $user): OrderItem
    {
        $this->assertModuleType($orderItem, ModuleTypeEnum::HOSPITALIZATION);
        $hospitalization = $orderItem->hospitalization()->firstOrFail();
        $hospitalization->update(['status' => 'discharged', 'discharged_at' => now(), 'responsible_doctor_id' => $user->id]);
        $orderItem->update(['workflow_status' => OrderItemWorkflowStatusEnum::COMPLETED->value, 'performed_by' => $user->id, 'performed_at' => now()]);
        return $this->executionItem($orderItem, $user, ModuleTypeEnum::HOSPITALIZATION);
    }

    public function validateImagingReport(OrderItem $orderItem, User $user): \App\Models\ImagingReport
    {
        $this->assertModuleType($orderItem, ModuleTypeEnum::IMAGING);

        return DB::transaction(function () use ($orderItem, $user) {
            $report = \App\Models\ImagingReport::query()->firstOrCreate(
                ['order_item_id' => $orderItem->id],
                ['report' => null]
            );

            $report->update([
                'validated_by' => $user->id,
                'validated_at' => now(),
            ]);

            $orderItem->update([
                'workflow_status' => OrderItemWorkflowStatusEnum::COMPLETED->value,
                'performed_by' => $user->id,
                'performed_at' => now(),
            ]);

            return $report->fresh(['orderItem.order', 'validator']);
        });
    }

    public function planCareExecution(OrderItem $orderItem, array $data, User $user): CareExecution
    {
        $this->assertModuleType($orderItem, ModuleTypeEnum::CARE);

        return DB::transaction(function () use ($orderItem, $data, $user) {
            $status = $data['status'] ?? CareExecutionStatusEnum::PLANNED->value;
            $isCancelled = $status === CareExecutionStatusEnum::CANCELLED->value;

            $care = CareExecution::query()->updateOrCreate(
                ['order_item_id' => $orderItem->id],
                [
                    'provider_id' => $user->id,
                    'status' => $status,
                    'planned_at' => $data['planned_at'] ?? null,
                    'started_at' => $data['started_at'] ?? null,
                    'completed_at' => $data['completed_at'] ?? null,
                    'details' => $data['details'] ?? null,
                    'dose' => $data['dose'] ?? null,
                    'has_incident' => (bool) ($data['has_incident'] ?? false),
                    'incident_notes' => $data['incident_notes'] ?? null,
                    'cancelled_by' => $isCancelled ? $user->id : null,
                    'cancelled_at' => $isCancelled ? now() : null,
                    'cancellation_reason' => $isCancelled ? ($data['cancellation_reason'] ?? null) : null,
                ]
            );

            $workflowStatus = match ($care->status?->value ?? $care->status) {
                CareExecutionStatusEnum::COMPLETED->value => OrderItemWorkflowStatusEnum::COMPLETED->value,
                CareExecutionStatusEnum::STARTED->value => OrderItemWorkflowStatusEnum::IN_PROGRESS->value,
                CareExecutionStatusEnum::CANCELLED->value => OrderItemWorkflowStatusEnum::CANCELLED->value,
                default => OrderItemWorkflowStatusEnum::READY->value,
            };

            $orderItem->update([
                'workflow_status' => $workflowStatus,
                'performed_by' => $care->provider_id,
                'performed_at' => ($workflowStatus === OrderItemWorkflowStatusEnum::COMPLETED->value) ? ($care->completed_at ?? now()) : $orderItem->performed_at,
                'cancelled_at' => ($workflowStatus === OrderItemWorkflowStatusEnum::CANCELLED->value) ? now() : null,
            ]);

            return $care->fresh(['provider', 'cancelledBy', 'orderItem.order']);
        });
    }

    public function startCareExecution(OrderItem $orderItem, User $user): CareExecution
    {
        $this->assertModuleType($orderItem, ModuleTypeEnum::CARE);
        $orderItem->loadMissing('order');

        if (!$this->canAccessUnit($user, $orderItem->order?->unit_id)) {
            abort(403);
        }

        return DB::transaction(function () use ($orderItem, $user) {
            $care = CareExecution::query()->firstOrCreate(
                ['order_item_id' => $orderItem->id],
                ['status' => CareExecutionStatusEnum::PLANNED->value],
            );

            if ($care->status === CareExecutionStatusEnum::CANCELLED) {
                throw ValidationException::withMessages([
                    'order_item_id' => ['Ce soin a ete annule et ne peut pas etre demarre.'],
                ]);
            }

            $care->update([
                'provider_id' => $user->id,
                'status' => CareExecutionStatusEnum::STARTED->value,
                'started_at' => $care->started_at ?? now(),
            ]);

            $orderItem->update([
                'workflow_status' => OrderItemWorkflowStatusEnum::IN_PROGRESS->value,
                'performed_by' => $user->id,
            ]);

            return $care->fresh(['provider', 'orderItem.order']);
        });
    }

    public function completeCareExecution(OrderItem $orderItem, array $data, User $user): CareExecution
    {
        $this->assertModuleType($orderItem, ModuleTypeEnum::CARE);
        $orderItem->loadMissing('order');

        if (!$this->canAccessUnit($user, $orderItem->order?->unit_id)) {
            abort(403);
        }

        return DB::transaction(function () use ($orderItem, $data, $user) {
            $care = CareExecution::query()->firstOrCreate(
                ['order_item_id' => $orderItem->id],
                ['status' => CareExecutionStatusEnum::PLANNED->value],
            );

            if ($care->status === CareExecutionStatusEnum::CANCELLED) {
                throw ValidationException::withMessages([
                    'order_item_id' => ['Ce soin a ete annule et ne peut pas etre termine.'],
                ]);
            }

            $care->update([
                'provider_id' => $care->provider_id ?? $user->id,
                'status' => CareExecutionStatusEnum::COMPLETED->value,
                'started_at' => $care->started_at ?? now(),
                'completed_at' => now(),
                'details' => $data['details'] ?? $care->details,
                'dose' => $data['dose'] ?? $care->dose,
                'has_incident' => (bool) ($data['has_incident'] ?? $care->has_incident),
                'incident_notes' => ($data['has_incident'] ?? $care->has_incident) ? ($data['incident_notes'] ?? $care->incident_notes) : null,
            ]);

            $orderItem->update([
                'workflow_status' => OrderItemWorkflowStatusEnum::COMPLETED->value,
                'performed_by' => $care->provider_id,
                'performed_at' => $care->completed_at,
            ]);

            return $care->fresh(['provider', 'orderItem.order']);
        });
    }

    public function cancelCareExecution(OrderItem $orderItem, array $data, User $user): CareExecution
    {
        $this->assertModuleType($orderItem, ModuleTypeEnum::CARE);
        $orderItem->loadMissing('order');

        if (!$this->canAccessUnit($user, $orderItem->order?->unit_id)) {
            abort(403);
        }

        return DB::transaction(function () use ($orderItem, $data, $user) {
            $care = CareExecution::query()->firstOrCreate(
                ['order_item_id' => $orderItem->id],
                ['status' => CareExecutionStatusEnum::PLANNED->value],
            );

            if ($care->status === CareExecutionStatusEnum::COMPLETED) {
                throw ValidationException::withMessages([
                    'order_item_id' => ['Ce soin est deja termine et ne peut plus etre annule.'],
                ]);
            }

            $care->update([
                'status' => CareExecutionStatusEnum::CANCELLED->value,
                'cancelled_by' => $user->id,
                'cancelled_at' => now(),
                'cancellation_reason' => $data['reason'],
            ]);

            $orderItem->update([
                'workflow_status' => OrderItemWorkflowStatusEnum::CANCELLED->value,
                'cancelled_at' => now(),
            ]);

            return $care->fresh(['provider', 'cancelledBy', 'orderItem.order']);
        });
    }


    public function listLaboratorySpecimens(array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = LaboratorySpecimen::query()
            ->with(['visit.patient', 'collector', 'orderItems.order'])
            ->latest();

        if (!empty($filters['visit_id'])) {
            $query->where('visit_id', (int) $filters['visit_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function listLaboratoryResults(array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = LaboratoryResult::query()
            ->with(['items', 'orderItem.order.visit.patient', 'orderItem.prestationUnit.prestation', 'orderItem.prestationUnit.unit', 'validator'])
            ->latest();

        if (!empty($filters['visit_id'])) {
            $query->whereHas('orderItem.order', fn ($q) => $q->where('visit_id', (int) $filters['visit_id']));
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function listImagingReports(array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = $this->filteredImagingReportsQuery($filters)
            ->with(['orderItem.order.visit.patient', 'orderItem.order.unit', 'orderItem.prestationUnit.prestation', 'validator'])
            ->latest();

        if (($filters['status'] ?? null) === 'validated') {
            $query->whereNotNull('validated_at');
        } elseif (($filters['status'] ?? null) === 'pending') {
            $query->whereNull('validated_at');
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function imagingReportStats(array $filters = []): array
    {
        $base = $this->filteredImagingReportsQuery($filters)->toBase();

        return [
            'all' => (int) $base->count(),
            'pending' => (int) (clone $base)->whereNull('validated_at')->count(),
            'validated' => (int) (clone $base)->whereNotNull('validated_at')->count(),
        ];
    }

    private function filteredImagingReportsQuery(array $filters = []): \Illuminate\Database\Eloquent\Builder
    {
        $query = \App\Models\ImagingReport::query();

        if (!empty($filters['visit_id'])) {
            $query->whereHas('orderItem.order', fn ($q) => $q->where('visit_id', (int) $filters['visit_id']));
        }

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($outer) use ($search) {
                $outer->whereHas('orderItem.order.visit.patient', fn ($q) => $q->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"))
                    ->orWhereHas('orderItem.prestationUnit.prestation', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                    ->orWhere('report', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    public function listCareExecutions(array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = $this->filteredCareExecutionsQuery($filters)
            ->with(['provider', 'cancelledBy', 'orderItem.order.visit.patient', 'orderItem.order.unit', 'orderItem.prestationUnit.prestation'])
            ->latest();

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function careExecutionStats(array $filters = []): array
    {
        $counts = $this->filteredCareExecutionsQuery($filters)
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'all' => (int) $counts->sum(),
            'planned' => (int) ($counts[CareExecutionStatusEnum::PLANNED->value] ?? 0),
            'started' => (int) ($counts[CareExecutionStatusEnum::STARTED->value] ?? 0),
            'completed' => (int) ($counts[CareExecutionStatusEnum::COMPLETED->value] ?? 0),
            'cancelled' => (int) ($counts[CareExecutionStatusEnum::CANCELLED->value] ?? 0),
        ];
    }

    private function filteredCareExecutionsQuery(array $filters = []): \Illuminate\Database\Eloquent\Builder
    {
        $query = CareExecution::query();

        if (!empty($filters['visit_id'])) {
            $query->whereHas('orderItem.order', fn ($q) => $q->where('visit_id', (int) $filters['visit_id']));
        }

        if (!empty($filters['has_incident'])) {
            $query->where('has_incident', true);
        }

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($outer) use ($search) {
                $outer->whereHas('orderItem.order.visit.patient', fn ($q) => $q->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"))
                    ->orWhereHas('orderItem.prestationUnit.prestation', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                    ->orWhere('details', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    private function assertOrderItemType(OrderItem $orderItem, string $expectedType): void
    {
        $orderItem->loadMissing('order');

        if (($orderItem->order?->type?->value ?? $orderItem->order?->type) !== $expectedType) {
            throw ValidationException::withMessages([
                'order_item_id' => ["Cet item ne correspond pas a un ordre de type {$expectedType}."],
            ]);
        }
    }

    private function assertModuleType(OrderItem $orderItem, ModuleTypeEnum $expectedType): void
    {
        $orderItem->loadMissing('prestationUnit.prestation');
        $actualType = $orderItem->prestationUnit?->prestation?->module_type;
        $actualType = $actualType instanceof ModuleTypeEnum ? $actualType : ModuleTypeEnum::tryFrom((string) $actualType);
        if ($actualType !== $expectedType) {
            abort(404);
        }
    }

    private function canAccessUnit(User $user, ?int $unitId): bool
    {
        return $this->isAdministrator($user)
            || ($unitId !== null && $user->units()->whereKey($unitId)->exists());
    }

    private function isAdministrator(User $user): bool
    {
        return $user->hasAnyRole(['super_administrateur', 'administrateur']);
    }

    private function assertConsultationItem(OrderItem $orderItem): void
    {
        $orderItem->loadMissing('prestationUnit.prestation');

        if (($orderItem->prestationUnit?->prestation?->module_type?->value ?? $orderItem->prestationUnit?->prestation?->module_type) !== ModuleTypeEnum::CONSULTATION->value) {
            throw ValidationException::withMessages([
                'order_item_id' => ['Cet item ne correspond pas a une prestation de consultation.'],
            ]);
        }
    }
}
