<?php

namespace App\Services\Admin;

use App\Enums\CareExecutionStatusEnum;
use App\Enums\OrderItemWorkflowStatusEnum;
use App\Enums\OrderTypeEnum;
use App\Models\CareExecution;
use App\Models\Consultation;
use App\Models\LaboratoryResult;
use App\Models\LaboratorySpecimen;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClinicalExecutionService
{
    public function upsertConsultation(OrderItem $orderItem, array $data, User $user): Consultation
    {
        $this->assertOrderItemType($orderItem, OrderTypeEnum::CONSULTATION->value);

        return DB::transaction(function () use ($orderItem, $data, $user) {
            $consultation = Consultation::query()->updateOrCreate(
                ['order_item_id' => $orderItem->id],
                [
                    'doctor_id' => $data['doctor_id'] ?? $user->id,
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
                        'unit' => $constante['unit'] ?? null,
                        'normality_status' => $constante['normality_status'] ?? null,
                        'comment' => $constante['comment'] ?? null,
                    ]
                );
            }

            foreach (($data['medical_infos'] ?? []) as $medicalInfo) {
                $consultation->medicalInfos()->updateOrCreate(
                    [
                        'consultation_id' => $consultation->id,
                        'medical_info_id' => (int) $medicalInfo['medical_info_id'],
                    ],
                    [
                        'value' => $medicalInfo['value'] ?? null,
                    ]
                );
            }

            $orderItem->update([
                'workflow_status' => OrderItemWorkflowStatusEnum::COMPLETED->value,
                'performed_by' => $consultation->doctor_id,
                'performed_at' => now(),
            ]);

            return $consultation->fresh(['constantes.constante', 'medicalInfos.medicalInfo', 'doctor', 'orderItem.order']);
        });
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
                ->whereHas('order', function ($query) use ($visit) {
                    $query->where('visit_id', $visit->id)->where('type', OrderTypeEnum::LAB->value);
                })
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
                'collected_by' => $data['collected_by'] ?? $user->id,
                'collected_at' => $data['collected_at'] ?? now(),
                'received_at' => $data['received_at'] ?? null,
                'status' => $data['status'] ?? 'collected',
                'notes' => $data['notes'] ?? null,
            ]);

            $specimen->orderItems()->sync($orderItems->pluck('id')->all());

            OrderItem::query()
                ->whereIn('id', $orderItems->pluck('id'))
                ->update(['workflow_status' => OrderItemWorkflowStatusEnum::IN_PROGRESS->value]);

            return $specimen->fresh(['orderItems.order', 'collector', 'visit.patient']);
        });
    }

    public function upsertLaboratoryResult(OrderItem $orderItem, array $data): LaboratoryResult
    {
        $this->assertOrderItemType($orderItem, OrderTypeEnum::LAB->value);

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

    public function validateLaboratoryResult(OrderItem $orderItem, User $user): LaboratoryResult
    {
        $this->assertOrderItemType($orderItem, OrderTypeEnum::LAB->value);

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
        $this->assertOrderItemType($orderItem, OrderTypeEnum::IMAGING->value);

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

    public function validateImagingReport(OrderItem $orderItem, User $user): \App\Models\ImagingReport
    {
        $this->assertOrderItemType($orderItem, OrderTypeEnum::IMAGING->value);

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

    public function planCareExecution(OrderItem $orderItem, array $data): CareExecution
    {
        $this->assertOrderItemType($orderItem, OrderTypeEnum::CARE->value);

        return DB::transaction(function () use ($orderItem, $data) {
            $care = CareExecution::query()->updateOrCreate(
                ['order_item_id' => $orderItem->id],
                [
                    'provider_id' => $data['provider_id'] ?? null,
                    'status' => $data['status'] ?? CareExecutionStatusEnum::PLANNED->value,
                    'planned_at' => $data['planned_at'] ?? null,
                    'started_at' => $data['started_at'] ?? null,
                    'completed_at' => $data['completed_at'] ?? null,
                    'details' => $data['details'] ?? null,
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

            return $care->fresh(['provider', 'orderItem.order']);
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
            ->with(['items', 'orderItem.order.visit.patient', 'validator'])
            ->latest();

        if (!empty($filters['visit_id'])) {
            $query->whereHas('orderItem.order', fn ($q) => $q->where('visit_id', (int) $filters['visit_id']));
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function listImagingReports(array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = \App\Models\ImagingReport::query()
            ->with(['orderItem.order.visit.patient', 'validator'])
            ->latest();

        if (!empty($filters['visit_id'])) {
            $query->whereHas('orderItem.order', fn ($q) => $q->where('visit_id', (int) $filters['visit_id']));
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function listCareExecutions(array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = CareExecution::query()
            ->with(['provider', 'orderItem.order.visit.patient'])
            ->latest();

        if (!empty($filters['visit_id'])) {
            $query->whereHas('orderItem.order', fn ($q) => $q->where('visit_id', (int) $filters['visit_id']));
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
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
}
