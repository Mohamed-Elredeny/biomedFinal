<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inventory module (إدارة المخزون).
 *
 * `supplies` already existed as an unused warehouse table (qty / min_qty /
 * price / location) wired to the warehouse dashboard and the low-stock metric,
 * so the inventory is built on it rather than beside it. This adds what links a
 * warehouse row to the lines of a Supply work order, plus the movement ledger.
 *
 * Every step is guarded so the migration can be re-run safely — it is also
 * invoked on demand by App\Support\Inventory::ready() on hosts where nobody
 * runs `artisan migrate` after a deploy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplies', function (Blueprint $table) {
            if (! Schema::hasColumn('supplies', 'category')) {
                // ink | gas | consumable | other | general
                $table->string('category', 30)->nullable()->index();
            }
            if (! Schema::hasColumn('supplies', 'group_name')) {
                // ink → cartridge model, consumable → instrument
                $table->string('group_name')->nullable();
            }
            if (! Schema::hasColumn('supplies', 'variant')) {
                // ink → colour (black | cyan | magenta | yellow)
                $table->string('variant', 50)->nullable();
            }
            if (! Schema::hasColumn('supplies', 'item_key')) {
                // Normalised identity of the item inside its category — what a
                // work-order line is matched on. See Inventory::keyFor().
                $table->string('item_key', 191)->nullable();
                $table->unique(['category', 'item_key'], 'supplies_category_item_key_unique');
            }
        });

        if (! Schema::hasTable('supply_movements')) {
            Schema::create('supply_movements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('supply_id');
                // opening | in | out | return | adjust | stocktake
                $table->string('type', 20);
                $table->integer('qty');            // signed: + into the warehouse, − out of it
                $table->integer('balance_after');
                $table->unsignedBigInteger('workorder_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('note', 500)->nullable();
                $table->timestamps();

                $table->foreign('supply_id')->references('id')->on('supplies')->onDelete('cascade');
            });
        }

        // Replenishment requests (طلبات المخزون): what the warehouse has to buy
        // or receive, raised by hand or automatically when a work order asks
        // for something the warehouse is short of.
        if (! Schema::hasTable('stock_requests')) {
            Schema::create('stock_requests', function (Blueprint $table) {
                $table->id();
                // pending | approved | received | rejected
                $table->string('status', 20)->default('pending')->index();
                $table->unsignedBigInteger('workorder_id')->nullable()->index();
                $table->unsignedBigInteger('requested_by')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->unsignedBigInteger('received_by')->nullable();
                $table->timestamp('received_at')->nullable();
                $table->string('note', 1000)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('stock_request_items')) {
            Schema::create('stock_request_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('stock_request_id');
                $table->unsignedBigInteger('supply_id');
                $table->integer('qty_requested');
                $table->integer('qty_received')->nullable();
                $table->timestamps();

                $table->foreign('stock_request_id')->references('id')->on('stock_requests')->onDelete('cascade');
                $table->foreign('supply_id')->references('id')->on('supplies')->onDelete('cascade');
            });
        }

        if (Schema::hasTable('settings') && ! Schema::hasColumn('settings', 'inventoryEnforce')) {
            Schema::table('settings', function (Blueprint $table) {
                // YES → a Supply work order cannot be closed (delivered) unless
                // the warehouse holds the quantity. Off until the admin has
                // imported the real stock figures.
                $table->string('inventoryEnforce')->default('NO');
            });
        }

        \App\Support\Inventory::seedCatalog();
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_request_items');
        Schema::dropIfExists('stock_requests');
        Schema::dropIfExists('supply_movements');

        Schema::table('supplies', function (Blueprint $table) {
            if (Schema::hasColumn('supplies', 'item_key')) {
                $table->dropUnique('supplies_category_item_key_unique');
                $table->dropColumn('item_key');
            }
            foreach (['category', 'group_name', 'variant'] as $column) {
                if (Schema::hasColumn('supplies', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        if (Schema::hasTable('settings') && Schema::hasColumn('settings', 'inventoryEnforce')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropColumn('inventoryEnforce');
            });
        }
    }
};
