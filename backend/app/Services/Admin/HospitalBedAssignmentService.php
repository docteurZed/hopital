<?php

namespace App\Services\Admin;

use App\Enums\HospitalizationStatusEnum;
use App\Models\HospitalBed;
use App\Models\Hospitalization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HospitalBedAssignmentService
{
    public function assign(Hospitalization $hospitalization, HospitalBed $bed, User $user, ?string $notes = null): Hospitalization
    {
        return DB::transaction(function () use ($hospitalization, $bed, $user, $notes) {
            if ($hospitalization->status !== HospitalizationStatusEnum::ADMITTED) {
                throw ValidationException::withMessages([
                    'hospitalization' => ['Seul un séjour actif peut recevoir un lit.'],
                ]);
            }

            $bed = HospitalBed::query()->lockForUpdate()->findOrFail($bed->id);
            if ($bed->status !== 'available' && $bed->id !== $hospitalization->hospital_bed_id) {
                throw ValidationException::withMessages([
                    'hospital_bed_id' => ['Ce lit n’est pas disponible.'],
                ]);
            }

            if ($hospitalization->hospital_bed_id === $bed->id) {
                return $hospitalization->fresh(['hospitalBed.room', 'bedAssignments.bed.room']);
            }

            $previousAssignment = $hospitalization->activeBedAssignment()->lockForUpdate()->first();
            if ($previousAssignment) {
                $previousAssignment->update([
                    'released_at' => now(),
                    'released_by' => $user->id,
                ]);
                $previousAssignment->bed()->update(['status' => 'available']);
            }

            $bed->assignments()->create([
                'hospitalization_id' => $hospitalization->id,
                'assigned_at' => now(),
                'assigned_by' => $user->id,
                'notes' => $notes,
            ]);
            $bed->update(['status' => 'occupied']);
            $hospitalization->update([
                'hospital_bed_id' => $bed->id,
                'room' => $bed->room->code,
                'bed' => $bed->code,
            ]);

            app(AuditLogService::class)->record($user, 'hospitalization.bed_assigned', $hospitalization, [
                'visit_id' => $hospitalization->visit_id,
                'patient_id' => $hospitalization->visit?->patient_id,
                'unit_id' => $bed->room?->unit_id,
            ], [], ['hospital_bed_id' => $bed->id, 'room' => $bed->room->code, 'bed' => $bed->code]);

            return $hospitalization->fresh(['hospitalBed.room', 'bedAssignments.bed.room']);
        });
    }

    public function release(Hospitalization $hospitalization, User $user, ?string $notes = null): Hospitalization
    {
        return DB::transaction(function () use ($hospitalization, $user, $notes) {
            $assignment = $hospitalization->activeBedAssignment()->lockForUpdate()->first();
            if ($assignment) {
                $assignment->update([
                    'released_at' => now(),
                    'released_by' => $user->id,
                    'notes' => $notes ?? $assignment->notes,
                ]);
                $assignment->bed()->update(['status' => 'available']);
            }

            $hospitalization->update(['hospital_bed_id' => null]);

            app(AuditLogService::class)->record($user, 'hospitalization.bed_released', $hospitalization, [
                'visit_id' => $hospitalization->visit_id,
                'patient_id' => $hospitalization->visit?->patient_id,
                'unit_id' => $assignment?->bed?->room?->unit_id,
            ], ['hospital_bed_id' => $assignment?->hospital_bed_id], ['hospital_bed_id' => null]);

            return $hospitalization->fresh(['hospitalBed.room', 'bedAssignments.bed.room']);
        });
    }
}
