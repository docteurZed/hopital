<?php

use App\Enums\OrderItemWorkflowStatusEnum;
use App\Events\OrderItemReadyForExecution;
use App\Models\OrderItem;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        OrderItem::query()
            ->where('workflow_status', OrderItemWorkflowStatusEnum::CREATED->value)
            ->whereHas('prestationUnit.prestation', fn ($query) => $query->where('module_type', '!=', 'none'))
            ->with('prestationUnit.prestation')
            ->chunkById(100, function ($items): void {
                foreach ($items as $item) {
                    $item->update(['workflow_status' => OrderItemWorkflowStatusEnum::READY->value]);
                    OrderItemReadyForExecution::dispatch($item);
                }
            });
    }

    public function down(): void
    {
    }
};