<?php

namespace App\Services\Admin;

use App\Enums\OrderItemWorkflowStatusEnum;
use Illuminate\Validation\ValidationException;

class OrderItemWorkflowService
{
    public function assertTransition(string $from, string $to): void
    {
        if ($from === $to || in_array($to, $this->allowedTargets($from), true)) {
            return;
        }

        throw ValidationException::withMessages([
            'workflow_status' => ["Transition d’état interdite: {$from} vers {$to}."],
        ]);
    }

    private function allowedTargets(string $from): array
    {
        return match ($from) {
            OrderItemWorkflowStatusEnum::CREATED->value => [
                OrderItemWorkflowStatusEnum::WAITING_PAYMENT->value,
                OrderItemWorkflowStatusEnum::WAITING_INSURANCE->value,
                OrderItemWorkflowStatusEnum::READY->value,
                OrderItemWorkflowStatusEnum::CANCELLED->value,
            ],
            OrderItemWorkflowStatusEnum::WAITING_PAYMENT->value,
            OrderItemWorkflowStatusEnum::WAITING_INSURANCE->value => [
                OrderItemWorkflowStatusEnum::READY->value,
                OrderItemWorkflowStatusEnum::CANCELLED->value,
            ],
            OrderItemWorkflowStatusEnum::READY->value => [
                OrderItemWorkflowStatusEnum::IN_PROGRESS->value,
                OrderItemWorkflowStatusEnum::COMPLETED->value,
                OrderItemWorkflowStatusEnum::CANCELLED->value,
            ],
            OrderItemWorkflowStatusEnum::IN_PROGRESS->value => [
                OrderItemWorkflowStatusEnum::READY->value,
                OrderItemWorkflowStatusEnum::COMPLETED->value,
                OrderItemWorkflowStatusEnum::CANCELLED->value,
            ],
            default => [],
        };
    }
}