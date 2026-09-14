<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('visits')
            ->whereNull('encounter_id')
            ->orderBy('id')
            ->chunkById(100, function ($visits): void {
                foreach ($visits as $visit) {
                    $openedAt = $visit->arrival_at ?? $visit->created_at ?? now();
                    $episodeId = DB::table('episodes_of_care')->insertGetId([
                        'patient_id' => $visit->patient_id,
                        'status' => $visit->status === 'completed' ? 'closed' : 'open',
                        'reason' => 'Episode migrated from visit ' . $visit->reference,
                        'notes' => $visit->notes,
                        'opened_at' => $openedAt,
                        'closed_at' => $visit->status === 'completed' ? ($visit->closed_at ?? $visit->updated_at) : null,
                        'created_at' => $visit->created_at ?? now(),
                        'updated_at' => $visit->updated_at ?? now(),
                    ]);

                    $encounterId = DB::table('encounters')->insertGetId([
                        'patient_id' => $visit->patient_id,
                        'episode_of_care_id' => $episodeId,
                        'visit_id' => $visit->id,
                        'type' => 'initial',
                        'status' => match ($visit->status) {
                            'completed' => 'completed',
                            'cancelled' => 'cancelled',
                            'in_progress' => 'in_progress',
                            default => 'scheduled',
                        },
                        'started_at' => $visit->arrival_at,
                        'ended_at' => $visit->closed_at,
                        'created_by' => $visit->created_by,
                        'notes' => $visit->notes,
                        'created_at' => $visit->created_at ?? now(),
                        'updated_at' => $visit->updated_at ?? now(),
                    ]);

                    DB::table('visits')->where('id', $visit->id)->update([
                        'encounter_id' => $encounterId,
                    ]);

                    DB::table('orders')->where('visit_id', $visit->id)->update([
                        'encounter_id' => $encounterId,
                    ]);

                    $orderIds = DB::table('orders')
                        ->where('visit_id', $visit->id)
                        ->pluck('id');

                    if ($orderIds->isEmpty()) {
                        continue;
                    }

                    DB::table('order_items')->whereIn('order_id', $orderIds)->update([
                        'encounter_id' => $encounterId,
                    ]);

                    $orderItemIds = DB::table('order_items')
                        ->whereIn('order_id', $orderIds)
                        ->pluck('id');

                    if ($orderItemIds->isNotEmpty()) {
                        DB::table('consultations')->whereIn('order_item_id', $orderItemIds)->update([
                            'encounter_id' => $encounterId,
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        // Historical data is intentionally preserved on rollback.
    }
};
