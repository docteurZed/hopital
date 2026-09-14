<?php

namespace App\Services\Admin;

use App\Models\CarePlan;
use App\Models\Order;
use App\Models\PrestationUnit;
use App\Models\Visit;
use App\Models\User;
use App\Enums\OrderItemWorkflowStatusEnum;
use App\Enums\OrderStatusEnum;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CarePlanService
{
    public function create(Visit $visit, array $data, User $user): CarePlan
    {
        return DB::transaction(function () use ($visit, $data, $user) {
            $prestationUnit = PrestationUnit::query()
                ->with('prestation')
                ->whereKey((int) $data['prestation_unit_id'])
                ->whereHas('prices')
                ->first();

            if (!$prestationUnit || ($prestationUnit->prestation?->module_type?->value ?? $prestationUnit->prestation?->module_type) !== 'care') {
                throw ValidationException::withMessages([
                    'prestation_unit_id' => ['La prestation sélectionnée doit être une prestation de soin tarifée.'],
                ]);
            }

            $order = Order::query()->create([
                'visit_id' => $visit->id,
                'unit_id' => $prestationUnit->unit_id,
                'status' => OrderStatusEnum::REQUESTED->value,
                'notes' => 'Protocole de soin prescrit depuis la consultation.',
            ]);

            $orderItem = $order->items()->create([
                'encounter_id' => $data['encounter_id'] ?? $visit->encounter_id,
                'prestation_unit_id' => $prestationUnit->id,
                'workflow_status' => OrderItemWorkflowStatusEnum::READY->value,
                'notes' => $data['instructions'] ?? null,
            ]);

            $plan = CarePlan::query()->create([
                'visit_id' => $visit->id,
                'encounter_id' => $data['encounter_id'] ?? $visit->encounter_id,
                'order_item_id' => $orderItem->id,
                'prescribed_by' => $user->id,
                'medication_id' => $data['medication_id'] ?? null,
                'medication_source' => $data['medication_source'] ?? null,
                'medication_name' => $data['medication_name'] ?? null,
                'title' => $data['title'],
                'frequency' => $data['frequency'] ?? null,
                'instructions' => $data['instructions'] ?? null,
            ]);

            foreach ($data['occurrences'] as $occurrence) {
                $plan->occurrences()->create([
                    'scheduled_at' => $occurrence['scheduled_at'],
                    'time_label' => $occurrence['time_label'] ?? null,
                    'dose' => $occurrence['dose'] ?? null,
                    'instructions' => $occurrence['instructions'] ?? $data['instructions'] ?? null,
                ]);
            }

            return $plan->fresh('occurrences');
        });
    }
}