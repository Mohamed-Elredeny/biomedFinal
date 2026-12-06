<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The same cartridge was stocked twice when two printers wrote its code
 * differently — "(05A)" and "05A". Inventory::keyFor() now reads both as
 * one code; this brings the existing rows in line: a bracketed row whose
 * plain twin exists is folded into the twin (quantities added, history and
 * open requests moved over), a bracketed row without a twin is just re-keyed.
 *
 * Safe to run again: afterwards no ink key starts with a bracketed code.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('supplies') || ! Schema::hasColumn('supplies', 'item_key')) {
            return;
        }

        DB::transaction(function () {
            $rows = DB::table('supplies')->where('category', 'ink')->where('item_key', 'like', '(%')->orderBy('id')->get();

            foreach ($rows as $row) {
                if (! preg_match('/^\(([^\s()|]+)\)\|(.*)$/u', (string) $row->item_key, $m)) {
                    continue; // "(125a set)|black" and the like keep their key
                }
                $newKey = $m[1] . '|' . $m[2];

                $twin = DB::table('supplies')->where('category', 'ink')->where('item_key', $newKey)->where('id', '!=', $row->id)->first();

                if (! $twin) {
                    DB::table('supplies')->where('id', $row->id)->update(['item_key' => $newKey]);
                    continue;
                }

                foreach (['supply_movements', 'stock_request_items', 'supply_takesupply', 'workorders'] as $table) {
                    if (Schema::hasTable($table) && Schema::hasColumn($table, 'supply_id')) {
                        DB::table($table)->where('supply_id', $row->id)->update(['supply_id' => $twin->id]);
                    }
                }

                DB::table('supplies')->where('id', $twin->id)->update([
                    'qty'     => (int) $twin->qty + (int) $row->qty,
                    'min_qty' => max((int) $twin->min_qty, (int) $row->min_qty),
                ]);
                DB::table('supplies')->where('id', $row->id)->delete();
            }
        });
    }

    public function down(): void
    {
        // Merged rows cannot be told apart again; nothing to undo.
    }
};
