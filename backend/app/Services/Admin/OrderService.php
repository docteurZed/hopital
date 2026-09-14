<?php

namespace App\Services\Admin;

use App\Enums\OrderItemWorkflowStatusEnum;
use App\Enums\OrderPriorityEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\OrderTypeEnum;
use App\Enums\VisitStatusEnum;
use App\Events\OrderItemReadyForExecution;
use App\Models\Order;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $query = Order::query()
            ->with([
                'items.prestationUnit.prestation', 
                'items.prestationUnit.unit', 
                'items.prescriptionItem.medication.brand',
                'items.prescriptionItem.medication.dci',
                'unit'
            ])
            ->latest();

        if (!empty($filters['visit_id'])) {
            $query->where('visit_id', (int) $filters['visit_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['unit_id'])) {
            $query->where('unit_id', (int) $filters['unit_id']);
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function create(array $data, User $user): Order
    {
        return DB::transaction(function () use ($data, $user) {
            $items = Arr::pull($data, 'items', []);
            $visit = Visit::query()->lockForUpdate()->findOrFail((int) $data['visit_id']);

            if (($data['type'] ?? null) === OrderTypeEnum::CONSULTATION->value) {
                $existingConsultation = $visit->orders()
                    ->where('unit_id', $data['unit_id'] ?? $data['destination_unit_id'] ?? null)
                    ->whereHas('items', function ($query): void {
                        $query->whereIn('workflow_status', [
                            OrderItemWorkflowStatusEnum::READY->value,
                            OrderItemWorkflowStatusEnum::IN_PROGRESS->value,
                        ])->whereHas('prestationUnit.prestation', fn ($prestationQuery) =>
                            $prestationQuery->where('module_type', 'consultation'));
                    })
                    ->with('items')
                    ->first();

                if ($existingConsultation) {
                    $existingItem = $existingConsultation->items->first();
                    throw ValidationException::withMessages([
                        'consultation' => [
                            "Une consultation est déjà en cours dans cette unité (item #{$existingItem?->id}).",
                        ],
                        'order_item_id' => [$existingItem?->id],
                    ]);
                }
            }

            $order = Order::query()->create([
                'visit_id' => $visit->id,
                'encounter_id' => $visit->encounter_id,
                'unit_id' => $data['destination_unit_id'] ?? $data['unit_id'] ?? null,
                'priority' => $data['priority'] ?? OrderPriorityEnum::ROUTINE->value,
                'status' => OrderStatusEnum::REQUESTED->value,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($items as $item) {
                $item = $order->items()->create([
                    'encounter_id' => $order->encounter_id,
                    'prestation_unit_id' => (int) $item['prestation_unit_id'],
                    'workflow_status' => OrderItemWorkflowStatusEnum::READY->value,
                    'notes' => $item['notes'] ?? null,
                ]);
                OrderItemReadyForExecution::dispatch($item);
            }

            $order->visit()->where('status', VisitStatusEnum::WAITING->value)->update([
                'status' => VisitStatusEnum::IN_PROGRESS->value,
            ]);

            return $order->fresh([
                'items.prestationUnit.prestation',
                'items.prestationUnit.unit',
                'items.prescriptionItem.medication.brand',
                'items.prescriptionItem.medication.dci',
                'unit'
            ]);
        });
    }

    public function update(Order $order, array $data): Order
    {
        $order->update([
            'unit_id' => $data['destination_unit_id'] ?? $order->unit_id,
            'priority' => $data['priority'] ?? $order->priority,
            'status' => $data['status'] ?? $order->status,
            'notes' => $data['notes'] ?? $order->notes,
        ]);

        return $order->fresh([
            'items.prestationUnit.prestation',
            'items.prestationUnit.unit',
            'items.prescriptionItem.medication.brand',
            'items.prescriptionItem.medication.dci',
            'unit'
        ]);
    }

    public function find(int $id): Order
    {
        return Order::query()
            ->with([
                'items.prestationUnit.prestation',
                'items.prestationUnit.unit',
                'unit'
            ])
            ->findOrFail($id);
    }
}
