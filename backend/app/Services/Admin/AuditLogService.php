<?php

namespace App\Services\Admin;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogService
{
    public function record(User $actor, string $event, Model $auditable, array $context = [], array $oldValues = [], array $newValues = []): AuditLog
    {
        return AuditLog::query()->create([
            'actor_id' => $actor->id,
            'patient_id' => $context['patient_id'] ?? null,
            'visit_id' => $context['visit_id'] ?? null,
            'unit_id' => $context['unit_id'] ?? null,
            'event' => $event,
            'auditable_type' => $auditable::class,
            'auditable_id' => $auditable->getKey(),
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'occurred_at' => now(),
        ]);
    }
}