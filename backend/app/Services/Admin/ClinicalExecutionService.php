<?php

namespace App\Services\Admin;

use App\Enums\CareExecutionStatusEnum;
use App\Enums\OrderItemWorkflowStatusEnum;
use App\Enums\ModuleTypeEnum;
use App\Enums\OrderTypeEnum;
use App\Enums\UnitTypeEnum;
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
    private readonly ClinicalFormService $clinicalFormService;
    private readonly HospitalBedAssignmentService $hospitalBedAssignmentService;

    public function __construct(
        ?ConstanteRangeResolver $constanteRangeResolver = null,
        ?ExamParameterRangeResolver $examParameterRangeResolver = null,
        ?ClinicalFormService $clinicalFormService = null,
        ?HospitalBedAssignmentService $hospitalBedAssignmentService = null,
    )
    {
        $this->constanteRangeResolver = $constanteRangeResolver ?? new ConstanteRangeResolver();
        $this->examParameterRangeResolver = $examParameterRangeResolver ?? new ExamParameterRangeResolver();
        $this->clinicalFormService = $clinicalFormService ?? new ClinicalFormService();
        $this->hospitalBedAssignmentService = $hospitalBedAssignmentService ?? new HospitalBedAssignmentService();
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
            $consultation = Consultation::query()->firstOrNew([
                'order_item_id' => $orderItem->id,
            ]);
            $wasRecentlyCreated = !$consultation->exists;
            $consultation->doctor_id = $user->id;
            $consultation->encounter_id = $orderItem->encounter_id ?? $orderItem->order?->encounter_id;

            $consultation->save();

            if ($consultation->clinical_form_template_id === null) {
                $this->clinicalFormService->assignTemplate($consultation, $orderItem);
            }

            if (array_key_exists('clinical_values', $data)) {
                $this->clinicalFormService->storeValues($consultation, $data['clinical_values'] ?? [], $user);
            }

            if (array_key_exists('constantes', $data)) {
                $constantes = collect($data['constantes'] ?? [])
                    ->map(fn (array $constante): array => [
                        'constante_id' => (int) $constante['constante_id'],
                        'value' => $constante['value'] ?? null,
                        'comment' => $constante['comment'] ?? null,
                    ]);

                $constanteIds = $constantes->pluck('constante_id')->all();
                $constanteQuery = $consultation->constantes();
                if ($constanteIds === []) {
                    $constanteQuery->delete();
                } else {
                    $constanteQuery->whereNotIn('constante_id', $constanteIds)->delete();
                }

                foreach ($constantes as $constante) {
                $consultation->constantes()->updateOrCreate(
                    [
                        'consultation_id' => $consultation->id,
                        'constante_id' => $constante['constante_id'],
                    ],
                    [
                        'value' => $constante['value'] ?? null,
                        'comment' => $constante['comment'] ?? null,
                    ]
                );
                }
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

            $this->recordClinicalAudit($user, 'consultation.saved', $consultation, $orderItem);

            return $consultation->fresh([
                'constantes.constante',
                'medicalInfos.medicalInfo',
                'doctor',
                'orderItem.order',
                'clinicalFormTemplate.sections.fields',
                'clinicalValues.field',
            ]);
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

            if (!$consultation) {
                throw ValidationException::withMessages([
                    'clinical_values' => ['La consultation doit être enregistrée avant de pouvoir être terminée.'],
                ]);
            }

            $this->clinicalFormService->assertRequiredValues($consultation);

            $orderItem->update([
                'workflow_status' => OrderItemWorkflowStatusEnum::COMPLETED->value,
                'performed_by' => $consultation->doctor_id ?? $user->id,
                'performed_at' => now(),
            ]);

            $this->recordClinicalAudit($user, 'consultation.completed', $consultation, $orderItem);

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

            $range = $this->constanteRangeResolver->resolve(
                $consultationConstante->constante,
                $patient,
                $consultationConstante->created_at,
            );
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
        $includeInProgress = $includeInProgress || $moduleType === ModuleTypeEnum::CARE;
        $isAdministrator = $this->isAdministrator($user);
        $unitIds = $user->units()->pluck('units.id');

        if (!empty($filters['unit_id'])) {
            abort_unless($isAdministrator || $unitIds->contains((int) $filters['unit_id']), 403);
        }

        $showAll = filter_var($filters['all'] ?? false, FILTER_VALIDATE_BOOLEAN);

        return OrderItem::query()
            ->when(!$showAll, fn ($query) => $query->whereIn('workflow_status', $includeInProgress
                ? [OrderItemWorkflowStatusEnum::READY->value, OrderItemWorkflowStatusEnum::IN_PROGRESS->value]
                : [OrderItemWorkflowStatusEnum::READY->value]))
            ->when(!$isAdministrator, fn ($query) => $query->whereHas('order', fn ($orderQuery) => $orderQuery->whereIn('unit_id', $unitIds)))
            ->when(!empty($filters['unit_id']), fn ($query) => $query->whereHas('order', fn ($orderQuery) => $orderQuery->where('unit_id', (int) $filters['unit_id'])))
            ->when($moduleType === ModuleTypeEnum::CONSULTATION, fn ($query) => $query->whereHas('order.unit', fn ($unitQuery) => $unitQuery->where('type', UnitTypeEnum::CLINIC->value)))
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

        if ($moduleType === ModuleTypeEnum::CARE) {
            $careExecution = $orderItem->careExecution()->firstOrCreate([
                'order_item_id' => $orderItem->id,
            ], [
                'status' => CareExecutionStatusEnum::PLANNED->value,
            ]);
            $this->clinicalFormService->assignCareTemplate($careExecution, $orderItem);
        }

        $item = $orderItem->fresh([
            'order.visit.patient', 'order.unit', 'prestationUnit.prestation.examParameters.ranges', 'prestationUnit.unit',
            'prestationUnit.prestation.careCatalogProfile',
            'consultation.constantes.constante', 'consultation.medicalInfos.medicalInfo', 'consultation.doctor',
            'consultation.clinicalFormTemplate.sections.fields', 'consultation.clinicalValues.field',
            'careExecution.provider', 'careExecution.orderItem.carePlan.medication.brand', 'careExecution.orderItem.carePlan.medication.dci', 'careExecution.orderItem.carePlan.occurrences', 'careExecution.clinicalFormTemplate.sections.fields', 'careExecution.clinicalValues.field', 'imagingReport.items', 'imagingReport.validator', 'laboratoryResult.items', 'laboratoryResult.validator', 'laboratorySpecimens',
            'hospitalization.responsibleDoctor', 'hospitalization.hospitalBed.room', 'hospitalization.bedAssignments.bed.room',
        ]);

        if ($item->consultation) {
            $item->consultation->setAttribute('abnormal_flags', $this->resolveConstanteAbnormalFlags($item->consultation));
        }

        return $item;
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

        $consultation = Consultation::query()->firstOrCreate(
            ['order_item_id' => $orderItem->id],
            [
                'doctor_id' => $user->id,
                'encounter_id' => $orderItem->encounter_id ?? $orderItem->order?->encounter_id,
            ],
        );

        if ($consultation->clinical_form_template_id === null) {
            $this->clinicalFormService->assignTemplate($consultation, $orderItem);
        }

        return $orderItem->fresh(['order.visit.patient', 'order.unit', 'prestationUnit.prestation', 'prestationUnit.unit']);
    }

    public function consultationItem(OrderItem $orderItem, User $user): OrderItem
    {
        $this->assertConsultationItem($orderItem);
        $orderItem->loadMissing('order');

        if (!$this->canAccessUnit($user, $orderItem->order?->unit_id)) {
            abort(403);
        }

        $item = $orderItem->fresh([
            'order.visit.patient',
            'order.unit',
            'prestationUnit.prestation',
            'prestationUnit.unit',
            'consultation.constantes.constante',
            'consultation.medicalInfos.medicalInfo',
            'consultation.doctor',
            'consultation.clinicalFormTemplate.sections.fields',
            'consultation.clinicalValues.field',
        ]);

        if ($item->consultation) {
            $item->consultation->setAttribute('abnormal_flags', $this->resolveConstanteAbnormalFlags($item->consultation));
        }

        return $item;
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
            ->whereHas('laboratorySpecimens', function ($query) {
                $query->whereIn('status', ['collected', 'received', 'in_analysis'])
                    ->whereRaw('laboratory_specimens.id = (select latest_specimen_items.laboratory_specimen_id from laboratory_specimen_items as latest_specimen_items inner join laboratory_specimens as latest_specimens on latest_specimens.id = latest_specimen_items.laboratory_specimen_id where latest_specimen_items.order_item_id = order_items.id order by latest_specimens.created_at desc, latest_specimens.id desc limit 1)');
            })
            ->doesntHave('laboratoryResult')
            ->when(!$isAdministrator, fn ($query) => $query->whereHas('order', fn ($orderQuery) => $orderQuery->whereIn('unit_id', $unitIds)))
            ->when(!empty($filters['unit_id']), fn ($query) => $query->whereHas('order', fn ($orderQuery) => $orderQuery->where('unit_id', (int) $filters['unit_id'])))
            ->with(['order.visit.patient', 'order.unit', 'prestationUnit.prestation', 'prestationUnit.unit', 'laboratorySpecimens'])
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
        $latestSpecimen = $item->laboratorySpecimens()
            ->orderByDesc('laboratory_specimens.created_at')
            ->orderByDesc('laboratory_specimens.id')
            ->first();
        if (!$latestSpecimen || !in_array($latestSpecimen->status?->value ?? $latestSpecimen->status, ['collected', 'received', 'in_analysis'], true)) {
            throw ValidationException::withMessages([
                'order_item' => ['Un prélèvement valide est requis avant de réaliser cette analyse.'],
            ]);
        }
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

    public function upsertLaboratoryResult(OrderItem $orderItem, array $data, User $user): LaboratoryResult
    {
        $this->assertModuleType($orderItem, ModuleTypeEnum::LABORATORY);
        $latestSpecimen = $orderItem->laboratorySpecimens()
            ->orderByDesc('laboratory_specimens.created_at')
            ->orderByDesc('laboratory_specimens.id')
            ->first();
        if (!$latestSpecimen || !in_array($latestSpecimen->status?->value ?? $latestSpecimen->status, ['collected', 'received', 'in_analysis'], true)) {
            throw ValidationException::withMessages([
                'order_item' => ['Un prélèvement valide est requis avant de saisir les résultats.'],
            ]);
        }

        return DB::transaction(function () use ($orderItem, $data, $user) {
            $result = LaboratoryResult::query()->updateOrCreate(
                ['order_item_id' => $orderItem->id],
                [
                    'conclusion' => $data['conclusion'] ?? null,
                ]
            );

            if ($result->validated_at !== null) {
                throw ValidationException::withMessages([
                    'result' => ['Un résultat validé ne peut plus être modifié.'],
                ]);
            }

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

            $result->revisions()->create([
                'action' => 'saved',
                'conclusion' => $result->conclusion,
                'items_snapshot' => $result->items()->get([
                    'analyte_name', 'value', 'unit', 'normal_range', 'reference_min', 'reference_max', 'reference_text', 'is_abnormal', 'comment',
                ])->map->toArray()->all(),
                'recorded_by' => $user->id,
                'recorded_at' => now(),
            ]);

            $this->recordClinicalAudit($user, 'laboratory_result.saved', $result, $orderItem);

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
                $specimen->orderItems()->get()->each(function (OrderItem $orderItem) use ($specimen) {
                    $latestSpecimen = $orderItem->laboratorySpecimens()
                        ->orderByDesc('laboratory_specimens.created_at')
                        ->orderByDesc('laboratory_specimens.id')
                        ->first();

                    if ($latestSpecimen?->id === $specimen->id) {
                        $orderItem->update(['workflow_status' => OrderItemWorkflowStatusEnum::READY->value]);
                    }
                });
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

            $result->revisions()->create([
                'action' => 'validated',
                'conclusion' => $result->conclusion,
                'items_snapshot' => $result->items()->get([
                    'analyte_name', 'value', 'unit', 'normal_range', 'reference_min', 'reference_max', 'reference_text', 'is_abnormal', 'comment',
                ])->map->toArray()->all(),
                'recorded_by' => $user->id,
                'recorded_at' => now(),
            ]);

            $orderItem->update([
                'workflow_status' => OrderItemWorkflowStatusEnum::COMPLETED->value,
                'performed_by' => $user->id,
                'performed_at' => now(),
            ]);

            $this->recordClinicalAudit($user, 'laboratory_result.validated', $result, $orderItem);

            return $result->fresh(['items', 'orderItem.order', 'validator', 'revisions']);
        });
    }

    public function upsertImagingReport(OrderItem $orderItem, array $data, User $user): \App\Models\ImagingReport
    {
        $this->assertModuleType($orderItem, ModuleTypeEnum::IMAGING);

        return DB::transaction(function () use ($orderItem, $data, $user) {
            $report = \App\Models\ImagingReport::query()->updateOrCreate(
                ['order_item_id' => $orderItem->id],
                [
                    'report' => $data['report'] ?? null,
                    'conclusion' => $data['conclusion'] ?? null,
                    'attachments' => $data['attachments'] ?? null,
                ]
            );

            if ($report->validated_at !== null) {
                throw ValidationException::withMessages([
                    'report' => ['Un compte-rendu validé ne peut plus être modifié.'],
                ]);
            }

            if (array_key_exists('items', $data)) {
                $report->items()->delete();
                foreach ($data['items'] as $item) {
                    $report->items()->create([
                        'parameter_id' => $item['parameter_id'] ?? null,
                        'parameter_key' => $item['parameter_key'],
                        'parameter_label' => $item['parameter_label'],
                        'value' => array_key_exists('value', $item) && $item['value'] !== null
                            ? (is_bool($item['value']) ? ($item['value'] ? 'true' : 'false') : (string) $item['value'])
                            : null,
                        'unit' => $item['unit'] ?? null,
                    ]);
                }
            }

            $orderItem->update([
                'workflow_status' => OrderItemWorkflowStatusEnum::IN_PROGRESS->value,
            ]);

            $report->revisions()->create([
                'action' => 'saved',
                'report' => $report->report,
                'attachments' => $report->attachments,
                'recorded_by' => $user->id,
                'recorded_at' => now(),
            ]);

            $this->recordClinicalAudit($user, 'imaging_report.saved', $report, $orderItem);

            return $report->fresh(['items', 'orderItem.order', 'validator']);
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

            return $report->fresh(['items', 'orderItem.order', 'validator']);
        });
    }

    public function updateHospitalization(OrderItem $orderItem, array $data, User $user): OrderItem
    {
        $this->assertModuleType($orderItem, ModuleTypeEnum::HOSPITALIZATION);
        $hospitalization = $orderItem->hospitalization()->firstOrFail();
        if (array_key_exists('hospital_bed_id', $data) && $data['hospital_bed_id'] !== null) {
            $hospitalization = $this->hospitalBedAssignmentService->assign(
                $hospitalization,
                \App\Models\HospitalBed::query()->findOrFail((int) $data['hospital_bed_id']),
                $user,
                $data['notes'] ?? null,
            );
        }
        $hospitalization->update([
            'room' => $data['room'] ?? $hospitalization->room,
            'bed' => $data['bed'] ?? $hospitalization->bed,
            'notes' => $data['notes'] ?? $hospitalization->notes,
            'responsible_doctor_id' => $user->id,
        ]);
        $orderItem->update(['workflow_status' => OrderItemWorkflowStatusEnum::IN_PROGRESS->value, 'performed_by' => $user->id]);
        return $this->executionItem($orderItem, $user, ModuleTypeEnum::HOSPITALIZATION);
    }

    public function dischargeHospitalization(OrderItem $orderItem, User $user): OrderItem
    {
        $this->assertModuleType($orderItem, ModuleTypeEnum::HOSPITALIZATION);
        $hospitalization = $orderItem->hospitalization()->firstOrFail();
        $this->hospitalBedAssignmentService->release($hospitalization, $user, 'Sortie du patient');
        $hospitalization->update(['status' => 'discharged', 'discharged_at' => now(), 'responsible_doctor_id' => $user->id]);
        $orderItem->update(['workflow_status' => OrderItemWorkflowStatusEnum::COMPLETED->value, 'performed_by' => $user->id, 'performed_at' => now()]);
        $this->recordClinicalAudit($user, 'hospitalization.discharged', $hospitalization, $orderItem);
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

            $report->revisions()->create([
                'action' => 'validated',
                'report' => $report->report,
                'attachments' => $report->attachments,
                'recorded_by' => $user->id,
                'recorded_at' => now(),
            ]);

            $orderItem->update([
                'workflow_status' => OrderItemWorkflowStatusEnum::COMPLETED->value,
                'performed_by' => $user->id,
                'performed_at' => now(),
            ]);

            $this->recordClinicalAudit($user, 'imaging_report.validated', $report, $orderItem);

            return $report->fresh(['items', 'orderItem.order', 'validator', 'revisions']);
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
                        'patient_complaint' => $data['patient_complaint'] ?? null,
                    'dose' => $data['dose'] ?? null,
                    'has_incident' => (bool) ($data['has_incident'] ?? false),
                    'incident_notes' => $data['incident_notes'] ?? null,
                    'cancelled_by' => $isCancelled ? $user->id : null,
                    'cancelled_at' => $isCancelled ? now() : null,
                    'cancellation_reason' => $isCancelled ? ($data['cancellation_reason'] ?? null) : null,
                ]
            );
            $this->clinicalFormService->assignCareTemplate($care, $orderItem);
            if (array_key_exists('clinical_values', $data)) {
                $this->clinicalFormService->storeCareValues($care, $data['clinical_values'] ?? [], $user);
            }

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
            $this->clinicalFormService->assignCareTemplate($care, $orderItem);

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
            $this->clinicalFormService->assignCareTemplate($care, $orderItem);
            if (array_key_exists('clinical_values', $data)) {
                $this->clinicalFormService->storeCareValues($care, $data['clinical_values'] ?? [], $user);
            }
            $this->clinicalFormService->assertRequiredCareValues($care);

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
                'patient_complaint' => $data['patient_complaint'] ?? $care->patient_complaint,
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


    public function listLaboratorySpecimens(array $filters = [], ?User $user = null): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = LaboratorySpecimen::query()
            ->with(['visit.patient', 'collector', 'orderItems.order'])
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('laboratory_specimen_items as newer_items')
                    ->join('laboratory_specimens as newer_specimens', 'newer_specimens.id', '=', 'newer_items.laboratory_specimen_id')
                    ->whereIn('newer_items.order_item_id', function ($currentItems) {
                        $currentItems->select('current_items.order_item_id')
                            ->from('laboratory_specimen_items as current_items')
                            ->whereColumn('current_items.laboratory_specimen_id', 'laboratory_specimens.id');
                    })
                    ->where(function ($newer) {
                        $newer->whereColumn('newer_specimens.created_at', '>', 'laboratory_specimens.created_at')
                            ->orWhere(function ($sameTime) {
                                $sameTime->whereColumn('newer_specimens.created_at', 'laboratory_specimens.created_at')
                                    ->whereColumn('newer_specimens.id', '>', 'laboratory_specimens.id');
                            });
                    });
            })
            ->latest();

        $this->scopeToUserUnits($query, $user, 'orderItems.order');

        if (!empty($filters['visit_id'])) {
            $query->where('visit_id', (int) $filters['visit_id']);
        }

        if (!empty($filters['unit_id'])) {
            $query->whereHas('orderItems.order', fn ($q) => $q->where('unit_id', (int) $filters['unit_id']));
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['unit_id'])) {
            $query->whereHas('orderItem.order', fn ($q) => $q->where('unit_id', (int) $filters['unit_id']));
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function listLaboratoryResults(array $filters = [], ?User $user = null): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = LaboratoryResult::query()
            ->with(['items', 'orderItem.order.visit.patient', 'orderItem.prestationUnit.prestation', 'orderItem.prestationUnit.unit', 'validator'])
            ->latest();

        $this->scopeToUserUnits($query, $user, 'orderItem.order');

        if (!empty($filters['visit_id'])) {
            $query->whereHas('orderItem.order', fn ($q) => $q->where('visit_id', (int) $filters['visit_id']));
        }

        if (!empty($filters['unit_id'])) {
            $query->whereHas('orderItem.order', fn ($q) => $q->where('unit_id', (int) $filters['unit_id']));
        }

        if (($filters['status'] ?? null) === 'validated') {
            $query->whereNotNull('validated_at');
        } elseif (($filters['status'] ?? null) === 'pending') {
            $query->whereNull('validated_at');
        }

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($outer) use ($search) {
                $outer->whereHas('orderItem.order.visit.patient', fn ($q) => $q->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"))
                    ->orWhereHas('orderItem.prestationUnit.prestation', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                    ->orWhere('conclusion', 'like', "%{$search}%");
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function listImagingReports(array $filters = [], ?User $user = null): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = $this->filteredImagingReportsQuery($filters)
            ->with(['items', 'orderItem.order.visit.patient', 'orderItem.order.unit', 'orderItem.prestationUnit.prestation', 'validator'])
            ->latest();

        $this->scopeToUserUnits($query, $user, 'orderItem.order');

        if (($filters['status'] ?? null) === 'validated') {
            $query->whereNotNull('validated_at');
        } elseif (($filters['status'] ?? null) === 'pending') {
            $query->whereNull('validated_at');
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function imagingReportStats(array $filters = [], ?User $user = null): array
    {
        $query = $this->filteredImagingReportsQuery($filters);
        $this->scopeToUserUnits($query, $user, 'orderItem.order');
        $base = $query->toBase();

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

        if (!empty($filters['unit_id'])) {
            $query->whereHas('orderItem.order', fn ($q) => $q->where('unit_id', (int) $filters['unit_id']));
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

    public function listCareExecutions(array $filters = [], ?User $user = null): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = $this->filteredCareExecutionsQuery($filters)
            ->with(['provider', 'cancelledBy', 'orderItem.order.visit.patient', 'orderItem.order.unit', 'orderItem.prestationUnit.prestation'])
            ->latest();

        $this->scopeToUserUnits($query, $user, 'orderItem.order');

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function careExecutionStats(array $filters = [], ?User $user = null): array
    {
        $query = $this->filteredCareExecutionsQuery($filters);
        $this->scopeToUserUnits($query, $user, 'orderItem.order');
        if (!empty($filters['unit_id'])) {
            $query->whereHas('orderItem.order', fn ($q) => $q->where('unit_id', (int) $filters['unit_id']));
        }
        $counts = $query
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

    private function scopeToUserUnits(\Illuminate\Database\Eloquent\Builder $query, ?User $user, string $relation): void
    {
        if (!$user || $this->isAdministrator($user)) {
            return;
        }

        $unitIds = $user->units()->pluck('units.id');
        $query->whereHas($relation, fn ($orderQuery) => $orderQuery->whereIn('unit_id', $unitIds));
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

    private function recordClinicalAudit(User $user, string $event, object $auditable, OrderItem $orderItem): void
    {
        $orderItem->loadMissing('order.visit');
        $visit = $orderItem->order?->visit;

        app(AuditLogService::class)->record($user, $event, $auditable, [
            'patient_id' => $visit?->patient_id,
            'visit_id' => $visit?->id,
            'unit_id' => $orderItem->order?->unit_id,
        ]);
    }
}
