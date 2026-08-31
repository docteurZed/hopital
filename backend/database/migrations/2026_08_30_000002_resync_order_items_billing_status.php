<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Resync billing_status stale after the mass-assignment bug on OrderItem (billing_status
     * missing from $fillable prevented persisting updates for an unknown period).
     */
    public function up(): void
    {
        DB::statement("
            UPDATE order_items
            SET billing_status = NULL
            WHERE NOT EXISTS (
                SELECT 1 FROM billing_items bi
                INNER JOIN billings b ON b.id = bi.billing_id
                WHERE bi.order_item_id = order_items.id AND b.status != 'cancelled'
            )
        ");

        DB::statement("
            UPDATE order_items
            SET billing_status = (
                SELECT bi.status FROM billing_items bi
                INNER JOIN billings b ON b.id = bi.billing_id
                WHERE bi.order_item_id = order_items.id AND b.status != 'cancelled'
                ORDER BY bi.id DESC
                LIMIT 1
            )
            WHERE EXISTS (
                SELECT 1 FROM billing_items bi
                INNER JOIN billings b ON b.id = bi.billing_id
                WHERE bi.order_item_id = order_items.id AND b.status != 'cancelled'
            )
        ");
    }

    public function down(): void
    {
        // Irreversible data resync, nothing to roll back.
    }
};
