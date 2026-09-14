<?php

namespace App\Services\Admin;

use App\Enums\OrderItemWorkflowStatusEnum;
use App\Enums\OrderPriorityEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\VisitStatusEnum;
use App\Events\OrderItemReadyForExecution;
use App\Models\Encounter;
use App\Models\EncounterLink;
use App\Models\EpisodeOfCare;
use App\Models\Order;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdmissionService
{
    public function openVisit(array $data, User $user): Visit
    {
        return DB::transaction(function () use ($data, $user) {
            $initialOrders = Arr::pull($data, 'initial_orders', []);
            $patient = Patient::query()->findOrFail((int) $data['patient_id']);

            $activeVisit = Visit::query()
                ->where('patient_id', $patient->id)
                ->whereIn('status', [
                    VisitStatusEnum::WAITING->value,
                    VisitStatusEnum::IN_PROGRESS->value,
                ])
                ->latest()
                ->first();

            if ($activeVisit) {
                throw ValidationException::withMessages([
                    'patient_id' => ["Le patient possède déjà une visite active (#{$activeVisit->id}). Fermez-la avant d'en ouvrir une nouvelle."],
                    'active_visit_id' => [$activeVisit->id],
                ]);
            }

            $episode = isset($data['episode_of_care_id'])
                ? EpisodeOfCare::query()->findOrFail((int) $data['episode_of_care_id'])
                : EpisodeOfCare::query()->create([
                    'patient_id' => $patient->id,
                    'status' => 'open',
                    'reason' => $data['notes'] ?? null,
                    'opened_at' => $data['arrival_at'] ?? now(),
                ]);

            if ($episode->patient_id !== $patient->id) {
                throw ValidationException::withMessages([
                    'episode_of_care_id' => ['L\'épisode de soins doit appartenir au patient sélectionné.'],
                ]);
            }

            $followUpOf = isset($data['follow_up_of_encounter_id'])
                ? Encounter::query()->findOrFail((int) $data['follow_up_of_encounter_id'])
                : null;

            if ($followUpOf && ($followUpOf->patient_id !== $patient->id || $followUpOf->episode_of_care_id !== $episode->id)) {
                throw ValidationException::withMessages([
                    'follow_up_of_encounter_id' => ['Le contrôle doit être rattaché à un encounter du même patient et du même épisode.'],
                ]);
            }

            $visit = Visit::query()->create([
                'patient_id' => $patient->id,
                'status' => VisitStatusEnum::WAITING->value,
                'arrival_at' => $data['arrival_at'] ?? now(),
                'created_by' => $user->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $encounter = Encounter::query()->create([
                'patient_id' => $patient->id,
                'episode_of_care_id' => $episode->id,
                'visit_id' => $visit->id,
                'type' => $data['encounter_type'] ?? ($followUpOf ? 'follow_up' : 'initial'),
                'status' => 'scheduled',
                'created_by' => $user->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $visit->update(['encounter_id' => $encounter->id]);

            if ($followUpOf) {
                EncounterLink::query()->create([
                    'source_encounter_id' => $followUpOf->id,
                    'target_encounter_id' => $encounter->id,
                    'link_type' => 'follow_up',
                ]);
            }

            foreach ($initialOrders as $orderData) {
                $order = Order::query()->create([
                    'visit_id' => $visit->id,
                    'encounter_id' => $encounter->id,
                    'unit_id' => $orderData['destination_unit_id'] ?? $orderData['unit_id'] ?? null,
                    'priority' => $orderData['priority'] ?? OrderPriorityEnum::ROUTINE->value,
                    'status' => OrderStatusEnum::REQUESTED->value,
                    'notes' => $orderData['notes'] ?? null,
                ]);

                foreach (($orderData['items'] ?? []) as $itemData) {
                    $item = $order->items()->create([
                        'encounter_id' => $encounter->id,
                        'prestation_unit_id' => (int) $itemData['prestation_unit_id'],
                        'quantity' => (float) ($itemData['quantity'] ?? 1),
                        'workflow_status' => OrderItemWorkflowStatusEnum::READY->value,
                        'notes' => $itemData['notes'] ?? null,
                    ]);
                    OrderItemReadyForExecution::dispatch($item);
                }
            }

            if (count($initialOrders) > 0) {
                $visit->update(['status' => VisitStatusEnum::IN_PROGRESS->value]);
            }

            return $visit->fresh([
                'patient',
                'creator',
                'encounter.episode',
                'orders.items.prestationUnit.prestation',
                'orders.items.prestationUnit.unit',
            ]);
        });
    }

public function context(int $patientId): array
{
    $patient = Patient::query()->with(['insurances'])->findOrFail($patientId);

    $activeVisit = Visit::query()
        ->where('patient_id', $patient->id)
        ->whereIn('status', [
            VisitStatusEnum::WAITING->value,
            VisitStatusEnum::IN_PROGRESS->value,
        ])
        ->latest()
        ->first();

    if ($activeVisit) {
        $activeVisit->load([
            'patient', 'creator',
            'orders.items.consultation',
            'orders.items.prestationUnit.prestation',
            'orders.items.prestationUnit.unit',
        ]);
    }

    return [
        'patient' => $patient,
        'active_visit' => $activeVisit,
        'open_episodes' => $patient->episodes()->open()->with([
            'encounters' => fn ($query) => $query->with('consultation')->latest(),
        ])->latest('opened_at')->get(),
    ];
}
}
