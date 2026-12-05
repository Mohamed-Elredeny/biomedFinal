<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Printers and the cartridge each one takes.
 *
 * This list used to be written twice in the code (SupplyWorkorder.php and
 * gas-items.js), so adding a printer needed a developer. It is now a table the
 * admin edits; the ink request form reads it. Seeded from the old list.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('printer_models')) {
            Schema::create('printer_models', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('cartridge');
                // A colour set (black + cyan + magenta + yellow) vs a single cartridge.
                $table->boolean('is_set')->default(false);
                $table->boolean('active')->default(true);
                $table->timestamps();
            });
        }

        // Printers and items exactly as the request form listed them, so that
        // reading the form's lists from the database changes nothing for a
        // requester. See Inventory::syncCatalogWithSeed().
        \App\Support\Inventory::syncCatalogWithSeed();
    }

    public function down(): void
    {
        Schema::dropIfExists('printer_models');
    }
};
