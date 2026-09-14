<?php

namespace App\Services\Admin;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class AppointmentService
{
    private const ACTIVE_STATUSES = ['scheduled', 'confirmed', 'checked_in'];

    public function paginate(array $filters): LengthAwarePaginator
    {
        return Appointment::query()
            ->with(['patient', 'unit', 'professional', 'resource', 'prestationUnit.prestation'])
            ->when(!empty($filters['date']), fn ($query) => $query->whereDate('start_at', $filters['date']))
            ->when(!empty($filters['unit_id']), fn ($query) => $query->where('unit_id', (int) $filters['unit_id']))
            ->when(!empty($filters['professional_id']), fn ($query) => $query->where('professional_id', (int) $filters['professional_id']))
            ->when(!empty($filters['status']), fn ($query) => $query->where('status', $filters['status']))
            ->orderBy('start_at')
            ->paginate((int) ($filters['per_page'] ?? 30), ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function create(array $data): Appointment
    {
        $this->assertRange($data['start_at'], $data['end_at']);
        $this->assertNoConflicts($data);

        return Appointment::query()->create([...$data, 'status' => 'scheduled', 'source' => $data['source'] ?? 'manual']);
    }

    public function update(Appointment $appointment, array $data): Appointment
    {
        if (in_array($appointment->status, ['completed', 'cancelled', 'no_show'], true)) {
            throw ValidationException::withMessages(['appointment' => ['Ce rendez-vous ne peut plus être modifié.']]);
        }
        $next = [...$appointment->only(['professional_id', 'appointment_resource_id', 'start_at', 'end_at']), ...$data];
        $this->assertRange($next['start_at'], $next['end_at']);
        $this->assertNoConflicts($next, $appointment->id);
        $appointment->update($data);

        return $appointment->fresh(['patient', 'unit', 'professional', 'resource', 'prestationUnit.prestation']);
    }

    public function transition(Appointment $appointment, string $status, User $user, ?string $reason = null): Appointment
    {
        if (!in_array($status, ['confirmed', 'checked_in', 'no_show', 'cancelled'], true)) {
            throw ValidationException::withMessages(['status' => ['Transition de rendez-vous invalide.']]);
        }
        if (!in_array($appointment->status, self::ACTIVE_STATUSES, true)) {
            throw ValidationException::withMessages(['appointment' => ['Ce rendez-vous est déjà clôturé.']]);
        }
        if (in_array($status, ['no_show', 'cancelled'], true) && blank($reason)) {
            throw ValidationException::withMessages(['reason' => ['Un motif est obligatoire.']]);
        }

        $values = ['status' => $status];
        if ($status === 'checked_in') $values += ['checked_in_at' => now(), 'checked_in_by' => $user->id];
        if ($status === 'cancelled') $values += ['cancelled_at' => now(), 'cancelled_by' => $user->id, 'cancellation_reason' => $reason];
        if ($status === 'no_show') $values += ['cancellation_reason' => $reason];
        $appointment->update($values);

        return $appointment->fresh(['patient', 'unit', 'professional', 'resource', 'prestationUnit.prestation']);
    }

    private function assertRange(string $startAt, string $endAt): void
    {
        if (strtotime($startAt) >= strtotime($endAt)) {
            throw ValidationException::withMessages(['end_at' => ['La fin doit être postérieure au début.']]);
        }
    }

    private function assertNoConflicts(array $data, ?int $exceptId = null): void
    {
        foreach (['professional_id', 'appointment_resource_id'] as $field) {
            if (empty($data[$field])) continue;
            $conflict = Appointment::query()->where($field, $data[$field])->whereIn('status', self::ACTIVE_STATUSES)
                ->where('start_at', '<', $data['end_at'])->where('end_at', '>', $data['start_at'])
                ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))->exists();
            if ($conflict) throw ValidationException::withMessages([$field => ['Ce créneau entre en conflit avec un rendez-vous existant.']]);
        }
    }
}
