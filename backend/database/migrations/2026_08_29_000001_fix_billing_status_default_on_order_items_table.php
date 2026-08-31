<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // La colonne avait ete creee avec un defaut 'unpaid' et NOT NULL, ce qui empechait
        // de distinguer les items jamais factures (attendu: null) des items factures.
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('billing_status')->nullable()->default(null)->change();
        });

        // Remet a null les items qui n'appartiennent a aucune facture active.
        DB::statement("
            UPDATE order_items
            SET billing_status = NULL
            WHERE NOT EXISTS (
                SELECT 1 FROM billing_items bi
                INNER JOIN billings b ON b.id = bi.billing_id
                WHERE bi.order_item_id = order_items.id AND b.status != 'cancelled'
            )
        ");

        // Realigne les items factures sur le statut reel de leur billing_item.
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

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('billing_status')->nullable(false)->default('unpaid')->change();
        });
    }
};
