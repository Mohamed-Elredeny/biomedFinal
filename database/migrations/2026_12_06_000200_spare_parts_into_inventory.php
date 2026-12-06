<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Spare parts join the inventory: every row of `spareparts` gets its warehouse
 * row (supplies, category `sparepart`) carrying the part's current quantity as
 * an opening balance. From here on the two are kept equal, and a repair
 * order's needed parts are reserved and issued like any other stock.
 *
 * No table is dropped or reshaped — purchase orders, take-parts and returns
 * keep pointing at `spareparts` exactly as before.
 */
return new class extends Migration
{
    public function up(): void
    {
        \App\Support\Inventory::syncAllSpareparts();
    }

    public function down(): void
    {
        // The spare parts themselves are untouched; only their mirror rows go.
        \Illuminate\Support\Facades\DB::table('supplies')->where('category', 'sparepart')->delete();
    }
};
